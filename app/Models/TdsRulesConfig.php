<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TdsRulesConfig extends Model
{
    protected $fillable = [
        'company_id',
        'financial_year',
        'rule_group',
        'rule_key',
        'value',
        'unit',
        'description',
        'effective_from',
        'effective_to',
        'is_active',
    ];

    protected $casts = [
        'is_active'      => 'boolean',
        'effective_from' => 'date',
        'effective_to'   => 'date',
        'value'          => 'decimal:4',
    ];

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForFy(Builder $query, string $fy): Builder
    {
        return $query->where('financial_year', $fy);
    }
}
