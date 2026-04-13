<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryComponent extends Model
{
    protected $fillable = [
        'company_id', 'name', 'code', 'type', 'calculation_type', 
        'default_value', 'parent_component_id', 'is_statutory', 
        'is_taxable', 'is_active'
    ];

    public function company()
    {
        return $this->belongsTo(company::class);
    }
}
