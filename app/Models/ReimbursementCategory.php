<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReimbursementCategory extends Model
{
    protected $fillable = ['company_id', 'name', 'expense_limit', 'is_active'];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
