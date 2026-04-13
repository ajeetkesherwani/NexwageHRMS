<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollBatchItem extends Model
{
    protected $fillable = [
        'payroll_batch_id', 'employee_id', 'basic_salary', 'gross_earnings', 
        'total_deductions', 'net_salary', 'lop_days', 'lop_amount', 
        'earnings_breakdown', 'deductions_breakdown', 'statutory_breakdown'
    ];

    protected $casts = [
        'earnings_breakdown' => 'array',
        'deductions_breakdown' => 'array',
        'statutory_breakdown' => 'array',
    ];

    public function batch()
    {
        return $this->belongsTo(PayrollBatch::class, 'payroll_batch_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
