<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryArrear extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'arrear_type', 'component',
        'from_month', 'to_month', 'month_year_for', 'amount',
        'reason', 'is_processed', 'payroll_batch_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_processed' => 'boolean',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
