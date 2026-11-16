<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\leave as Leave;
use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * AttendanceApiService
 *
 * Encapsulates all business logic for mobile punch-in / punch-out.
 * Decoupled from the controller for easy testing.
 */
class AttendanceApiService
{
    public function __construct(
        protected GeoLocationService $geo,
        protected AttendancePolicyService $policyService,
    ) {
    }

    // -------------------------------------------------------------------------
    // PUNCH-IN
    // -------------------------------------------------------------------------

    /**
     * Process a punch-in request.
     *
     * @param  Employee  $employee
     * @param  array     $data   { timestamp, latitude, longitude, device_id, ip }
     * @return array             Response payload
     */
    public function punchIn(Employee $employee, array $data): array
    {
        $now = isset($data['timestamp'])
            ? Carbon::parse($data['timestamp'])
            : Carbon::now();

        $dateStr = $now->format('Y-m-d');
        $timeStr = $now->format('H:i');

        // ── 1. Duplicate prevention ──────────────────────────────────────────
        $existing = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $dateStr)
            ->where('clock_in_out', 1)
            ->where(function ($query) {
                $query->whereNull('clock_out')
                    ->orWhere('clock_out', '');
            })
            ->first();

        if ($existing) {
            return $this->error('Employee already punched in. Please punch out first.', 409);
        }

        // ── 2. Fetch company + shift ─────────────────────────────────────────
        $company = $employee->company;
        $shift = $employee->officeShift;

        // ── 3. Location validation ───────────────────────────────────────────
        $locationFlags = $this->validateLocation($data, $company);

        // Reject if outside radius AND company policy disallows it
        if ($locationFlags['is_outside_location'] && !($company->allow_outside_location ?? true)) {
            return $this->error('You are outside the permitted attendance location.', 403, [
                'distance_meters' => $locationFlags['distance_meters'],
                'allowed_radius' => $company->attendance_radius ?? 200,
            ]);
        }

        // ── 4. GPS spoofing check ────────────────────────────────────────────
        if (isset($data['latitude']) && isset($data['longitude'])) {
            $spoof = $this->geo->detectSpoofing((float) $data['latitude'], (float) $data['longitude']);
            if ($spoof['suspicious']) {
                return $this->error('GPS spoofing detected: ' . $spoof['reason'], 403);
            }
        }

        // ── 5. Leave check ───────────────────────────────────────────────────
        $leaveFlags = $this->checkLeave($employee->id, $dateStr, $company);

        if ($leaveFlags['block']) {
            return $this->error(
                'You have an approved full-day leave today. Punch-in is not allowed.',
                403,
                ['leave_type' => $leaveFlags['leave_type']]
            );
        }

        // ── 6. Off-day / holiday check ───────────────────────────────────────
        $offDayFlags = $this->checkOffDay($employee, $company, $dateStr, $now);

        [$policyResult, $attendance] = DB::transaction(function () use (
            $employee,
            $company,
            $shift,
            $now,
            $dateStr,
            $timeStr,
            $data,
            $locationFlags,
            $leaveFlags,
            $offDayFlags
        ) {
            $policyResult = $this->policyService->evaluatePunchIn(
                $employee,
                $now,
                $offDayFlags['is_off_day'],
                $shift
            );

            $attendance = Attendance::create([
                'employee_id' => $employee->id,
                'attendance_date' => $dateStr,
                'clock_in' => $timeStr,
                'clock_in_out' => 1,
                'clock_in_ip' => $data['ip'] ?? null,
                'attendance_status' => $policyResult['attendance_status'],
                'time_late' => $policyResult['time_late'] ?? '00:00',
                'latitude_in' => $data['latitude'] ?? null,
                'longitude_in' => $data['longitude'] ?? null,
                'is_outside_location' => $locationFlags['is_outside_location'],
                'is_leave_override' => $leaveFlags['is_leave_override'],
                'worked_on_leave' => $leaveFlags['worked_on_leave'],
                'is_off_day' => $offDayFlags['is_off_day'],
                'device_id' => $data['device_id'] ?? null,
                'punch_in_image_path' => $data['image_path'] ?? null,
            ]);

            \App\Models\AttendancePolicyLog::where('employee_id', $employee->id)
                ->whereDate('action_date', $dateStr)
                ->whereNull('attendance_id')
                ->update(['attendance_id' => $attendance->id]);

            $lopDays = (float) ($policyResult['actions']['lop_days'] ?? 0);
            if ($lopDays > 0) {
                $monthYear = $now->format('M-Y');
                $firstDate = $now->copy()->startOfMonth()->format('Y-m-d');

                $basicSalary = (float) (optional($employee->salaryBasic()->orderByDesc('first_date')->first())->lop_basic ?? 0);
                $salaryVariable = \App\Models\SalaryVariable::where('company_id', $company->id)
                    ->where('variable_type', 'deduction')
                    ->first();

                if ($salaryVariable && is_numeric($salaryVariable->variable_value) && $salaryVariable->variable_value > 0) {
                    $divisor = (float) $salaryVariable->variable_value;
                } else {
                    $basis = (string) ($company->lop_days_basis ?? 'month_days');
                    $divisor = match ($basis) {
                        'working_26' => 26,
                        'working_22' => 22,
                        default => (int) $now->daysInMonth,
                    };
                }

                $deductionAmount = round((max($basicSalary, 0) / max($divisor, 1)) * $lopDays, 2);
                $statusLabel = $policyResult['attendance_status'] === 'half_day' ? 'Half Day' : 'Absent';

                \App\Models\SalaryDeduction::create([
                    'employee_id' => $employee->id,
                    'month_year' => $monthYear,
                    'first_date' => $firstDate,
                    'deduction_title' => "Late Punch-in ($statusLabel LOP) - {$lopDays} day(s)",
                    'deduction_amount' => $deductionAmount,
                    'deduction_type' => 'Late Attendance',
                ]);
            }

            return [$policyResult, $attendance];
        });

        // ── 9. Determine response status label ───────────────────────────────
        $status = 'normal';
        if ($leaveFlags['worked_on_leave'])
            $status = 'leave_override';
        elseif ($offDayFlags['is_off_day'])
            $status = 'off_day_worked';
        elseif ($leaveFlags['is_half_day'])
            $status = 'half_day_leave';

        return $this->success('Punch-in recorded successfully.', [
            'attendance_id' => $attendance->id,
            'status' => $status,
            'punch_in_time' => $timeStr,
            'attendance_date' => $dateStr,
            'shift' => [
                'start' => $policyResult['shift_in'],
                'end' => $policyResult['shift_out'],
            ],
            'flags' => [
                'is_late' => $policyResult['is_late'],
                'is_outside_location' => $locationFlags['is_outside_location'],
                'is_off_day' => $offDayFlags['is_off_day'],
                'worked_on_leave' => $leaveFlags['worked_on_leave'],
                'is_half_day_leave' => $leaveFlags['is_half_day'],
                'spoof_suspected' => false,
                'attendance_status' => $policyResult['attendance_status'],
            ],
            'distance_from_office' => $locationFlags['distance_meters'],
        ]);
    }

    // -------------------------------------------------------------------------
    // PUNCH-OUT
    // -------------------------------------------------------------------------

    /**
     * Process a punch-out request.
     *
     * @param  Employee  $employee
     * @param  array     $data   { timestamp, latitude, longitude, ip }
     * @return array
     */
    public function punchOut(Employee $employee, array $data): array
    {
        $now = isset($data['timestamp'])
            ? Carbon::parse($data['timestamp'])
            : Carbon::now();

        $dateStr = $now->format('Y-m-d');
        $timeStr = $now->format('H:i');

        // ── 1. Active punch-in check ─────────────────────────────────────────
        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $dateStr)
            ->where('clock_in_out', 1)
            ->where(function ($query) {
                $query->whereNull('clock_out')
                    ->orWhere('clock_out', '');
            })
            ->orderByDesc('id')
            ->first();

        if (!$attendance) {
            return $this->error('No active punch-in found. Please punch in first.', 404);
        }

        // ── 2. Location validation (optional) ────────────────────────────────
        $company = $employee->company;
        $locationFlags = $this->validateLocation($data, $company);

        $shift = $employee->officeShift;
        $clockIn = Carbon::parse($dateStr . ' ' . $attendance->clock_in);
        $policyResult = DB::transaction(function () use (
            $attendance,
            $employee,
            $clockIn,
            $now,
            $shift,
            $company,
            $timeStr,
            $data,
            $locationFlags
        ) {
            $policyResult = $this->policyService->evaluatePunchOut(
                $employee,
                $clockIn,
                $now,
                (bool) $attendance->is_off_day,
                $shift,
                $company,
                null,
                (int) $attendance->id
            );
            $overtimeHours = $policyResult['overtime_hours'];
            $overtimeStatus = $overtimeHours > 0 ? 'pending' : null;
            $totalWork = $policyResult['total_work'];
            $earlyLeaving = $policyResult['early_leaving'];

            $attendance->update([
                'clock_out' => $timeStr,
                'clock_in_out' => 0,
                'clock_out_ip' => $data['ip'] ?? null,
                'latitude_out' => $data['latitude'] ?? null,
                'longitude_out' => $data['longitude'] ?? null,
                'punch_out_image_path' => $data['image_path'] ?? null,
                'total_work' => $totalWork,
                'early_leaving' => $earlyLeaving ?? '00:00',
                'overtime' => $policyResult['overtime'],
                'overtime_hours' => $overtimeHours,
                'overtime_status' => $overtimeStatus,
                'is_outside_location' => $attendance->is_outside_location || $locationFlags['is_outside_location'],
            ]);

            if ($overtimeHours > 0) {
                OvertimeRequest::updateOrCreate(
                    ['employee_id' => $employee->id, 'attendance_id' => $attendance->id],
                    ['hours' => $overtimeHours, 'status' => 'pending', 'reason' => 'Attendance policy overtime']
                );
            }

            return $policyResult;
        });

        $totalWork = $policyResult['total_work'];
        $totalHours = $policyResult['total_hours'];
        $earlyLeaving = $policyResult['early_leaving'];
        $overtimeHours = $policyResult['overtime_hours'];
        $overtimeStatus = $overtimeHours > 0 ? 'pending' : null;
        $shiftInTime = $policyResult['shift_in'];
        $shiftOutTime = $policyResult['shift_out'];

        // ── 8. Build response ────────────────────────────────────────────────
        return $this->success('Punch-out recorded successfully.', [
            'attendance_id' => $attendance->id,
            'punch_out_time' => $timeStr,
            'punch_in_time' => $attendance->clock_in,
            'total_hours' => $totalHours,
            'total_work' => $totalWork,
            'overtime_hours' => $overtimeHours,
            'overtime_status' => $overtimeStatus,
            'early_leaving' => $earlyLeaving,
            'is_off_day' => (bool) $attendance->is_off_day,
            'worked_on_leave' => (bool) $attendance->worked_on_leave,
            'is_outside_location' => $locationFlags['is_outside_location'],
            'attendance_summary' => [
                'date' => $dateStr,
                'employee_name' => $employee->full_name,
                'shift_start' => $shiftInTime,
                'shift_end' => $shiftOutTime,
                'clock_in' => $attendance->clock_in,
                'clock_out' => $timeStr,
                'total_work_hrs' => $totalHours,
                'overtime_hrs' => $overtimeHours,
                'overtime_status' => $overtimeStatus ?? 'N/A',
            ],
        ]);
    }

    // -------------------------------------------------------------------------
    // HELPERS
    // -------------------------------------------------------------------------

    private function validateLocation(array $data, $company): array
    {
        $result = [
            'is_outside_location' => false,
            'distance_meters' => null,
        ];

        if (empty($data['latitude']) || empty($data['longitude'])) {
            return $result;
        }
        if (!$company || !$company->office_latitude || !$company->office_longitude) {
            return $result; // No office coords configured → skip
        }

        $distance = $this->geo->distanceInMeters(
            (float) $data['latitude'],
            (float) $data['longitude'],
            (float) $company->office_latitude,
            (float) $company->office_longitude,
        );

        $radius = $company->attendance_radius ?? 200;

        $result['distance_meters'] = round($distance, 1);
        $result['is_outside_location'] = $distance > $radius;

        return $result;
    }

    private function checkLeave(int $employeeId, string $date, $company): array
    {
        $leave = Leave::where('employee_id', $employeeId)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->first();

        if (!$leave) {
            return [
                'block' => false,
                'is_leave_override' => false,
                'worked_on_leave' => false,
                'is_half_day' => false,
                'leave_type' => null,
            ];
        }

        $allowWork = $company->allow_work_on_leave ?? true;

        return [
            'block' => !$allowWork,
            'is_leave_override' => true,
            'worked_on_leave' => true,
            'is_half_day' => $leave->total_days < 1,
            'leave_type' => $leave->LeaveType?->leave_type ?? 'Leave',
        ];
    }

    private function checkOffDay(Employee $employee, $company, string $date, Carbon $now): array
    {
        $shift = $employee->officeShift;
        $isShiftOff = $shift && $shift->isOffOn($now);

        $isHoliday = false;
        if ($company && $company->companyHolidays) {
            foreach ($company->companyHolidays as $h) {
                if ($h->start_date <= $date && $h->end_date >= $date) {
                    $isHoliday = true;
                    break;
                }
            }
        }

        return ['is_off_day' => $isHoliday || $isShiftOff];
    }

    private function success(string $message, array $data = []): array
    {
        return ['status' => true, 'http' => 200, 'message' => $message, 'data' => $data];
    }

    private function error(string $message, int $http = 400, array $data = []): array
    {
        return ['status' => false, 'http' => $http, 'message' => $message, 'data' => $data];
    }
}
