<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaxRegimeSlab extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'regime',
        'financial_year',
        'min_amount',
        'max_amount',
        'tax_rate',
        'gender',
    ];
}
