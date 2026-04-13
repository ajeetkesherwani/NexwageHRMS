<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Form16Record extends Model
{
    protected $table = 'form16_records';

    protected $fillable = [
        'company_id', 'employee_id', 'financial_year_id', 
        'file_path', 'total_taxable_income', 'total_tax_deducted'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function financialYear()
    {
        return $this->belongsTo(FinancialYear::class);
    }
}
