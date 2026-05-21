<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendancePolicyLog extends Model
{
    protected $fillable = [
        'employee_id',
        'company_id',
        'attendance_policy_id',
        'attendance_id',
        'leave_type_id',
        'action_date',
        'attendance_status',
        'action_type',
        'days',
        'leave_balance_before',
        'leave_balance_after',
        'remarks',
        'included_in_payroll',
        'counts_for_payroll',
        'payroll_month_year',
    ];

    protected $casts = [
        'action_date' => 'date',
        'days' => 'decimal:2',
        'leave_balance_before' => 'decimal:2',
        'leave_balance_after' => 'decimal:2',
        'included_in_payroll' => 'boolean',
        'counts_for_payroll' => 'boolean',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function attendancePolicy(): BelongsTo
    {
        return $this->belongsTo(AttendancePolicy::class);
    }

    public static function actionLabel(string $type): string
    {
        return match ($type) {
            'leave_deduct' => 'Leave deducted',
            'lop' => 'LOP (salary)',
            'lop_shortfall' => 'LOP (no leave balance)',
            default => ucwords(str_replace('_', ' ', $type)),
        };
    }
}
