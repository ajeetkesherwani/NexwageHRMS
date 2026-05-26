<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendancePolicyOtRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'attendance_policy_id',
        'ot_enabled',
        'ot_calculation_type',
        'ot_start_after_minutes',
        'minimum_ot_minutes',
        'round_off_minutes',
        'normal_ot_multiplier',
        'holiday_ot_multiplier',
        'weekend_ot_multiplier',
        'night_ot_multiplier',
        'max_ot_per_day',
        'max_ot_per_month',
        'requires_approval',
        'auto_approve',
        'include_in_payroll',
        'effective_from',
        'effective_to',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'ot_enabled' => 'boolean',
        'requires_approval' => 'boolean',
        'auto_approve' => 'boolean',
        'include_in_payroll' => 'boolean',
        'status' => 'boolean',
        'effective_from' => 'date',
        'effective_to' => 'date',
    ];

    public function attendancePolicy()
    {
        return $this->belongsTo(AttendancePolicy::class);
    }
}
