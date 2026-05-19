<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryStructureComponent extends Model
{
    protected $fillable = [
        'salary_structure_id',
        'salary_component_id',
        'override_value',
        'sort_order',
        'is_mandatory',
    ];

    protected $casts = [
        'override_value' => 'decimal:4',
        'is_mandatory' => 'boolean',
    ];

    public function salaryStructure()
    {
        return $this->belongsTo(SalaryStructure::class);
    }

    public function salaryComponent()
    {
        return $this->belongsTo(SalaryComponent::class);
    }
}
