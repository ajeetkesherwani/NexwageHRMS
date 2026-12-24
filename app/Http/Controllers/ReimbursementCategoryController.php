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

        $companyData = Company::accessibleFor($logged_user)
            ->where('is_active', 1)
            ->get(['id', 'company_name']);
        $companyIds = $companyData->pluck('id')->map(fn ($id) => (int) $id)->all();

        $ownerId = \App\Services\Payroll\PayrollOrganizationScope::tenantOwnerUserId($logged_user);
        $ownerUser = \App\Models\User::find($ownerId);
        if ($ownerUser && $ownerUser->company_id) {
            $companyIds[] = (int) $ownerUser->company_id;
        }
        if ($logged_user->company_id) {
            $companyIds[] = (int) $logged_user->company_id;
        }
        $companyIds = array_values(array_unique(array_filter($companyIds)));

        $company_id = $request->company_id ?? session('company_id');
        $query = ReimbursementCategory::query();
        if ($company_id && in_array((int) $company_id, $companyIds, true)) {
            $filterIds = [(int) $company_id];
            if ($ownerUser && $ownerUser->company_id) {
                $filterIds[] = (int) $ownerUser->company_id;
            }
            $query->whereIn('company_id', array_values(array_unique($filterIds)));
        } elseif ((int) $logged_user->role_users_id !== 1) {
            $query->whereIn('company_id', !empty($companyIds) ? $companyIds : [0]);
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
