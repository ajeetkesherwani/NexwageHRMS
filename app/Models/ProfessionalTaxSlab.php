<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfessionalTaxSlab extends Model
{
    protected $fillable = [
        'company_id', 'state', 'salary_from', 'salary_to', 'tax_amount'
    ];
}
