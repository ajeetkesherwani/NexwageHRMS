<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesPayrollCompanyContext;
use App\Models\ProfessionalTaxSlab;
use App\Models\State;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PTSlabController extends Controller
{
    use ResolvesPayrollCompanyContext;

    public function index(Request $request)
    {
        $companies = $this->accessibleBranchCompanies();
        $companyId = $this->resolvePayrollCompanyId($request, 'payroll_pt_company_id');

        $slabs = collect();
        if ($companyId) {
            $slabs = ProfessionalTaxSlab::where('company_id', $companyId)
                ->orderBy('state')
                ->orderBy('salary_from')
                ->get();
        }

        $indianStates = State::where('country_id', 99)->orderBy('name')->pluck('name');

        return view('settings.payroll.pt_slabs.index', compact('slabs', 'indianStates', 'companyId', 'companies'));
    }

    public function store(Request $request)
    {
        $companyId = $this->resolvePayrollCompanyId($request, 'payroll_pt_company_id');
        if (! $companyId) {
            return response()->json(['error' => __('Please select a branch company first.')], 422);
        }

        $validator = Validator::make($request->all(), [
            'state' => 'required|string|max:100',
            'salary_from' => 'required|numeric|min:0',
            'salary_to' => 'nullable|numeric|gte:salary_from',
            'tax_amount' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()], 422);
        }

        ProfessionalTaxSlab::create([
            'company_id' => $companyId,
            'state' => $request->state,
            'salary_from' => $request->salary_from,
            'salary_to' => $request->salary_to,
            'tax_amount' => $request->tax_amount,
        ]);

        return response()->json(['success' => __('PT slab saved.')]);
    }

    public function destroy(ProfessionalTaxSlab $pt_slab)
    {
        $this->assertPayrollCompanyAccessible((int) $pt_slab->company_id);
        $pt_slab->delete();

        return response()->json(['success' => __('PT slab deleted.')]);
    }
}
