<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TaxRegimeSlab;
use App\Models\TaxSpecialRate;
use App\Models\TaxSurcharge;
use App\Models\TaxCess;
use App\Http\Controllers\Concerns\ResolvesPayrollCompanyContext;

class TaxConfigurationController extends Controller
{
    use ResolvesPayrollCompanyContext;

    public function index(Request $request)
    {
        $companies = $this->accessibleBranchCompanies();
        $companyId = $this->resolvePayrollCompanyId($request);
        $financialYear = $request->get('financial_year', '2024-25');

        $slabs = TaxRegimeSlab::when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->where('financial_year', $financialYear)
            ->get();

        $specialRates = TaxSpecialRate::when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->where('financial_year', $financialYear)
            ->get();

        $surcharges = TaxSurcharge::when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->where('financial_year', $financialYear)
            ->get();

        $cess = TaxCess::when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->where('financial_year', $financialYear)
            ->first();

        return view('payroll.admin.tax-configuration.index', compact(
            'companies', 'companyId', 'financialYear', 'slabs', 'specialRates', 'surcharges', 'cess'
        ));
    }

    public function storeSlab(Request $request)
    {
        $data = $request->validate([
            'company_id' => 'required|integer',
            'financial_year' => 'required|string',
            'regime' => 'required|string',
            'min_amount' => 'required|numeric',
            'max_amount' => 'nullable|numeric',
            'tax_rate' => 'required|numeric',
            'gender' => 'nullable|string'
        ]);

        TaxRegimeSlab::create($data);
        return back()->with('success', 'Tax slab added successfully.');
    }

    public function destroySlab($id)
    {
        TaxRegimeSlab::findOrFail($id)->delete();
        return back()->with('success', 'Tax slab deleted.');
    }

    public function storeSpecialRate(Request $request)
    {
        $data = $request->validate([
            'company_id' => 'required|integer',
            'financial_year' => 'required|string',
            'income_type' => 'required|string',
            'tax_rate' => 'required|numeric',
        ]);

        TaxSpecialRate::create($data);
        return back()->with('success', 'Special rate added successfully.');
    }

    public function destroySpecialRate($id)
    {
        TaxSpecialRate::findOrFail($id)->delete();
        return back()->with('success', 'Special rate deleted.');
    }

    public function storeSurcharge(Request $request)
    {
        $data = $request->validate([
            'company_id' => 'required|integer',
            'financial_year' => 'required|string',
            'regime' => 'required|string',
            'min_amount' => 'required|numeric',
            'max_amount' => 'nullable|numeric',
            'surcharge_rate' => 'required|numeric',
        ]);

        TaxSurcharge::create($data);
        return back()->with('success', 'Surcharge added successfully.');
    }

    public function destroySurcharge($id)
    {
        TaxSurcharge::findOrFail($id)->delete();
        return back()->with('success', 'Surcharge deleted.');
    }

    public function storeCess(Request $request)
    {
        $data = $request->validate([
            'company_id' => 'required|integer',
            'financial_year' => 'required|string',
            'cess_rate' => 'required|numeric',
        ]);

        $cess = TaxCess::where('company_id', $data['company_id'])
            ->where('financial_year', $data['financial_year'])
            ->first();

        if ($cess) {
            $cess->update(['cess_rate' => $data['cess_rate']]);
        } else {
            TaxCess::create($data);
        }
        return back()->with('success', 'Cess updated successfully.');
    }
}
