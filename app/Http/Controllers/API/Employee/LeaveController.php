<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\leave as Leave;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    /**
     * Fetches employee leave summary and requests.
     * 
     * @param int $employee_id
     * @return \Illuminate\Http\JsonResponse
     */
    public function leaveSummary($employee_id)
    {
        $employee = Employee::find($employee_id);

        if (!$employee) {
            return response()->json([
                'status' => false,
                'message' => 'Employee record not found.'
            ], 404);
        }

        // 1. Fetch Leave Summary from employee_leave_balances
        // Uses Year check if needed, but for summary we take all records for this employee
        $summaryData = EmployeeLeaveBalance::with('leaveType')
            ->where('employee_id', $employee_id)
            ->get();

        $leaveSummary = $summaryData->map(function ($balance) {
            return [
                'leave_type_id' => $balance->leave_type_id,
                'leave_type_name' => $balance->leaveType->leave_type ?? 'Unknown',
                'allocated_leaves' => (float)$balance->opening_balance,
                'used_leaves' => (float)$balance->used,
                'remaining_leaves' => (float)$balance->remaining,
            ];
        });

        // 2. Fetch Leave Requests from leaves table
        $requests = Leave::with('LeaveType')
            ->where('employee_id', $employee_id)
            ->orderByDesc('created_at')
            ->get();

        $leaveRequests = $requests->map(function ($req) {
            return [
                'leave_request_id' => $req->id,
                'leave_type_name' => $req->LeaveType->leave_type ?? 'Unknown',
                'from_date' => $req->getRawOriginal('start_date'),
                'to_date' => $req->getRawOriginal('end_date'),
                'applied_on' => $req->created_at ? $req->created_at->toIso8601String() : null,
                'status' => ucfirst($req->status),
                'reason' => $req->leave_reason,
            ];
        });

        return response()->json([
            'employee_id' => (int)$employee_id,
            'leave_summary' => $leaveSummary->toArray(),
            'leave_requests' => $leaveRequests->toArray()
        ]);
    }
}
