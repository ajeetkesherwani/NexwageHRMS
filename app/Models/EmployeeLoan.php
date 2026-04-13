<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeLoan extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'loan_amount', 'emi_amount', 
        'remaining_balance', 'start_month_year', 'status'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
