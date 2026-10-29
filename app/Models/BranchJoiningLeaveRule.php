<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BranchJoiningLeaveRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'joining_day_from',
        'joining_day_to',
        'allowed_leaves',
    ];

    protected $casts = [
        'company_id' => 'integer',
        'branch_id' => 'integer',
        'joining_day_from' => 'integer',
        'joining_day_to' => 'integer',
        'allowed_leaves' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    // public function branch()
    // {
    //     return $this->belongsTo(SubBranch::class, 'branch_id');
    // }
}
