<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnboardingTask extends Model
{
    protected $table = 'onboarding_tasks';

    protected $guarded = ['id'];

    protected $casts = ['is_completed' => 'boolean', 'is_mandatory' => 'boolean'];

}
