<?php

namespace App\Services;

use App\Models\leave as Leave;
use App\Models\EmployeeLeaveBalance;
use App\Models\Holiday;
use App\Models\Employee;
use App\Models\LeaveType;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Exception;
use App\Services\FileUploadService;

class LeaveService
{
    protected $fileUploadService;

    public function __construct(FileUploadService $fileUploadService)
    {
        $this->fileUploadService = $fileUploadService;
    }

    /**
     * Apply for leave respecting all LeaveType master conditions.
     */
    public function applyLeave($employee, array $data)
    {
        $startDate = Carbon::parse($data['start_date']);
        $endDate = Carbon::parse($data['end_date']);
        $leaveTypeId = $data['leave_type_id'];
        $isHalfDay = isset($data['is_half_day']) && $data['is_half_day'] == 1;

        // Fetch the leave type master configuration
        $leaveType = LeaveType::findOrFail($leaveTypeId);

        return DB::transaction(function () use ($employee, $startDate, $endDate, $leaveTypeId, $data, $leaveType, $isHalfDay) {

            // 1. Validate Gender Restricted Leave
            if ($leaveType->applicable_gender && strtolower($leaveType->applicable_gender) !== 'all') {
                if (strtolower($employee->gender) !== strtolower($leaveType->applicable_gender)) {
                    throw new Exception("This leave type is only applicable for " . ucfirst($leaveType->applicable_gender) . " employees.");
                }
            }

            // 2. Validate Half Day Permission
            if ($isHalfDay && !$leaveType->allow_half_day) {
                throw new Exception("Half-day leave is not allowed for this leave type.");
            }

            if ($isHalfDay && $startDate->toDateString() !== $endDate->toDateString()) {
                throw new Exception("For half-day leave, start date and end date must be the same.");
            }

            // 3. Calculate requested workdays using the employee's shift and company holidays.
            $employee->loadMissing(['officeShift.weekdays', 'officeShift.weekRules']);
            $totalDays = Leave::calculateLeaveDays(
                $startDate->toDateString(),
                $endDate->toDateString(),
                $isHalfDay,
                $employee->company_id,
                $employee->officeShift
            );

            if ($totalDays <= 0) {
                throw new Exception("The selected dates contain only shift off-days or holidays.");
            }

            // 4. Check for overlapping leave
            $isOverlapping = Leave::hasOverlappingLeave($employee->id, $startDate->toDateString(), $endDate->toDateString());
            if ($isOverlapping) {
                throw new Exception("You have an overlapping leave request for the selected dates.");
            }

            // 5. Validate Max Consecutive Days
            if ($leaveType->max_consecutive_days > 0 && $totalDays > $leaveType->max_consecutive_days) {
                throw new Exception("Maximum consecutive days for this leave type is " . $leaveType->max_consecutive_days . ".");
            }

            // 6. Validate Max Per Month
            if ($leaveType->max_per_month > 0) {
                $month = $startDate->copy()->startOfMonth();
                while ($month->lte($endDate)) {
                    $monthStart = $month->copy()->startOfMonth();
                    $monthEnd = $month->copy()->endOfMonth();
                    $periodStart = $startDate->greaterThan($monthStart) ? $startDate->copy() : $monthStart;
                    $periodEnd = $endDate->lessThan($monthEnd) ? $endDate->copy() : $monthEnd;
                    $requestedDaysThisMonth = Leave::calculateLeaveDays(
                        $periodStart,
                        $periodEnd,
                        $isHalfDay,
                        $employee->company_id,
                        $employee->officeShift
                    );
                    $leavesThisMonth = Leave::sumLeaveDaysForPeriod(
                        $employee->id,
                        $leaveTypeId,
                        $monthStart,
                        $monthEnd,
                        $employee->company_id,
                        $employee->officeShift
                    );

                    if (($leavesThisMonth + $requestedDaysThisMonth) > $leaveType->max_per_month) {
                        throw new Exception("You have exceeded the maximum of " . $leaveType->max_per_month . " days allowed per month for this leave type.");
                    }

                    $month->addMonth()->startOfMonth();
                }
            }

            // 7. Balance Check
            $year = $startDate->year;
            $balanceRecord = EmployeeLeaveBalance::where('employee_id', $employee->id)
                ->where('leave_type_id', $leaveTypeId)
                ->where('year', $year)
                ->first();

            if (!$balanceRecord) {
                throw new Exception("Leave balance not initialized for this type in $year.");
            }

            // Check if account is allowed to exceed balance
            if (!$leaveType->allow_exceed && $balanceRecord->remaining < $totalDays) {
                throw new Exception("Insufficient leave balance. Available: $balanceRecord->remaining, Requested: $totalDays.");
            }

            // 8. Handle Attachment via Component
            $file_name = null;
            if (isset($data['attachment']) && $data['attachment'] instanceof \Illuminate\Http\UploadedFile) {
                if ($data['attachment']->isValid()) {
                    $file_name = $this->fileUploadService->store(
                        $data['attachment'],
                        'leave_attachments',
                        'leave_' . $employee->id
                    );
                }
            }
            // 9. Create Leave Request
            $dateFormat = env('Date_Format', 'd-m-Y');
            $leaveRequest = Leave::create([
                'leave_type_id' => $leaveTypeId,
                'company_id' => $employee->company_id,
                'department_id' => $employee->department_id,
                'employee_id' => $employee->id,
                'start_date' => $startDate->format($dateFormat),
                'end_date' => $endDate->format($dateFormat),
                'leave_reason' => $data['reason'],
                'status' => 'pending',
                'total_days' => $totalDays,
                'is_half_day' => $isHalfDay ? 1 : 0,
                'attachment' => $file_name,
                'is_notify' => 1
            ]);

            // 9. Update Balance (only if remaining exists, or if allow_exceed is true we still update remaining)
            // $balanceRecord->used += $totalDays;
            // $balanceRecord->remaining -= $totalDays;
            $balanceRecord->used += $totalDays;
            $balanceRecord->remaining = max(0, $balanceRecord->opening_balance - $balanceRecord->used);
            $balanceRecord->save();

            return $leaveRequest;
        });
    }

    /**
     * Withdraw/Cancel a leave request.
     */
    public function withdrawLeave($employee, $leaveId)
    {
        $leaveRequest = Leave::where('id', $leaveId)
            ->where('employee_id', $employee->id)
            ->first();

        if (!$leaveRequest) {
            throw new \Exception("Leave request not found.");
        }

        if (strtolower($leaveRequest->status) !== 'pending') {
            throw new \Exception("Only pending leave requests can be withdrawn.");
        }

        return DB::transaction(function () use ($leaveRequest, $employee) {
            // 1. Revert Balance
            $startDate = Carbon::parse($leaveRequest->getRawOriginal('start_date'));
            $year = $startDate->year;
            $leaveTypeId = $leaveRequest->leave_type_id;
            $totalDays = $leaveRequest->total_days;

            $balanceRecord = EmployeeLeaveBalance::where('employee_id', $employee->id)
                ->where('leave_type_id', $leaveTypeId)
                ->where('year', $year)
                ->first();

            if ($balanceRecord) {
                $balanceRecord->used -= $totalDays;
                $balanceRecord->remaining = max(0, $balanceRecord->opening_balance - $balanceRecord->used);
                $balanceRecord->save();
            }

            // 2. Update Status
            $leaveRequest->status = 'withdrawn';
            $leaveRequest->save();

            return $leaveRequest;
        });
    }
}
