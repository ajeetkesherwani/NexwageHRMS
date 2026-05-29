<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaxSpecialRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'financial_year',
        'income_type',
        'tax_rate',
    ];
}
