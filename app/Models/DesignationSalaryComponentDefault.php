<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DesignationSalaryComponentDefault extends Model
{
    protected $fillable = [
        'company_id', 'designation_id', 'salary_component_id', 'default_amount',
    ];

    protected $casts = [
        'default_amount' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(company::class, 'company_id');
    }

    public function designation()
    {
        return $this->belongsTo(designation::class, 'designation_id');
    }

    public function salaryComponent()
    {
        return $this->belongsTo(SalaryComponent::class, 'salary_component_id');
    }
}
