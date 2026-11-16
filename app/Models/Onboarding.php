<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Onboarding extends Model
{
    protected $table = 'onboardings';

    protected $guarded = ['id'];


    public function tasks() { return $this->hasMany(OnboardingTask::class, "onboarding_id"); }
    public function documents() { return $this->hasMany(OnboardingDocument::class, "onboarding_id"); }
    public function employee() { return $this->belongsTo(Employee::class, "employee_id"); }
    public function company() { return $this->belongsTo(Company::class, "company_id"); }
    public function offerLetter() { return $this->belongsTo(OfferLetter::class, "offer_letter_id"); }

    public function progress(): int
    {
        $total = $this->tasks->count() + $this->documents->count();
        if ($total === 0) {
            return 0;
        }
        $done = $this->tasks->where("is_completed", true)->count()
            + $this->documents->whereIn("status", ["uploaded", "verified"])->count();
        return (int) round($done * 100 / $total);
    }
}
