<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\leave as Leave;
use App\Services\AttendanceApiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

/**
 * AttendanceController (Mobile API)
 *
 * Handles punch-in and punch-out for the employee mobile app.
 * All business logic is delegated to AttendanceApiService.
 *
 * @see App\Services\AttendanceApiService
 */
class AttendanceController extends Controller
{
    public function __construct(protected AttendanceApiService $service) {}

    // =========================================================================
    // POST /api/employee/attendance/punch-in
    // =========================================================================

    /**
     * @bodyParam employee_id  int      required  The authenticated employee's ID.
     * @bodyParam latitude     numeric  required  GPS latitude.
     * @bodyParam longitude    numeric  required  GPS longitude.
     * @bodyParam device_id    string   optional  Unique device identifier.
     * @bodyParam timestamp    string   optional  ISO8601 timestamp (defaults to server now).
     */
    public function punchIn(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'device_id' => 'nullable|string|max:255',
            'timestamp' => 'nullable|date',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'data' => $validator->errors(),
            ], 422);
        }

        /** @var \App\Models\User $user */
        $user = $request->user();
        $employee = Employee::with(['officeShift.weekRules', 'company.companyHolidays'])->find($user->id);

        if (!$employee) {
            return response()->json(['status' => false, 'message' => 'Employee record not found.'], 404);
        }

        // Check if already punched in for today
        $today = Carbon::now()->format('Y-m-d');
        $existingRecord = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $today)
            ->first();

        if ($existingRecord) {
            return response()->json([
                'status' => false,
                'message' => 'already login',
                'data' => [
                    'punch_in_time' => $existingRecord->clock_in,
                ],
            ], 400);
        }

        $imagePath = $request->hasFile('image') ? $this->storePunchImage($request, 'image') : null;
        $result = $this->service->punchIn($employee, [
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'device_id' => $request->device_id,
            'timestamp' => $request->timestamp,
            'ip' => $request->ip(),
            'image_path' => $imagePath,
        ]);

        if (!$result['status']) {
            if ($imagePath) {
                Storage::disk('local')->delete($imagePath);
            }
        }

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
            'data' => $result['data'],
        ], $result['http']);
    }

    // =========================================================================
    // GET /api/employee/attendance/punch-in-info
    // =========================================================================

    /**
     * Get today's punch-in status and attendance details for the authenticated employee.
     * Useful for Flutter app on startup to determine whether punch-in is already active.
     */
    public function punchInInfo(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $employee = Employee::with(['officeShift', 'company.companyHolidays'])->find($user->id);

        if (!$employee) {
            return response()->json(['status' => false, 'message' => 'Employee record not found.'], 404);
        }

        $now = Carbon::now();
        $today = $now->format('Y-m-d');
        $dayName = strtolower($now->format('l'));

        // Get shift details for today
        $shift = $employee->officeShift;
        $shiftStart = $shift ? ($shift->{$dayName . '_in'} ?? null) : null;
        $shiftEnd = $shift ? ($shift->{$dayName . '_out'} ?? null) : null;

        // Fetch today's attendance record
        $record = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $today)
            ->orderByDesc('id')
            ->first();

        // If night shift enabled and no record today yet, check yesterday's active open punch-in
        if (!$record && !empty($employee->is_night_shift_enabled)) {
            $yesterday = $now->copy()->subDay()->format('Y-m-d');
            $record = Attendance::where('employee_id', $employee->id)
                ->whereDate('attendance_date', $yesterday)
                ->where('clock_in_out', 1)
                ->where(function ($query) {
                    $query->whereNull('clock_out')
                        ->orWhere('clock_out', '');
                })
                ->orderByDesc('id')
                ->first();
        }

        if (!$record) {
            return response()->json([
                'status' => true,
                'message' => 'No attendance record created for today.',
                'data' => [
                    'is_punched_in' => false,
                    'is_punched_out' => false,
                    'is_geolocation_enabled' => (bool) ($employee->is_geolocation_enabled ?? true),
                    'is_night_shift_enabled' => (bool) ($employee->is_night_shift_enabled ?? false),
                    'attendance' => null,
                    'shift' => [
                        'start' => $shiftStart,
                        'end' => $shiftEnd,
                    ],
                ],
            ], 200);
        }

        // Calculate time worked so far
        $timeCovered = '00:00:00';
        $recordDateStr = $record->getRawOriginal('attendance_date') ?: $today;
        if ($record->clock_in) {
            $clockInDt = Carbon::parse($recordDateStr . ' ' . $record->clock_in);
            if ($record->clock_out) {
                $clockOutDt = Carbon::parse($recordDateStr . ' ' . $record->clock_out);
                if ($clockOutDt->lt($clockInDt)) {
                    $clockOutDt->addDay();
                }
                $totalSeconds = $clockInDt->diffInSeconds($clockOutDt);
            } else {
                $totalSeconds = $clockInDt->diffInSeconds($now);
            }
            $hours = intdiv($totalSeconds, 3600);
            $minutes = intdiv($totalSeconds % 3600, 60);
            $seconds = $totalSeconds % 60;
            $timeCovered = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
        }

        $isPunchedIn = !empty($record->clock_in);
        $isPunchedOut = !empty($record->clock_out);

        return response()->json([
            'status' => true,
            'message' => 'Punch-in information retrieved successfully.',
            'data' => [
                'is_punched_in' => $isPunchedIn,
                'is_punched_out' => $isPunchedOut,
                'is_geolocation_enabled' => (bool) ($employee->is_geolocation_enabled ?? true),
                'is_night_shift_enabled' => (bool) ($employee->is_night_shift_enabled ?? false),
                'attendance' => [
                    'id' => (int) $record->id,
                    'attendance_date' => $record->attendance_date,
                    'clock_in' => $record->clock_in,
                    'clock_out' => $record->clock_out,
                    'clock_in_out' => (int) $record->clock_in_out,
                    'latitude_in' => $record->latitude_in !== null ? (float) $record->latitude_in : null,
                    'longitude_in' => $record->longitude_in !== null ? (float) $record->longitude_in : null,
                    'latitude_out' => $record->latitude_out !== null ? (float) $record->latitude_out : null,
                    'longitude_out' => $record->longitude_out !== null ? (float) $record->longitude_out : null,
                    'is_outside_location' => (bool) $record->is_outside_location,
                    'total_work' => $record->total_work ?: $timeCovered,
                    'time_covered' => $timeCovered,
                    'attendance_status' => $record->attendance_status,
                    'punch_in_photo_url' => $record->punch_in_image_path ? route('api.attendance.photo', ['attendance' => $record->id, 'type' => 'in']) : null,
                    'punch_out_photo_url' => $record->punch_out_image_path ? route('api.attendance.photo', ['attendance' => $record->id, 'type' => 'out']) : null,
                ],
                'shift' => [
                    'start' => $shiftStart,
                    'end' => $shiftEnd,
                ],
            ],
        ], 200);
    }

    // =========================================================================
    // POST /api/employee/attendance/punch-out
    // =========================================================================

    /**
     * @bodyParam latitude   numeric  required  GPS latitude.
     * @bodyParam longitude  numeric  required  GPS longitude.
     * @bodyParam timestamp  string   optional  ISO8601 timestamp.
     */
    public function punchOut(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'timestamp' => 'nullable|date',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'data' => $validator->errors(),
            ], 422);
        }

        $user = $request->user();
        $employee = Employee::with(['officeShift.weekRules', 'company.companyHolidays'])->find($user->id);

        if (!$employee) {
            return response()->json(['status' => false, 'message' => 'Employee record not found.'], 404);
        }

        $imagePath = $request->hasFile('image') ? $this->storePunchImage($request, 'image') : null;
        $result = $this->service->punchOut($employee, [
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'timestamp' => $request->timestamp,
            'ip' => $request->ip(),
            'image_path' => $imagePath,
        ]);

        if (!$result['status']) {
            if ($imagePath) {
                Storage::disk('local')->delete($imagePath);
            }
        }

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
            'data' => $result['data'],
        ], $result['http']);
    }

    /** Store one GPS point for the employee's current active attendance session. */
    public function updateLocation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0|max:10000',
            'recorded_at' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'data' => $validator->errors(),
            ], 422);
        }

        $employee = Employee::find($request->user()->id);
        if (!$employee) {
            return response()->json(['status' => false, 'message' => 'Employee record not found.'], 404);
        }

        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', Carbon::today()->format('Y-m-d'))
            ->where('clock_in_out', 1)
            ->where(function ($query) {
                $query->whereNull('clock_out')
                    ->orWhere('clock_out', '');
            })
            ->orderByDesc('id')
            ->first();

        if (!$attendance) {
            return response()->json([
                'status' => false,
                'message' => 'No active punch-in found. Location updates are accepted only during an active shift.',
            ], 409);
        }

        $recordedAt = $request->filled('recorded_at') ? Carbon::parse($request->recorded_at) : Carbon::now();
        if ($recordedAt->gt(Carbon::now()->addMinutes(5))) {
            return response()->json(['status' => false, 'message' => 'recorded_at cannot be more than 5 minutes in the future.'], 422);
        }

        $id = DB::table('attendance_location_updates')->insertGetId([
            'attendance_id' => $attendance->id,
            'employee_id' => $employee->id,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'accuracy_meters' => $request->accuracy,
            'recorded_at' => $recordedAt->copy()->setTimezone(config('app.timezone'))->toDateTimeString(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Location updated successfully.',
            'data' => [
                'id' => $id,
                'attendance_id' => $attendance->id,
                'latitude' => (float) $request->latitude,
                'longitude' => (float) $request->longitude,
                'accuracy' => $request->accuracy !== null ? (float) $request->accuracy : null,
                'recorded_at' => $recordedAt->toIso8601String(),
            ],
        ]);
    }

    /** Serve a punch photo only to the employee who owns the attendance record. */
    public function photo(Request $request, int $attendance, string $type)
    {
        $employeeId = $request->user()->id;
        $record = Attendance::where('id', $attendance)->where('employee_id', $employeeId)->first();
        if (!$record) {
            return response()->json(['status' => false, 'message' => 'Attendance record not found.'], 404);
        }

        $path = $type === 'in' ? $record->punch_in_image_path : $record->punch_out_image_path;
        if (!$path || !Storage::disk('local')->exists($path)) {
            return response()->json(['status' => false, 'message' => 'Punch photo not found.'], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Punch photo retrieved successfully.',
            'data' => [
                'image' => $path,
            ],
        ]);
    }

    private function storePunchImage(Request $request, string $field): string
    {
        $image = $request->file($field);

        Log::info('Punch image received in request', [
            'field'         => $field,
            'employee_id'   => $request->user()?->id,
            'original_name' => $image->getClientOriginalName(),
            'mime_type'     => $image->getClientMimeType(),
            'size_bytes'    => $image->getSize(),
            'device_id'     => $request->input('device_id'),
            'ip'            => $request->ip(),
            'all_inputs'    => $request->except([$field]),
        ]);

        $extension = strtolower($image->extension());
        $path = Storage::disk('local')->putFileAs(
            'private/attendance',
            $image,
            Str::uuid() . '.' . $extension
        );

        if (!$path) {
            Log::error('Failed to store attendance photo', [
                'employee_id' => $request->user()?->id,
                'field'       => $field,
            ]);
            throw new \RuntimeException('Unable to store attendance photo.');
        }

        Log::info('Punch image stored successfully', [
            'path'        => $path,
            'employee_id' => $request->user()?->id,
        ]);

        return $path;
    }

    // =========================================================================
    // GET /api/employee/home
    // =========================================================================

    /**
     * Returns a home-screen summary for the authenticated employee:
     * name, today's shift times, time worked so far today,
     * punch-in location, and the company's allowed attendance radius.
     */
    public function home(Request $request)
    {
        $user = $request->user();
        $employee = Employee::with(['officeShift', 'company', 'manager.designation'])->find($user->id);
        // dd($employee->manager->designation_id);
        if (!$employee) {
            return response()->json(['status' => false, 'message' => 'Employee record not found.'], 404);
        }

        $now = Carbon::now();
        $today = $now->format('Y-m-d');
        $dayName = strtolower($now->format('l')); // e.g. 'thursday'

        // ── Shift start / end for today ───────────────────────────────────────
        $shift = $employee->officeShift;
        $shiftStart = $shift ? ($shift->{$dayName . '_in'} ?? null) : null;
        $shiftEnd = $shift ? ($shift->{$dayName . '_out'} ?? null) : null;

        // ── Company attendance radius ─────────────────────────────────────────
        $attendanceRadius = $employee->company->attendance_radius ?? null;

        // ── Reporting Head Details ───────────────────────────────────────────
        $reportingHead = null;
        if ($employee->manager) {
            $reportingHead = [
                'name' => $employee->manager->first_name . ' ' . $employee->manager->last_name,
                'email' => $employee->manager->email,
                'phone' => $employee->manager->contact_no,
                'designation' => $employee->manager->designation?->designation_name,
            ];
        }

        // ── Fetch today's most recent attendance record ───────────────────────
        // This covers both:
        //   • Still punched in  (clock_in_out = 1, clock_out = null)
        //   • Already punched out (clock_in_out = 0, clock_out is set)
        $todayRecord = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $today)
            ->orderByDesc('id')
            ->first();

        $timeCovered = '00:00:00';
        $latitude = null;
        $longitude = null;

        if ($todayRecord && $todayRecord->clock_in) {
            $clockInDt = Carbon::parse($today . ' ' . $todayRecord->clock_in);

            if ($todayRecord->clock_out) {
                // Already punched out → use clock_in → clock_out diff
                $clockOutDt = Carbon::parse($today . ' ' . $todayRecord->clock_out);
                $totalSeconds = $clockInDt->diffInSeconds($clockOutDt);
            } else {
                // Still punched in → use clock_in → now diff
                $totalSeconds = $clockInDt->diffInSeconds($now);
            }

            $hours = intdiv($totalSeconds, 3600);
            $minutes = intdiv($totalSeconds % 3600, 60);
            $seconds = $totalSeconds % 60;
            $timeCovered = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);

            // Location captured at punch-in
            $latitude = $todayRecord->latitude_in ? (float) $todayRecord->latitude_in : null;
            $longitude = $todayRecord->longitude_in ? (float) $todayRecord->longitude_in : null;
        }

        // Fetch active announcements applicable to this employee
        $announcements = \App\Models\Announcement::query()
            ->where(function ($q) use ($employee) {
                $q->where('company_id', $employee->company_id)
                    ->orWhereNull('company_id');
            })
            ->where(function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id)
                    ->orWhereNull('department_id');
            })
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->latest()
            ->get(['id', 'title', 'summary', 'description', 'start_date', 'end_date', 'is_notify']);

        return response()->json([
            'status' => true,
            'message' => 'Home data retrieved successfully.',
            'data' => [
                'name' => $employee->full_name,
                'shift_start' => $shiftStart,
                'shift_end' => $shiftEnd,
                'time_covered' => $timeCovered,
                'location' => [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                ],
                'attendance_radius' => $attendanceRadius,
                'reporting_head' => $reportingHead,
                'announcements' => $announcements,
            ],
        ]);
    }

    // =========================================================================
    // GET /api/employee/attendance/today
    // =========================================================================

    /**
     * Returns today's attendance summary for the authenticated employee.
     */
    public function announcements(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $employee = Employee::find($user->id);

        if (!$employee) {
            return response()->json(['status' => false, 'message' => 'Employee record not found.'], 404);
        }

        $today = Carbon::today()->format('Y-m-d');
        $companyIds = array_filter([$employee->company_id]);
        if ($employee->company_id) {
            $branch = \App\Models\Company::find($employee->company_id);
            if ($branch && $branch->user_id) {
                $parentCompanyId = \App\Models\User::where('id', $branch->user_id)->value('company_id');
                if ($parentCompanyId) {
                    $companyIds[] = $parentCompanyId;
                }
            }
        }
        $companyIds = array_values(array_unique($companyIds));

        $announcements = \App\Models\Announcement::query()
            ->where(function ($q) use ($companyIds) {
                $q->whereIn('company_id', $companyIds)
                    ->orWhereNull('company_id');
            })
            ->where(function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id)
                    ->orWhereNull('department_id');
            })
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->latest()
            ->get(['id', 'title', 'summary', 'description', 'start_date', 'end_date', 'is_notify']);

        return response()->json([
            'status' => true,
            'message' => 'Announcements retrieved successfully.',
            'data' => $announcements,
        ]);
    }

    /**
     * Returns today's attendance summary for the authenticated employee.
     */
    public function today(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $employee = Employee::with(['officeShift', 'company.companyHolidays', 'company.Location'])->find($user->id);

        if (!$employee) {
            return response()->json(['status' => false, 'message' => 'Employee record not found.'], 404);
        }

        $now = Carbon::now();
        $today = $now->format('Y-m-d');

        $records = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $today)
            ->orderBy('id')
            ->get([
                'id',
                'clock_in',
                'clock_out',
                'clock_in_out',
                'time_late',
                'early_leaving',
                'total_work',
                'overtime_hours',
                'overtime_status',
                'is_off_day',
                'worked_on_leave',
                'is_outside_location',
                'attendance_status'
            ]);

        $lastRecord = $records->last();
        $isPunchedIn = $lastRecord && $lastRecord->clock_in_out == 1;

        // ── Weekly Summary ───────────────────────────────────────────────────
        $startOfWeek = $now->copy()->startOfWeek();
        $endOfWeek = $now->copy()->endOfWeek();

        $weekRecords = Attendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d')])
            ->get();

        $weekLeaves = Leave::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->where(function ($q) use ($startOfWeek, $endOfWeek) {
                $q->whereBetween('start_date', [$startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d')])
                    ->orWhereBetween('end_date', [$startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d')])
                    ->orWhere(function ($q2) use ($startOfWeek, $endOfWeek) {
                        $q2->where('start_date', '<=', $startOfWeek->format('Y-m-d'))
                            ->where('end_date', '>=', $endOfWeek->format('Y-m-d'));
                    });
            })
            ->get();

        $weeklySummary = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $startOfWeek->copy()->addDays($i);
            $dStr = $day->format('Y-m-d');
            $dayName = strtolower($day->format('l'));

            // Check if office off (Holiday or Shift-off)
            $isHoliday = false;
            foreach ($employee->company->companyHolidays as $h) {
                if ($h->start_date <= $dStr && $h->end_date >= $dStr) {
                    $isHoliday = true;
                    break;
                }
            }
            $isShiftOff = $employee->officeShift && empty($employee->officeShift->{$dayName . '_in'});
            $isOfficeOff = $isHoliday || $isShiftOff;

            $isPresent = $weekRecords->contains(function ($a) use ($dStr) {
                return $a->getRawOriginal('attendance_date') === $dStr;
            });
            $isOnLeave = $weekLeaves->contains(function ($l) use ($dStr) {
                return $l->getRawOriginal('start_date') <= $dStr && $l->getRawOriginal('end_date') >= $dStr;
            });

            // Mark as absent if past day, not present, not on leave, and not an office off day
            $isAbsent = !$isPresent && !$isOnLeave && !$isOfficeOff && $day->isPast() && !$day->isToday();

            $weeklySummary[] = [
                'date' => $dStr,
                'day' => $day->format('D'),
                'is_present' => $isPresent,
                'is_absent' => $isAbsent,
                'is_leave' => $isOnLeave,
                'is_office_off' => $isOfficeOff,
            ];
        }
        $officeAddress = "";
        if ($employee->company && $employee->company->Location) {
            $location = $employee->company->Location;
            $parts = array_filter([
                $location->location_name,
                $location->address1,
                $location->address2,
                $location->city,
                $location->state,
                $location->zip
            ]);
            $officeAddress = implode(', ', $parts);
        }

        return response()->json([
            'status' => true,
            'message' => 'Today\'s attendance summary',
            'data' => [
                'date' => $now->format(env('Date_Format', 'Y-m-d')),
                'is_punched_in' => $isPunchedIn,
                'sessions' => $records,
                'latest' => $lastRecord,
                'weekly_summary' => $weeklySummary,
                'office_address' => $officeAddress,
            ],
        ]);
    }

    // =========================================================================
    // GET /api/employee/attendance/history
    // =========================================================================

    /**
     * Returns paginated attendance history.
     * @queryParam month  int  optional  Month (1-12)
     * @queryParam year   int  optional  Full year (e.g. 2026)
     */
    public function history(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $employee = Employee::with(['officeShift', 'company.companyHolidays'])->find($user->id);

        if (!$employee) {
            return response()->json(['status' => false, 'message' => 'Employee record not found.'], 404);
        }

        $month = (int) $request->get('month', now()->month);
        $year = (int) $request->get('year', now()->year);

        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();
        $daysInMonth = $startDate->daysInMonth;

        // Fetch all data for the month in bulk
        $attendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->get([
                'id',
                'attendance_date',
                'clock_in',
                'clock_out',
                'total_work',
                'overtime_hours',
                'overtime_status',
                'attendance_status',
                'is_off_day',
                'worked_on_leave',
                'time_late',
                'early_leaving'
            ]);

        $leaves = Leave::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                    ->orWhereBetween('end_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                    ->orWhere(function ($q2) use ($startDate, $endDate) {
                        $q2->where('start_date', '<=', $startDate->format('Y-m-d'))
                            ->where('end_date', '>=', $endDate->format('Y-m-d'));
                    });
            })
            ->get();

        $history = [];
        $dateFormat = env('Date_Format') ?: 'Y-m-d';

        for ($i = 0; $i < $daysInMonth; $i++) {
            $day = $startDate->copy()->addDays($i);
            $dStr = $day->format('Y-m-d');
            $dayName = strtolower($day->format('l'));

            // Status Check (Same priority as calendar)
            $isHoliday = false;
            foreach ($employee->company->companyHolidays as $h) {
                $hStart = $h->start_date instanceof Carbon ? $h->start_date->format('Y-m-d') : $h->start_date;
                $hEnd = $h->end_date instanceof Carbon ? $h->end_date->format('Y-m-d') : $h->end_date;
                if ($hStart <= $dStr && $hEnd >= $dStr) {
                    $isHoliday = true;
                    break;
                }
            }

            $isShiftOff = $employee->officeShift && empty($employee->officeShift->{$dayName . '_in'});
            $isOfficeOff = $isHoliday || $isShiftOff;

            $isOnLeave = $leaves->contains(function ($l) use ($dStr) {
                return $l->getRawOriginal('start_date') <= $dStr && $l->getRawOriginal('end_date') >= $dStr;
            });

            $dayRecords = $attendances->filter(function ($a) use ($dStr) {
                return $a->getRawOriginal('attendance_date') === $dStr;
            });

            if ($dayRecords->isNotEmpty()) {
                foreach ($dayRecords as $rec) {
                    $rec->is_present = true;
                    $rec->is_absent = false;
                    $rec->is_leave = (bool) $rec->worked_on_leave;
                    $rec->is_off_day = (bool) $rec->is_off_day;
                    $history[] = $rec;
                }
            } else {
                // Determine if absent (Skip future dates)
                $isAbsent = false;
                if (!$day->isFuture() && !$day->isToday() && !$isOfficeOff && !$isOnLeave) {
                    $isAbsent = true;
                }

                $history[] = [
                    'id' => null,
                    'attendance_date' => $day->format($dateFormat),
                    'clock_in' => null,
                    'clock_out' => null,
                    'total_work' => null,
                    'overtime_hours' => null,
                    'overtime_status' => null,
                    'attendance_status' => $isAbsent ? 'absent' : ($isOnLeave ? 'leave' : ($isOfficeOff ? 'off' : null)),
                    'is_off_day' => $isOfficeOff,
                    'worked_on_leave' => $isOnLeave,
                    'time_late' => null,
                    'early_leaving' => null,
                    'is_present' => false,
                    'is_absent' => $isAbsent,
                    'is_leave' => $isOnLeave,
                ];
            }
        }
        // dd($history);
        return response()->json([
            'status' => true,
            'message' => "Attendance for {$year}-{$month}",
            'data' => $history,
        ]);
    }

    // =========================================================================
    // GET /api/employee/attendance/calendar
    // =========================================================================

    /**
     * Returns monthly attendance calendar data.
     * @queryParam month  int  optional  Month (1-12)
     * @queryParam year   int  optional  Full year (e.g. 2026)
     */
    public function calendar(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $employee = Employee::with(['officeShift', 'company.companyHolidays'])->find($user->id);

        if (!$employee) {
            return response()->json(['status' => false, 'message' => 'Employee record not found.'], 404);
        }

        $month = (int) $request->get('month', now()->month);
        $year = (int) $request->get('year', now()->year);

        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();
        $daysInMonth = $startDate->daysInMonth;

        // Fetch all data for the month in bulk
        $attendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->get();

        $leaves = Leave::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                    ->orWhereBetween('end_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                    ->orWhere(function ($q2) use ($startDate, $endDate) {
                        $q2->where('start_date', '<=', $startDate->format('Y-m-d'))
                            ->where('end_date', '>=', $endDate->format('Y-m-d'));
                    });
            })
            ->get();

        $days = [];
        $summary = [
            'present' => 0,
            'absent' => 0,
            'leave' => 0,
            'holiday' => 0,
            'off_day' => 0,
            'total_working_minutes' => 0,
        ];

        for ($i = 0; $i < $daysInMonth; $i++) {
            $currentDate = $startDate->copy()->addDays($i);
            $dateStr = $currentDate->format('Y-m-d');
            $dayName = strtolower($currentDate->format('l'));

            $status = null;
            $working_hours = "00:00";

            // If it's today and not yet punched in, we can leave status as null/pending?
            // The user asked to check why today is showing 'A'. 
            // If they haven't punched in today yet, 'A' might be premature.
            $isFuture = $currentDate->isFuture();
            $isToday = $currentDate->isToday();

            if ($isFuture && !$isToday) {
                $status = null;
            } else {
                // Priority 1: Holiday
                $isHoliday = false;
                foreach ($employee->company->companyHolidays as $h) {
                    $hStart = $h->start_date instanceof Carbon ? $h->start_date->format('Y-m-d') : $h->start_date;
                    $hEnd = $h->end_date instanceof Carbon ? $h->end_date->format('Y-m-d') : $h->end_date;
                    if ($hStart <= $dateStr && $hEnd >= $dateStr) {
                        $isHoliday = true;
                        break;
                    }
                }

                if ($isHoliday) {
                    $status = 'H';
                    $summary['holiday']++;
                } else {
                    // Priority 2: Off Day (Weekly Off from Shift)
                    $isShiftOff = $employee->officeShift && empty($employee->officeShift->{$dayName . '_in'});
                    if ($isShiftOff) {
                        $status = 'O';
                        $summary['off_day']++;
                    } else {
                        // Priority 3: Leave
                        $isOnLeave = $leaves->contains(function ($l) use ($dateStr) {
                            return $l->getRawOriginal('start_date') <= $dateStr && $l->getRawOriginal('end_date') >= $dateStr;
                        });
                        if ($isOnLeave) {
                            $status = 'L';
                            $summary['leave']++;
                        } else {
                            // Priority 4: Present (Attendance exists)
                            $dayRecords = $attendances->filter(function ($a) use ($dateStr) {
                                return $a->getRawOriginal('attendance_date') === $dateStr;
                            });

                            if ($dayRecords->isNotEmpty()) {
                                $status = 'P';
                                $summary['present']++;

                                // Working hours: last_punch_out - first_punch_in
                                $firstIn = $dayRecords->whereNotNull('clock_in')->where('clock_in', '!=', '')->sortBy('clock_in')->first();
                                $lastOut = $dayRecords->whereNotNull('clock_out')->where('clock_out', '!=', '')->sortByDesc('clock_out')->first();

                                if ($firstIn && $lastOut) {
                                    $inDt = Carbon::parse($dateStr . ' ' . $firstIn->clock_in);
                                    $outDt = Carbon::parse($dateStr . ' ' . $lastOut->clock_out);
                                    if ($outDt->gt($inDt)) {
                                        $diff = $inDt->diffInMinutes($outDt);
                                        $summary['total_working_minutes'] += $diff;
                                        $working_hours = sprintf('%02d:%02d', intdiv($diff, 60), $diff % 60);
                                    }
                                }
                            } else {
                                // Priority 5: Absent (Only if not today, or if business rules say so)
                                // If it's today and they haven't punched in, keep it null to show as pending?
                                if ($isToday) {
                                    $status = null;
                                } else {
                                    $status = 'A';
                                    $summary['absent']++;
                                }
                            }
                        }
                    }
                }
            }

            $days[] = [
                'date' => $dateStr,
                'day' => ucfirst($dayName),
                'status' => $status,
                'working_hours' => $working_hours,
            ];
        }

        $totalHrs = intdiv($summary['total_working_minutes'], 60);
        $totalMins = $summary['total_working_minutes'] % 60;

        return response()->json([
            'month' => $startDate->format('F'),
            'year' => $year,
            'days' => $days,
            'summary' => [
                'present' => $summary['present'],
                'absent' => $summary['absent'],
                'leave' => $summary['leave'],
                'holiday' => $summary['holiday'],
                'off_day' => $summary['off_day'],
                'total_working_hours' => sprintf('%02d:%02d', $totalHrs, $totalMins),
            ],
        ]);
    }
}
