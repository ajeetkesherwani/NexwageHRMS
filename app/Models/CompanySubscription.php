<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySubscription extends Model
{
    protected $fillable = [
        'company_id', 'plan_id', 'starts_at', 'ends_at', 'status'
    ];

    public function company()
    {
        return $this->belongsTo(company::class);
    }

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }
}
