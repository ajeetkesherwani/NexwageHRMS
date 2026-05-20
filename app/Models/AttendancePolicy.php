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
        'auto_lop_enabled',
        'auto_leave_deduction',
        'deduct_leave_type_id',
        'effective_from',
        'effective_to',
        'status',
        'created_by',
        'updated_by',
    ];

    public function penaltyRules()
    {
        return $this->hasMany(AttendancePenaltyRule::class, 'attendance_policy_id');
    }
}
