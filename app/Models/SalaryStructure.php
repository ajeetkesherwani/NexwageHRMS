<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalaryStructure extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'name',
        'description',
        'min_ctc',
        'max_ctc',
        'is_active',
        'is_default',
        'effective_from',
    ];

    protected $casts = [
        'min_ctc' => 'decimal:2',
        'max_ctc' => 'decimal:2',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'effective_from' => 'date',
    ];

    public function company()
    {
        return $this->belongsTo(company::class, 'company_id');
    }

    public function structureComponents()
    {
        return $this->hasMany(SalaryStructureComponent::class)->orderBy('sort_order');
    }

    public function components()
    {
        return $this->belongsToMany(SalaryComponent::class, 'salary_structure_components')
            ->withPivot(['override_value', 'sort_order', 'is_mandatory', 'id'])
            ->withTimestamps()
            ->orderBy('salary_structure_components.sort_order');
    }
}
