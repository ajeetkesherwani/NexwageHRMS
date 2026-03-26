<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Services\AttendanceApiService;
use Illuminate\Http\Request;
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
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'device_id' => 'nullable|string|max:255',
            'timestamp' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'data'    => $validator->errors(),
            ], 422);
        }

        /** @var \App\Models\User $user */
        $user     = $request->user();
        $employee = Employee::with(['officeShift', 'company.companyHolidays'])->find($user->id);

        if (!$employee) {
            return response()->json(['status' => false, 'message' => 'Employee record not found.'], 404);
        }

        $result = $this->service->punchIn($employee, [
            'latitude'  => $request->latitude,
            'longitude' => $request->longitude,
            'device_id' => $request->device_id,
            'timestamp' => $request->timestamp,
            'ip'        => $request->ip(),
        ]);

        return response()->json([
            'status'  => $result['status'],
            'message' => $result['message'],
            'data'    => $result['data'],
        ], $result['http']);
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
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'timestamp' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'data'    => $validator->errors(),
            ], 422);
        }

        $user     = $request->user();
        $employee = Employee::with(['officeShift', 'company.companyHolidays'])->find($user->id);

        if (!$employee) {
            return response()->json(['status' => false, 'message' => 'Employee record not found.'], 404);
        }

        $result = $this->service->punchOut($employee, [
            'latitude'  => $request->latitude,
            'longitude' => $request->longitude,
            'timestamp' => $request->timestamp,
            'ip'        => $request->ip(),
        ]);

        return response()->json([
            'status'  => $result['status'],
            'message' => $result['message'],
            'data'    => $result['data'],
        ], $result['http']);
    }

    // =========================================================================
    // GET /api/employee/attendance/today
    // =========================================================================

    /**
     * Returns today's attendance summary for the authenticated employee.
     */
    public function today(Request $request)
    {
        $user = $request->user();
        $today = now()->format('Y-m-d');

        $records = \App\Models\Attendance::where('employee_id', $user->id)
            ->whereDate('attendance_date', $today)
            ->orderBy('id')
            ->get(['id', 'clock_in', 'clock_out', 'clock_in_out', 'time_late',
                   'early_leaving', 'total_work', 'overtime_hours', 'overtime_status',
                   'is_off_day', 'worked_on_leave', 'is_outside_location', 'attendance_status']);

        $lastRecord   = $records->last();
        $isPunchedIn  = $lastRecord && $lastRecord->clock_in_out == 1;

        return response()->json([
            'status'  => true,
            'message' => 'Today\'s attendance summary',
            'data' => [
                'date'         => now()->format(env('Date_Format', 'Y-m-d')),
                'is_punched_in'=> $isPunchedIn,
                'sessions'     => $records,
                'latest'       => $lastRecord,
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
        $user  = $request->user();
        $month = $request->get('month', now()->month);
        $year  = $request->get('year', now()->year);

        $records = \App\Models\Attendance::where('employee_id', $user->id)
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month)
            ->orderBy('attendance_date')
            ->get(['id','attendance_date','clock_in','clock_out','total_work',
                   'overtime_hours','overtime_status','attendance_status',
                   'is_off_day','worked_on_leave','time_late','early_leaving']);

        return response()->json([
            'status'  => true,
            'message' => "Attendance for {$year}-{$month}",
            'data'    => $records,
        ]);
    }
}
