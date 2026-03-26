<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
	protected $fillable = [
		'company_id',
		'leave_type',
		'allocated_day',
        'leave_code',
        'max_per_month',
        'is_accrual_based',
        'accrual_per_month',
        'carry_forward_allowed',
        'max_carry_forward',
        'is_paid',
        'allow_exceed',
        'requires_approval',
        'allow_half_day',
        'max_consecutive_days',
        'applicable_gender',
        'is_system_generated',
		'allocation_frequency',
		'allocation_value',
		'pro_rata_applicable',
        'allocation_day',
        'allocation_month',
        'allocation_offset_days',
	];

    protected $casts = [
        'allocated_day' => 'float',
        'max_per_month' => 'float',
        'is_accrual_based' => 'boolean',
        'accrual_per_month' => 'float',
        'carry_forward_allowed' => 'boolean',
        'max_carry_forward' => 'float',
        'is_paid' => 'boolean',
        'allow_exceed' => 'boolean',
        'requires_approval' => 'boolean',
        'allow_half_day' => 'boolean',
        'max_consecutive_days' => 'integer',
        'is_system_generated' => 'boolean',
        'allocation_value' => 'float',
        'pro_rata_applicable' => 'boolean',
        'allocation_day' => 'integer',
        'allocation_month' => 'integer',
        'allocation_offset_days' => 'integer',
    ];

	public function company()
	{
		return $this->belongsTo(Company::class);
	}

    public function employeeLeaveAllocations()
    {
        return $this->hasMany(EmployeeLeaveAllocation::class);
    }

    public function getNextAllocationDate()
    {
        $now = \Carbon\Carbon::now();
        $year = $now->year;
        
        switch ($this->allocation_frequency) {
            case 'monthly':
                if (!$this->allocation_day) return null;
                $date = $now->copy()->day($this->allocation_day);
                if ($date->isPast()) {
                    $date->addMonth();
                }
                return $date->format('Y-m-d');

            case 'yearly':
                if (!$this->allocation_day || !$this->allocation_month) return null;
                $date = \Carbon\Carbon::createFromDate($year, $this->allocation_month, $this->allocation_day);
                if ($date->isPast()) {
                    $date->addYear();
                }
                return $date->format('Y-m-d');

            case 'quarterly':
                $quarter = $now->quarter;
                $quarterStartMonth = ($quarter - 1) * 3 + 1;
                $quarterStartDate = \Carbon\Carbon::createFromDate($year, $quarterStartMonth, 1);
                
                $offset = $this->allocation_offset_days ?? 0;
                $date = $quarterStartDate->copy()->addDays($offset);
                
                if ($date->isPast()) {
                    // Next quarter
                    $nextQuarter = $quarter == 4 ? 1 : $quarter + 1;
                    $nextYear = $quarter == 4 ? $year + 1 : $year;
                    $nextQuarterStartMonth = ($nextQuarter - 1) * 3 + 1;
                    $nextQuarterStartDate = \Carbon\Carbon::createFromDate($nextYear, $nextQuarterStartMonth, 1);
                    $date = $nextQuarterStartDate->copy()->addDays($offset);
                }
                return $date->format('Y-m-d');
        }

        return null;
    }
}
