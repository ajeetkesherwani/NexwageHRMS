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
    public function __construct(protected GeoLocationService $geo) {}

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
        $shift   = $employee->officeShift;

        // ── 3. Location validation ───────────────────────────────────────────
        $locationFlags = $this->validateLocation($data, $company);

        // Reject if outside radius AND company policy disallows it
        if ($locationFlags['is_outside_location'] && !($company->allow_outside_location ?? true)) {
            return $this->error('You are outside the permitted attendance location.', 403, [
                'distance_meters' => $locationFlags['distance_meters'],
                'allowed_radius'  => $company->attendance_radius ?? 200,
            ]);
        }

        // ── 4. GPS spoofing check ────────────────────────────────────────────
        if (isset($data['latitude']) && isset($data['longitude'])) {
            $spoof = $this->geo->detectSpoofing((float)$data['latitude'], (float)$data['longitude']);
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

        // ── 7. Shift timing ──────────────────────────────────────────────────
        $shiftFlags = $this->checkShiftTiming($shift, $now, $dateStr, $offDayFlags['is_off_day']);

        // ── 8. Build attendance record ───────────────────────────────────────
        $attendance = Attendance::create([
            'employee_id'        => $employee->id,
            'attendance_date'    => $dateStr,
            'clock_in'           => $timeStr,
            'clock_in_out'       => 1,
            'clock_in_ip'        => $data['ip'] ?? null,
            'attendance_status'  => 'present',
            'time_late'          => $shiftFlags['time_late'],
            'latitude_in'        => $data['latitude'] ?? null,
            'longitude_in'       => $data['longitude'] ?? null,
            'is_outside_location'=> $locationFlags['is_outside_location'],
            'is_leave_override'  => $leaveFlags['is_leave_override'],
            'worked_on_leave'    => $leaveFlags['worked_on_leave'],
            'is_off_day'         => $offDayFlags['is_off_day'],
            'device_id'          => $data['device_id'] ?? null,
        ]);

        // ── 9. Determine response status label ───────────────────────────────
        $status = 'normal';
        if ($leaveFlags['worked_on_leave'])   $status = 'leave_override';
        elseif ($offDayFlags['is_off_day'])   $status = 'off_day_worked';
        elseif ($leaveFlags['is_half_day'])   $status = 'half_day_leave';

        return $this->success('Punch-in recorded successfully.', [
            'attendance_id'        => $attendance->id,
            'status'               => $status,
            'punch_in_time'        => $timeStr,
            'attendance_date'      => $dateStr,
            'shift'                => [
                'start' => $shiftFlags['shift_in'],
                'end'   => $shiftFlags['shift_out'],
            ],
            'flags' => [
                'is_late'              => $shiftFlags['is_late'],
                'is_outside_location'  => $locationFlags['is_outside_location'],
                'is_off_day'           => $offDayFlags['is_off_day'],
                'worked_on_leave'      => $leaveFlags['worked_on_leave'],
                'is_half_day_leave'    => $leaveFlags['is_half_day'],
                'spoof_suspected'      => false,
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
            ->whereNull('clock_out')
            ->orderByDesc('id')
            ->first();

        if (!$attendance) {
            return $this->error('No active punch-in found. Please punch in first.', 404);
        }

        // ── 2. Location validation (optional) ────────────────────────────────
        $company       = $employee->company;
        $locationFlags = $this->validateLocation($data, $company);

        // ── 3. Compute working hours ─────────────────────────────────────────
        $clockIn      = Carbon::parse($dateStr . ' ' . $attendance->clock_in);
        $totalMinutes = $clockIn->diffInMinutes($now);
        $totalHours   = round($totalMinutes / 60, 2);
        $totalWork    = sprintf('%02d:%02d', intdiv($totalMinutes, 60), $totalMinutes % 60);

        // ── 4. Early leaving check ───────────────────────────────────────────
        $shift       = $employee->officeShift;
        $earlyLeaving = null;
        $shiftOutKey  = strtolower($now->format('l')) . '_out';
        $shiftInKey   = strtolower($now->format('l')) . '_in';
        $shiftOutTime = $shift ? ($shift->$shiftOutKey ?? null) : null;
        $shiftInTime  = $shift ? ($shift->$shiftInKey ?? null) : null;

        if ($shiftOutTime) {
            $shiftOutDt = Carbon::parse($dateStr . ' ' . $shiftOutTime);
            if ($now->lt($shiftOutDt)) {
                $earlyMins  = $now->diffInMinutes($shiftOutDt);
                $earlyLeaving = sprintf('%02d:%02d', intdiv($earlyMins, 60), $earlyMins % 60);
            }
        }

        // ── 5. Overtime calculation ──────────────────────────────────────────
        $overtimeHours  = 0;
        $overtimeStatus = null;

        if ($attendance->is_off_day) {
            // All hours = overtime on off days
            $overtimeHours = $totalHours;
        } elseif ($shiftInTime && $shiftOutTime) {
            $shiftMinutes = Carbon::parse($dateStr . ' ' . $shiftInTime)
                ->diffInMinutes(Carbon::parse($dateStr . ' ' . $shiftOutTime));
            $extraMinutes = max(0, $totalMinutes - $shiftMinutes);

            $minOtMinutes = $company->overtime_min_minutes ?? 30;
            if ($extraMinutes >= $minOtMinutes) {
                $overtimeHours = round($extraMinutes / 60, 2);
            }
        }

        if ($overtimeHours > 0) {
            $overtimeStatus = 'pending';
        }

        // ── 6. Update attendance record ──────────────────────────────────────
        $attendance->update([
            'clock_out'           => $timeStr,
            'clock_in_out'        => 0,
            'clock_out_ip'        => $data['ip'] ?? null,
            'latitude_out'        => $data['latitude'] ?? null,
            'longitude_out'       => $data['longitude'] ?? null,
            'total_work'          => $totalWork,
            'early_leaving'       => $earlyLeaving,
            'overtime_hours'      => $overtimeHours,
            'overtime_status'     => $overtimeStatus,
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
            'attendance_id'    => $attendance->id,
            'punch_out_time'   => $timeStr,
            'punch_in_time'    => $attendance->clock_in,
            'total_hours'      => $totalHours,
            'total_work'       => $totalWork,
            'overtime_hours'   => $overtimeHours,
            'overtime_status'  => $overtimeStatus,
            'early_leaving'    => $earlyLeaving,
            'is_off_day'       => (bool) $attendance->is_off_day,
            'worked_on_leave'  => (bool) $attendance->worked_on_leave,
            'is_outside_location' => $locationFlags['is_outside_location'],
            'attendance_summary' => [
                'date'           => $dateStr,
                'employee_name'  => $employee->full_name,
                'shift_start'    => $shiftInTime,
                'shift_end'      => $shiftOutTime,
                'clock_in'       => $attendance->clock_in,
                'clock_out'      => $timeStr,
                'total_work_hrs' => $totalHours,
                'overtime_hrs'   => $overtimeHours,
                'overtime_status'=> $overtimeStatus ?? 'N/A',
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
            'distance_meters'     => null,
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

        $result['distance_meters']     = round($distance, 1);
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
                'block'            => false,
                'is_leave_override'=> false,
                'worked_on_leave'  => false,
                'is_half_day'      => false,
                'leave_type'       => null,
            ];
        }

        $allowWork = $company->allow_work_on_leave ?? true;

        return [
            'block'            => !$allowWork,
            'is_leave_override'=> true,
            'worked_on_leave'  => true,
            'is_half_day'      => $leave->total_days < 1,
            'leave_type'       => $leave->LeaveType?->leave_type ?? 'Leave',
        ];
    }

    private function checkOffDay(Employee $employee, $company, string $date, Carbon $now): array
    {
        $dayKey  = strtolower($now->format('l')) . '_in';
        $shift   = $employee->officeShift;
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

    private function checkShiftTiming($shift, Carbon $now, string $date, bool $isOffDay): array
    {
        $dayInKey  = strtolower($now->format('l')) . '_in';
        $dayOutKey = strtolower($now->format('l')) . '_out';

        $shiftIn  = $shift ? ($shift->$dayInKey  ?? null) : null;
        $shiftOut = $shift ? ($shift->$dayOutKey ?? null) : null;
        $isLate   = false;
        $timeLate = null;

        if ($shiftIn && !$isOffDay) {
            $shiftInDt = Carbon::parse($date . ' ' . $shiftIn);
            if ($now->gt($shiftInDt)) {
                $isLate   = true;
                $lateMin  = $shiftInDt->diffInMinutes($now);
                $timeLate = sprintf('%02d:%02d', intdiv($lateMin, 60), $lateMin % 60);
            }
        }

        return [
            'is_late'   => $isLate,
            'time_late' => $timeLate,
            'shift_in'  => $shiftIn,
            'shift_out' => $shiftOut,
        ];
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
