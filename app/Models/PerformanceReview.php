<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerformanceReview extends Model
{
    protected $table = 'performance_reviews';

    protected $guarded = ['id'];

    protected $casts = ['ratings' => 'array', 'submitted_at' => 'datetime'];

    public function cycle() { return $this->belongsTo(AppraisalCycle::class, "cycle_id"); }
    public function participant() { return $this->belongsTo(AppraisalParticipant::class, "participant_id"); }
    public function employee() { return $this->belongsTo(Employee::class, "employee_id"); }
    public function reviewer() { return $this->belongsTo(Employee::class, "reviewer_id"); }
}
