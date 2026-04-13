<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VariablePayment extends Model
{
    protected $table = 'employee_variable_payments';

    protected $fillable = [
        'company_id', 'employee_id', 'type', 'amount', 
        'month_year', 'description', 'is_processed'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
