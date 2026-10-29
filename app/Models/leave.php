<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use App\Models\Holiday;
use App\Models\EmployeeLeaveBalance;

class leave extends Model
{
	protected $fillable = [
		'leave_type_id','company_id','department_id','employee_id','start_date','end_date',
		'leave_reason','remarks','status','is_notify','total_days','is_half_day','attachment'
	];

	public function company(){
		return $this->hasOne('App\Models\Company','id','company_id');
	}

	public function department(){
		return $this->hasOne('App\Models\department','id','department_id');
	}

	public function LeaveType(){
		return $this->hasOne('App\Models\LeaveType','id','leave_type_id');
	}

	public function employee(){
		return $this->hasOne('App\Models\Employee','id','employee_id');
	}

	// public function employeeLeaveTypeDetail(){
	// 	return $this->hasOne('App\Models\EmployeeLeaveTypeDetail','employee_id','employee_id');
	// }

	public function setStartDateAttribute($value)
	{
		$this->attributes['start_date'] = Carbon::createFromFormat(env('Date_Format'), $value)->format('Y-m-d');
	}

	public function getStartDateAttribute($value)
	{
		return Carbon::parse($value)->format(env('Date_Format'));
	}

	public function setEndDateAttribute($value)
	{
		$this->attributes['end_date'] = Carbon::createFromFormat(env('Date_Format'), $value)->format('Y-m-d');
	}

	public function getEndDateAttribute($value)
	{
		return Carbon::parse($value)->format(env('Date_Format'));
	}

	public function getCreatedAtAttribute($value)
	{
		return Carbon::parse($value)->format(env('Date_Format'). '-- H:i');
	}

    public static function calculateLeaveDays($startDate, $endDate, $isHalfDay = false, $companyId = null)
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        
        if ($isHalfDay) {
            return 0.5;
        }

        $totalDays = 0;
        $current = $start->copy();
        
        // Fetch holidays once for performance
        $holidays = [];
        if ($companyId) {
            $holidays = Holiday::where('company_id', $companyId)
                ->where(function($query) use ($start, $end) {
                    $query->whereBetween('start_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
                        ->orWhereBetween('end_date', [$start->format('Y-m-d'), $end->format('Y-m-d')]);
                })
                ->get();
        }

        while ($current->lte($end)) {
            // Check weekend (Sun)
            if ($current->isSunday()) {
                $current->addDay();
                continue;
            }

            // Check holidays
            $isHoliday = false;
            foreach ($holidays as $holiday) {
                if ($current->between(Carbon::parse($holiday->start_date), Carbon::parse($holiday->end_date))) {
                    $isHoliday = true;
                    break;
                }
            }

            if (!$isHoliday) {
                $totalDays++;
            }
            $current->addDay();
        }

        return $totalDays;
    }

    public static function hasOverlappingLeave($employeeId, $startDate, $endDate, $excludeId = null)
    {
        $start = Carbon::parse($startDate)->format('Y-m-d');
        $end = Carbon::parse($endDate)->format('Y-m-d');

        return self::where('employee_id', $employeeId)
            ->where(function ($query) use ($excludeId) {
                if ($excludeId) {
                    $query->where('id', '!=', $excludeId);
                }
            })
            ->whereIn('status', ['pending', 'approved'])
            ->where(function ($query) use ($start, $end) {
                $query->where(function ($q) use ($start, $end) {
                    $q->where('start_date', '<=', $end)
                        ->where('end_date', '>=', $start);
                });
            })
            ->exists();
    }

    /**
     * Remaining balance for the leave year that contains $date (default: today).
     * Recalculates credits first so accrual / carry forward is always up to date.
     */
    public static function getLeaveBalance($employeeId, $leaveTypeId, $date = null)
    {
        $employee = Employee::find($employeeId);
        $leaveType = LeaveType::find($leaveTypeId);

        if (! $employee || ! $leaveType) {
            return 0;
        }

        return app(\App\Services\LeaveBalanceService::class)
            ->refresh($leaveType, $employee, $date)
            ->remaining;
    }

}
