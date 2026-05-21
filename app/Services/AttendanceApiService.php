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
            ->whereNull('clock_out')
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

        // ── 7. Policy + shift timing ─────────────────────────────────────────
        $policyResult = $this->policyService->evaluatePunchIn(
            $employee,
            $now,
            $offDayFlags['is_off_day'],
            $shift
        );

        // ── 8. Build attendance record ───────────────────────────────────────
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
        ]);

        \App\Models\AttendancePolicyLog::where('employee_id', $employee->id)
            ->whereDate('action_date', $dateStr)
            ->whereNull('attendance_id')
            ->update(['attendance_id' => $attendance->id]);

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
        // dd($attendance);
        if (!$attendance) {
            return $this->error('No active punch-in found. Please punch in first.', 404);
        }

        // ── 2. Location validation (optional) ────────────────────────────────
        $company = $employee->company;
        $locationFlags = $this->validateLocation($data, $company);

        // ── 3. Policy-based punch-out metrics ────────────────────────────────
        $shift = $employee->officeShift;
        $clockIn = Carbon::parse($dateStr . ' ' . $attendance->clock_in);
        $policyResult = $this->policyService->evaluatePunchOut(
            $employee,
            $clockIn,
            $now,
            (bool) $attendance->is_off_day,
            $shift,
            $company
        );

        $totalWork = $policyResult['total_work'];
        $totalHours = $policyResult['total_hours'];
        $earlyLeaving = $policyResult['early_leaving'];
        $overtimeHours = $policyResult['overtime_hours'];
        $overtimeStatus = $policyResult['overtime_status'];
        $shiftInTime = $policyResult['shift_in'];
        $shiftOutTime = $policyResult['shift_out'];

        // ── 4. Update attendance record ──────────────────────────────────────
        $attendance->update([
            'clock_out' => $timeStr,
            'clock_in_out' => 0,
            'clock_out_ip' => $data['ip'] ?? null,
            'latitude_out' => $data['latitude'] ?? null,
            'longitude_out' => $data['longitude'] ?? null,
            'total_work' => $totalWork,
            'early_leaving' => $earlyLeaving ?? '00:00',
            'overtime' => $policyResult['overtime'],
            'overtime_hours' => $overtimeHours,
            'overtime_status' => $overtimeStatus,
            'is_outside_location' => $attendance->is_outside_location || $locationFlags['is_outside_location'],
        ]);

        // ── 7. Create overtime request ───────────────────────────────────────
        if ($overtimeHours > 0) {
            OvertimeRequest::updateOrCreate(
                ['employee_id' => $employee->id, 'attendance_id' => $attendance->id],
                ['hours' => $overtimeHours, 'status' => 'pending', 'reason' => 'Mobile API auto-generated']
            );
        }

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
        $dayKey = strtolower($now->format('l')) . '_in';
        $shift = $employee->officeShift;
        $isShiftOff = $shift && empty($shift->$dayKey);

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
