<?php

namespace App\Http\Controllers;

use App\Models\ReimbursementCategory;
use Illuminate\Http\Request;
use App\Models\Company;

class ReimbursementCategoryController extends Controller
{
    public function index(Request $request)
    {
        $logged_user = auth()->user();

        if ($logged_user->company_id) {
            $companyIds = Company::where('id', $logged_user->company_id)
                ->where('is_active', 1)
                ->pluck('id')
                ->toArray();
        } else {
            $companyIds = Company::where('user_id', $logged_user->id)
                ->pluck('id')
                ->toArray();
        }

        $companyData = Company::whereIn('id', $companyIds)->get(['id', 'company_name']);
        $company_id = $request->company_id ?? session('company_id');
        if (!$company_id && auth()->user()->role_users_id != 1) {
            $company_id = auth()->user()->company_id;
        }

        $query = ReimbursementCategory::query();
        if ($company_id) {
            $query->where('company_id', $company_id);
        }

        $categories = $query->get();
        return view('reimbursement_categories.index', compact('categories', 'companyData'));
    }

    public function store(Request $request)
    {
        $company_id = $request->company_id ?? session('company_id');
        if (!$company_id) {
            $company_id = auth()->user()->company_id;
        }

        $request->validate([
            'name' => 'required|string',
            'expense_limit' => 'nullable|numeric|min:0'
        ]);

        ReimbursementCategory::create([
            'company_id' => $company_id,
            'name' => $request->name,
            'expense_limit' => $request->expense_limit,
            'is_active' => $request->has('is_active') ? true : false
        ]);

        return redirect()->back()->with('success', 'Category added successfully');
    }

    public function update(Request $request, $id)
    {
        $category = ReimbursementCategory::findOrFail($id);

        $request->validate([
            'name' => 'required|string',
            'expense_limit' => 'nullable|numeric|min:0'
        ]);

        $data = [
            'name' => $request->name,
            'expense_limit' => $request->expense_limit,
            'is_active' => $request->has('is_active') ? true : false
        ];

        if (auth()->user()->role_users_id == 1 && $request->has('company_id')) {
            $data['company_id'] = $request->company_id;
        }

        $category->update($data);

        return redirect()->back()->with('success', 'Category updated successfully');
    }

    public function destroy($id)
    {
        $category = ReimbursementCategory::findOrFail($id);
        $category->delete();

        return redirect()->back()->with('success', 'Category deleted successfully');
    }
}
