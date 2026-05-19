<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeePerquisiteAssignment extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'perquisite_definition_id',
        'assigned_amount', 'designation_max_amount', 'meta',
        'effective_from', 'effective_to', 'is_active', 'status',
    ];

    protected $casts = [
        'assigned_amount' => 'decimal:2',
        'designation_max_amount' => 'decimal:2',
        'meta' => 'array',
        'is_active' => 'boolean',
        'effective_from' => 'date',
        'effective_to' => 'date',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function definition()
    {
        return $this->belongsTo(CompanyPerquisiteDefinition::class, 'perquisite_definition_id');
    }
}
