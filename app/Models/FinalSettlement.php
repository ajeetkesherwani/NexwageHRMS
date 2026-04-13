<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinalSettlement extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'last_working_date', 'unpaid_salary', 
        'leave_encashment', 'gratuity_amount', 'notice_period_deduction', 
        'other_deductions', 'net_settlement', 'status', 'remarks'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
