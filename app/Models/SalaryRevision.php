<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryRevision extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'old_salary', 'new_salary', 'effective_date', 'reason'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
