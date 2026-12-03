<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $fillable = ['name', 'price', 'interval', 'employee_limit', 'modules', 'features'];
    protected $casts = [
        'features' => 'array',
        'modules' => 'array',
    ];
}
