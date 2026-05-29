<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaxCess extends Model
{
    use HasFactory;

    protected $table = 'tax_cess';

    protected $fillable = [
        'company_id',
        'financial_year',
        'cess_rate',
    ];
}
