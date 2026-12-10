<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySubscription extends Model
{
    protected $fillable = [
        'company_id', 'plan_id', 'starts_at', 'ends_at', 'status',
        'custom_employee_limit', 'custom_modules',
    ];
    protected $casts = [
        'custom_modules' => 'array',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }
}
