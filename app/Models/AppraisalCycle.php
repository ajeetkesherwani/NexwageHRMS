<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppraisalCycle extends Model
{
    protected $table = 'appraisal_cycles';

    protected $guarded = ['id'];

    protected $casts = ['criteria' => 'array'];

    public function participants() { return $this->hasMany(AppraisalParticipant::class, "cycle_id"); }
    public function company() { return $this->belongsTo(Company::class, "company_id"); }

    public function criteriaList(): array
    {
        $c = $this->criteria;
        return is_array($c) && count($c) ? $c : ["Job Knowledge", "Quality of Work", "Productivity", "Communication", "Teamwork", "Initiative", "Attendance & Punctuality"];
    }
}
