<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalaryVariable extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'variable_name',
        'variable_type',
        'variable_value',
    ];

    public function company()
    {
        return $this->belongsTo(\App\Models\Company::class);
    }
}
