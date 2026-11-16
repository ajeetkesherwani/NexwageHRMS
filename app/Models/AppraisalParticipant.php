<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppraisalParticipant extends Model
{
    protected $table = 'appraisal_participants';

    protected $guarded = ['id'];


    public function cycle() { return $this->belongsTo(AppraisalCycle::class, "cycle_id"); }
    public function employee() { return $this->belongsTo(Employee::class, "employee_id"); }
    public function manager() { return $this->belongsTo(Employee::class, "manager_id"); }
    public function reviews() { return $this->hasMany(PerformanceReview::class, "participant_id"); }
}
