<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PayrollBatch extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'company_id',
        'financial_year_id',
        'month_year',
        'processing_date',
        'status',
        'total_earnings',
        'total_deductions',
        'net_payable',
        'created_by'
    ];

    public function financialYear()
    {
        return $this->belongsTo(FinancialYear::class);
    }

    public function items()
    {
        return $this->hasMany(PayrollBatchItem::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
