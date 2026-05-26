<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryBasic extends Model
{
    protected $fillable = [
        'employee_id',
        'month_year',
        'first_date',
        'payslip_type',
        'ctc',
        'hra_city_type',
        'basic_salary',
        'lop_basic',
        'hra_amount',
        'total_primary_allowances',
    ];

    protected $casts = [
        'ctc' => 'decimal:2',
        'basic_salary' => 'decimal:2',
        'lop_basic' => 'decimal:2',
        'hra_amount' => 'decimal:2',
        'total_primary_allowances' => 'decimal:2',
        'first_date' => 'date',
    ];

    /**
     * Monthly HRA suggestion from basic (metro 50%, non-metro 40% of basic).
     */
    public static function suggestedMonthlyHra(?string $hraCityType, float $basicSalary): float
    {
        $t = in_array($hraCityType, ['metro', 'non_metro'], true) ? $hraCityType : 'non_metro';
        $pct = $t === 'metro' ? 0.5 : 0.4;

        return round($basicSalary * $pct, 2);
    }

    public function resolvedHraAmount(): float
    {
        if ($this->hra_amount !== null) {
            return round((float) $this->hra_amount, 2);
        }

        return self::suggestedMonthlyHra($this->hra_city_type, (float) $this->basic_salary);
    }

    public function payslipMonthYear()
    {
        return $this->hasMany(Payslip::class, 'employee_id', 'employee_id');
    }
}
