<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryArrear extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'month_year_for', 'amount', 
        'reason', 'is_processed', 'payroll_batch_id'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
