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
        'year_type',
        'financial_year_start_month',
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
        'year_type' => 'string',
        'financial_year_start_month' => 'integer',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function employeeLeaveAllocations()
    {
        return $this->hasMany(EmployeeLeaveAllocation::class);
    }

    public function getYearStart($date = null)
    {
        $date = $date ? \Carbon\Carbon::parse($date) : \Carbon\Carbon::now();
        $year = $date->year;

        if (($this->year_type ?? 'financial') === 'calendar') {
            return \Carbon\Carbon::createFromDate($year, 1, 1)->startOfDay();
        }

        // Financial Year logic
        $startMonth = $this->financial_year_start_month ?? 4;
        if ($date->month < $startMonth) {
            $year--;
        }
        return \Carbon\Carbon::createFromDate($year, $startMonth, 1)->startOfDay();
    }

    public function getYearEnd($date = null)
    {
        return $this->getYearStart($date)->addYear()->subDay()->endOfDay();
    }

    public function getNextAllocationDate()
    {
        $now = \Carbon\Carbon::now();

        switch ($this->allocation_frequency) {
            case 'monthly':
                if (!$this->allocation_day)
                    return null;
                // Day 29-31 falls back to the month's last day (e.g. 30 -> 28/29 Feb)
                $date = $now->copy()->startOfMonth();
                $date->day(min($this->allocation_day, $date->daysInMonth));
                if ($date->isPast()) {
                    $date = $now->copy()->startOfMonth()->addMonthNoOverflow();
                    $date->day(min($this->allocation_day, $date->daysInMonth));
                }
                return $date->format('Y-m-d');

            case 'yearly':
                if (!$this->allocation_day || !$this->allocation_month)
                    return null;

                // If it's yearly, it's a fixed month/day. year_type determines the reference window but fixed date is fixed.
                $date = \Carbon\Carbon::createFromDate($now->year, $this->allocation_month, $this->allocation_day);
                if ($date->isPast()) {
                    $date->addYear();
                }
                return $date->format('Y-m-d');

            case 'quarterly':
                // Quarterly logic aligns with financial year if selected
                $startMonth = (($this->year_type ?? 'financial') === 'financial') ? ($this->financial_year_start_month ?? 4) : 1;

                $diff = ($now->month - $startMonth + 12) % 12;
                $quarterIndex = floor($diff / 3);
                $qStartMonth = ($startMonth + ($quarterIndex * 3) - 1) % 12 + 1;

                $qYear = $now->year;
                if ($qStartMonth > $now->month) {
                    $qYear--;
                }

                $quarterStartDate = \Carbon\Carbon::createFromDate($qYear, $qStartMonth, 1);
                $offset = $this->allocation_offset_days ?? 0;
                $date = $quarterStartDate->copy()->addDays($offset);

                if ($date->isPast()) {
                    // Next quarter
                    $nextQuarterStartMonth = ($qStartMonth + 3 - 1) % 12 + 1;
                    $nextQYear = $qYear;
                    if ($nextQuarterStartMonth < $qStartMonth) {
                        $nextQYear++;
                    }
                    $date = \Carbon\Carbon::createFromDate($nextQYear, $nextQuarterStartMonth, 1)->addDays($offset);
                }

                return $date->format('Y-m-d');
        }

        return null;
    }
}
