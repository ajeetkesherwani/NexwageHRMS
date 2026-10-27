<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\leave as Leave;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Services\LeaveService;
use Illuminate\Support\Facades\Validator;
use App\Models\LeaveType;



class LeaveController extends Controller
{
    protected $leaveService;

    public function __construct(LeaveService $leaveService)
    {
        $this->leaveService = $leaveService;
    }

    /**
     * Fetches employee leave summary and requests.
     * 
     * @param int $employee_id
     * @return \Illuminate\Http\JsonResponse
     */
    public function leaveSummary(Request $request)
    {
        $user = $request->user();
        $employee = Employee::find($user->id);

        if (!$employee) {
            return response()->json([
                'status' => false,
                'message' => 'Employee record not found.'
            ], 404);
        }

        // 1. Fetch Leave Summary from employee_leave_balances
        // Uses Year check if needed, but for summary we take all records for this employee
        $summaryData = EmployeeLeaveBalance::with('leaveType')
            ->where('employee_id', $user->id)
            ->get();

        $leaveSummary = $summaryData->map(function ($balance) {
            return [
                'leave_type_id' => $balance->leave_type_id,
                'leave_type_name' => $balance->leaveType->leave_type ?? 'Unknown',
                'allocated_leaves' => (float) $balance->opening_balance,
                'used_leaves' => (float) $balance->used,
                'remaining_leaves' => (float) $balance->remaining,
            ];
        });

        // 2. Fetch Leave Requests from leaves table
        $requests = Leave::with('LeaveType')
            ->where('employee_id', $user->id)
            ->orderByDesc('created_at')
            ->get();

        $leaveRequests = $requests->map(function ($req) {
            $date = str_replace('--', ' ', $req->created_at);
            return [
                'leave_request_id' => $req->id,
                'leave_type_name' => $req->LeaveType->leave_type ?? 'Unknown',
                'from_date' => $req->getRawOriginal('start_date'),
                'to_date' => $req->getRawOriginal('end_date'),
                'applied_on' => $date
                    ? Carbon::createFromFormat('d-m-Y H:i', $date)->toIso8601String()
                    : null,
                'status' => ucfirst($req->status),
                'reason' => $req->leave_reason,
                'attachment_url' => $req->attachment
                    ? asset('storage/leave_attachments/' . $req->attachment)
                    : null,
            ];
        });

        return response()->json([
            'employee_id' => (int) $user->id,
            'leave_summary' => $leaveSummary->toArray(),
            'leave_requests' => $leaveRequests->toArray()
        ]);
    }

    /**
     * Fetches employee applied leave list.
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function appliedLeaveList(Request $request)
    {
        $user = $request->user();
        $employee = Employee::find($user->id);

        if (!$employee) {
            return response()->json([
                'status' => false,
                'message' => 'Employee record not found.'
            ], 404);
        }

        // Fetch Leave Requests from leaves table
        $requests = Leave::with('LeaveType')
            ->where('employee_id', $user->id)
            ->orderByDesc('created_at')
            ->get();

        $leaveRequests = $requests->map(function ($req) {
            $date = str_replace('--', ' ', $req->created_at);
            return [
                'leave_request_id' => $req->id,
                'leave_type_name' => $req->LeaveType->leave_type ?? 'Unknown',
                'from_date' => $req->getRawOriginal('start_date'),
                'to_date' => $req->getRawOriginal('end_date'),
                'applied_on' => $date
                    ? Carbon::createFromFormat('d-m-Y H:i', $date)->toIso8601String()
                    : null,
                'status' => ucfirst($req->status),
                'reason' => $req->leave_reason,
                'attachment_url' => $req->attachment
                    ? asset('storage/leave_attachments/' . $req->attachment)
                    : null,
            ];
        });

        return response()->json([
            'status' => true,
            'data' => $leaveRequests
        ]);
    }

    /**
     * Apply for leave.
     * 
     * POST /api/employee/leaves/apply
     */
    public function apply(Request $request)
    {
        // 1. Validation
        $validator = Validator::make($request->all(), [
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:500',
            'is_half_day' => ['nullable', 'boolean', 'in:0,1,true,false'],
            'attachment' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        // 2. Fetch authenticated employee
        $user = $request->user();
        // Since employee.id might be user.id, but let's be sure.
        $employee = Employee::find($user->id);

        if (!$employee) {
            return response()->json([
                'status' => false,
                'message' => 'Employee record not found.'
            ], 404);
        }

        // Employee status restriction (Inactive / Blocked / Terminated / Resigned)
        if ($employee->isLeaveBlockedByStatus()) {
            return response()->json([
                'status' => false,
                'message' => 'Leave cannot be applied for an employee with status: ' . $employee->status->status_title . '.'
            ], 403);
        }

        // 3. Process via Service
        try {
            $leaveRequest = $this->leaveService->applyLeave($employee, $request->all());

            return response()->json([
                'status' => true,
                'message' => 'Leave applied successfully.',
                'data' => [
                    'leave_request_id' => $leaveRequest->id,
                    'total_days' => $leaveRequest->total_days,
                    'status' => ucfirst($leaveRequest->status),
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Fetch leave types for the employee's company.
     * 
     * GET /api/employee/leaves/types
     */
    public function leaveTypes(Request $request)
    {
        $user = $request->user();
        $employee = Employee::find($user->id);

        if (!$employee) {
            return response()->json([
                'status' => false,
                'message' => 'Employee record not found.'
            ], 404);
        }

        $leaveTypes = LeaveType::where('company_id', $employee->company_id)->get();

        return response()->json([
            'status' => true,
            'data' => $leaveTypes->map(function ($type) {
                return [
                    'id' => $type->id,
                    'leave_type' => $type->leave_type,
                    'allocated_day' => (float) $type->allocated_day,
                    'allow_half_day' => (bool) $type->allow_half_day,
                ];
            })
        ]);
    }

    /**
     * Withdraw/Cancel a leave request.
     * 
     * POST /api/employee/leaves/withdraw/{id}
     */
    public function withdraw(Request $request, $id)
    {
        $user = $request->user();
        $employee = Employee::find($user->id);

        if (!$employee) {
            return response()->json([
                'status' => false,
                'message' => 'Employee record not found.'
            ], 404);
        }

        try {
            $this->leaveService->withdrawLeave($employee, $id);

            return response()->json([
                'status' => true,
                'message' => 'Leave request withdrawn successfully.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
}


