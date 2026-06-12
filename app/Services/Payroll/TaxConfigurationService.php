<?php

namespace App\Services\Payroll;

use Illuminate\Support\Facades\DB;
use App\Models\TaxRegimeSlab;
use App\Models\TaxSpecialRate;
use App\Models\TaxSurcharge;
use App\Models\TaxCess;
use Illuminate\Support\Facades\Cache;

class TaxConfigurationService
{
    /**
     * Get the tax slabs for a specific regime, financial year, and company.
     * Defaults to company_id = null if no specific slabs are set for the company.
     */
    public function getSlabs($companyId, $regime, $financialYear, $gender = 'all')
    {
        $regimeKey = $regime === 'new' ? 'new_regime' : 'old_regime';
        $slabs = config("tax.{$regimeKey}.slabs", []);

        return collect($slabs)->map(function ($slab) {
            return (object) [
                'min_amount' => $slab['min'],
                'max_amount' => $slab['max'],
                'tax_rate' => $slab['rate'] * 100 // Convert decimal to percentage for backwards compatibility
            ];
        });
    }

    public function getSpecialRate($companyId, $financialYear, $incomeType)
    {
        $specialRates = config('tax.special_rates', [
            'stcg_equity' => 20.0,
            'stcg_other' => 0.0,
            'ltcg_equity' => 12.5,
            'ltcg_debt' => 12.5,
            'stcg_111a' => 15.0,
            'ltcg_112a' => 10.0,
            'ltcg' => 20.0,
            'crypto' => 30.0,
            'lottery' => 30.0,
        ]);

        return $specialRates[$incomeType] ?? 0.0;
    }

    public function getSpecialRateExemption($companyId, $financialYear, $incomeType)
    {
        $exemptions = config('tax.special_rate_exemptions', [
            'stcg_equity' => 0.0,
            'stcg_other' => 0.0,
            'ltcg_equity' => 125000.0,
            'ltcg_debt' => 0.0,
            'stcg_111a' => 0.0,
            'ltcg_112a' => 0.0,
            'ltcg' => 0.0,
            'crypto' => 0.0,
            'lottery' => 0.0,
        ]);

        return $exemptions[$incomeType] ?? 0.0;
    }

    public function getSurcharges($companyId, $regime, $financialYear)
    {
        $regimeKey = $regime === 'new' ? 'new_regime' : 'old_regime';
        $surcharges = config("tax.{$regimeKey}.surcharge_slabs", []);

        return collect($surcharges)->map(function ($surcharge) {
            return (object) [
                'min_amount' => $surcharge['min'],
                'max_amount' => $surcharge['max'],
                'surcharge_rate' => $surcharge['rate'] * 100 // Convert decimal to percentage
            ];
        });
    }

    public function getCessRate($companyId, $financialYear)
    {
        return config('tax.cess_rate', 0.04) * 100;
    }
}
