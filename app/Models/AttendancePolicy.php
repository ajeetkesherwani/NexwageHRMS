<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendancePolicy extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'policy_name',
        'late_grace_minutes',
        'early_exit_grace_minutes',
        'late_allowed_count',
        'halfday_after_minutes',
        'absent_after_minutes',
        'half_day_deduction_days',
        'absent_deduction_days',
        'auto_lop_enabled',
        'auto_leave_deduction',
        'deduct_leave_type_id',
        'effective_from',
        'effective_to',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'late_grace_minutes' => 'integer',
        'early_exit_grace_minutes' => 'integer',
        'late_allowed_count' => 'integer',
        'halfday_after_minutes' => 'integer',
        'absent_after_minutes' => 'integer',
        'half_day_deduction_days' => 'decimal:2',
        'absent_deduction_days' => 'decimal:2',
        'auto_lop_enabled' => 'boolean',
        'auto_leave_deduction' => 'boolean',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'status' => 'boolean',
    ];

    public function penaltyRules()
    {
        return $this->hasMany(AttendancePenaltyRule::class, 'attendance_policy_id');
    }
}
