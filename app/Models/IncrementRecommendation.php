<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IncrementRecommendation extends Model
{
    protected $table = 'increment_recommendations';

    protected $guarded = ['id'];


    public function employee() { return $this->belongsTo(Employee::class, "employee_id"); }
    public function cycle() { return $this->belongsTo(AppraisalCycle::class, "cycle_id"); }
    public function currentDesignation() { return $this->belongsTo(designation::class, "current_designation_id"); }
    public function recommendedDesignation() { return $this->belongsTo(designation::class, "recommended_designation_id"); }
}
