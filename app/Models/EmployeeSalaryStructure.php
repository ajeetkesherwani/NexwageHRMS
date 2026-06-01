<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeSalaryStructure extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'salary_structure_id', 'salary_component_id',
        'amount', 'designation_max_amount', 'effective_from', 'effective_to', 'is_active', 'is_esic_applicable',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'designation_max_amount' => 'decimal:2',
        'is_active' => 'boolean',
        'is_esic_applicable' => 'boolean',
        'effective_from' => 'date',
        'effective_to' => 'date',
    ];

    public function salaryStructure()
    {
        return $this->belongsTo(SalaryStructure::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function salaryComponent()
    {
        return $this->belongsTo(SalaryComponent::class);
    }
}
