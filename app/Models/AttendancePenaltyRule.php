<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendancePenaltyRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'attendance_policy_id',
        'event_type',
        'threshold',
        'penalty_mode',
        'penalty_value',
        'leave_type_id',
        'effective_from',
        'effective_to',
        'status',
        'created_by',
        'updated_by',
    ];

    public function attendancePolicy()
    {
        return $this->belongsTo(AttendancePolicy::class, 'attendance_policy_id');
    }

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id');
    }
}
