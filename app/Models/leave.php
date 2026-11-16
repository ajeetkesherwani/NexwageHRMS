<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use App\Models\Holiday;
use App\Models\EmployeeLeaveBalance;
use App\Models\OfficeShift;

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

    public static function calculateLeaveDays($startDate, $endDate, $isHalfDay = false, $companyId = null, ?OfficeShift $officeShift = null)
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        $holidays = [];
        if ($companyId) {
            $holidays = Holiday::where('company_id', $companyId)
                ->where(function ($query) use ($start, $end) {
                    $query->where('start_date', '<=', $end->format('Y-m-d'))
                        ->where('end_date', '>=', $start->format('Y-m-d'));
                })
                ->get();
        }

        $isWorkingDay = function (Carbon $date) use ($officeShift, $holidays) {
            if ($officeShift) {
                if ($officeShift->isOffOn($date)) {
                    return false;
                }
            } elseif ($date->isSunday()) {
                return false;
            }

            foreach ($holidays as $holiday) {
                if ($date->between(Carbon::parse($holiday->start_date), Carbon::parse($holiday->end_date))) {
                    return false;
                }
            }

            return true;
        };

        if ($isHalfDay) {
            return $isWorkingDay($start) ? 0.5 : 0;
        }

        $totalDays = 0;
        $current = $start->copy();

        while ($current->lte($end)) {
            if ($isWorkingDay($current)) {
                $totalDays++;
            }
            $current->addDay();
        }

        return $totalDays;
    }

    public static function sumLeaveDaysForPeriod($employeeId, $leaveTypeId, $startDate, $endDate, $companyId, ?OfficeShift $officeShift = null): float
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();

        return (float) self::where('employee_id', $employeeId)
            ->where('leave_type_id', $leaveTypeId)
            ->whereIn('status', ['pending', 'approved'])
            ->where('start_date', '<=', $end->toDateString())
            ->where('end_date', '>=', $start->toDateString())
            ->get()
            ->sum(function (self $leave) use ($start, $end, $companyId, $officeShift) {
                $leaveStart = Carbon::parse($leave->getRawOriginal('start_date'));
                $leaveEnd = Carbon::parse($leave->getRawOriginal('end_date'));
                $effectiveStart = $leaveStart->greaterThan($start) ? $leaveStart : $start;
                $effectiveEnd = $leaveEnd->lessThan($end) ? $leaveEnd : $end;

                return self::calculateLeaveDays(
                    $effectiveStart,
                    $effectiveEnd,
                    (bool) $leave->is_half_day,
                    $companyId,
                    $officeShift
                );
            });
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

    public static function getLeaveBalance($employeeId, $leaveTypeId)
    {
        $year = Carbon::now()->year;
        $balance = EmployeeLeaveBalance::where('employee_id', $employeeId)
            ->where('leave_type_id', $leaveTypeId)
            ->where('year', $year)
            ->first();

        return $balance ? $balance->remaining : 0;
    }

}
