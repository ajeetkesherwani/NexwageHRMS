<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaxSurcharge extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'regime',
        'financial_year',
        'min_amount',
        'max_amount',
        'surcharge_rate',
    ];
}
