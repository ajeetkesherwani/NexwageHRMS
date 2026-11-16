<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnboardingDocument extends Model
{
    protected $table = 'onboarding_documents';

    protected $guarded = ['id'];

    protected $casts = ['is_mandatory' => 'boolean'];

}
