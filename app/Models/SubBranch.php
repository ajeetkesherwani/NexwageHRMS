<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubBranch extends Model
{
    use HasFactory;

    protected $table = 'sub_branch';

    protected $fillable = [
        'company_id',
        'branch_code',
        'branch_name',
        'state',
        'address',
        'gstin',
        'pf_code',
        'esi_code',
        'pf_registration',
        'tan_number',
        'phone',
        'email',
        'attendance_radius',
        'is_active',
    ];

    // Relationships
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function branchJoiningLeaveRules()
    {
        return $this->hasMany(BranchJoiningLeaveRule::class, 'branch_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch($query, $term)
    {
        return $query->where('branch_name', 'like', "%{$term}%")
                     ->orWhere('branch_code', 'like', "%{$term}%")
                     ->orWhere('gstin', 'like', "%{$term}%");
    }
}
