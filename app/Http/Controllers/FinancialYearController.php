<?php

namespace App\Http\Controllers;

use App\Models\FinancialYear;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinancialYearController extends Controller
{
    public function index(Request $request)
    {
        $logged_user = auth()->user();
        if ($logged_user->type == "company") {
            $companyIds = Company::accessibleFor($logged_user)
                ->where('is_active', 1)
                ->get(['id', 'company_name']);
        } else {
            $companyIds = Company::where('user_id', $logged_user->id)->get(['id', 'company_name']);
        }
        $financialYears = FinancialYear::whereIn('company_id', $companyIds)->orderBy('start_date', 'desc')->get();
        return view('financial_years.index', compact('financialYears'));
    }

    public function create()
    {
        $logged_user = auth()->user();
        if ($logged_user->type == "company") {
            $companyIds = Company::accessibleFor($logged_user)
                ->where('is_active', 1)
                ->get(['id', 'company_name']);
        }elseif($logged_user->type == "branch"){
            $companyIds = Company::where('user_id', $logged_user->id)->get(['id', 'company_name']);
        } else {
            $companyIds = Company::where('user_id', $logged_user->id)->get(['id', 'company_name']);
        }
        
        return view('financial_years.create', compact('companyIds'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'is_current' => 'boolean'
        ]);

        // $companyId = auth()->user()->company_id;

        DB::transaction(function () use ($request) {
            $isCurrent = $request->input('is_current', false);

            if ($isCurrent) {
                FinancialYear::where('company_id', $request->company_id)->update(['is_current' => false]);
            }

            FinancialYear::create([
                'company_id' => $request->company_id,
                'name' => $request->name,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'is_current' => $isCurrent,
            ]);
        });

        return redirect()->route('financial-years.index')->with('success', 'Financial Year created successfully.');
    }

    public function edit(FinancialYear $financialYear)
    {
        $logged_user = auth()->user();
        if ($logged_user->company_id) {
            $companyIds = Company::accessibleFor($logged_user)
                ->where('is_active', 1)
                ->get(['id', 'company_name']);
        } else {
            $companyIds = Company::where('user_id', $logged_user->id)->get(['id', 'company_name']);
        }
        return view('financial_years.edit', compact('financialYear', 'companyIds'));
    }

    public function update(Request $request, FinancialYear $financialYear)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'is_current' => 'boolean'
        ]);

        DB::transaction(function () use ($request, $financialYear) {
            $isCurrent = $request->input('is_current', false);

            if ($isCurrent && !$financialYear->is_current) {
                FinancialYear::where('company_id', $request->company_id ?? $financialYear->company_id)->update(['is_current' => false]);
            }

            $financialYear->update([
                'company_id' => $request->company_id ?? $financialYear->company_id,
                'name' => $request->name,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'is_current' => $isCurrent,
            ]);
        });

        return redirect()->route('financial-years.index')->with('success', 'Financial Year updated successfully.');
    }

    public function destroy(FinancialYear $financialYear)
    {
        $financialYear->delete();
        return redirect()->route('financial-years.index')->with('success', 'Financial Year deleted successfully.');
    }
}
