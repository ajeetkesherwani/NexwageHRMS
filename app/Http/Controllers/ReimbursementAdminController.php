<?php

namespace App\Http\Controllers;

use App\Models\Reimbursement;
use App\Models\Employee;
use App\Models\ReimbursementCategory;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReimbursementAdminController extends Controller
{
    public function index(Request $request)
    {
        $logged_user = auth()->user();

        if ($logged_user->company_id) {
            $companyIds = Company::accessibleIds($logged_user);
            if ($logged_user->userType === 'company') {
                $companyIds[] = (int) $logged_user->company_id;
            }
            $companyIds = array_values(array_unique($companyIds));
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

        $query = Reimbursement::with(['employee', 'category']);
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        } elseif (!empty($companyIds)) {
            $query->whereIn('company_id', $companyIds);
        }

        $reimbursements = $query->orderBy('id', 'desc')->get();

        // Fetch valid data for the modal based on the filtered company
        $modal_company_id = $company_id ?? (auth()->user()->company_id ?? Company::first()->id);
        $employees = Employee::whereIn('company_id', !empty($companyIds) ? $companyIds : [$modal_company_id])->where('is_active', 1)->select('id', 'first_name', 'last_name')->get();
        $categoryCompanyIds = array_values(array_filter(array_unique(array_merge([$modal_company_id, auth()->user()->company_id], $companyIds))));
        $categories = ReimbursementCategory::whereIn('company_id', $categoryCompanyIds)->where('is_active', 1)->get();

        return view('reimbursements.index', compact('reimbursements', 'employees', 'categories', 'modal_company_id', 'companyData'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:employees,id',
            'category_id' => 'required|exists:reimbursement_categories,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string',
            'receipt_file' => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $employee = Employee::findOrFail($request->employee_id);
        $category = ReimbursementCategory::findOrFail($request->category_id);

        $allowedCategoryCompanyIds = [$employee->company_id];
        $empBranch = Company::find($employee->company_id);
        if ($empBranch && $empBranch->user_id) {
            $parentCompanyId = \App\Models\User::where('id', $empBranch->user_id)->value('company_id');
            if ($parentCompanyId) {
                $allowedCategoryCompanyIds[] = $parentCompanyId;
            }
        }
        if (auth()->check() && auth()->user()->company_id) {
            $allowedCategoryCompanyIds[] = auth()->user()->company_id;
        }

        if (!in_array((int) $category->company_id, array_map('intval', array_unique($allowedCategoryCompanyIds)), true)) {
            return response()->json(['message' => 'Employee and Category company mismatch.'], 422);
        }

        if ($category->expense_limit && $request->amount > $category->expense_limit) {
            return response()->json(['message' => 'Amount exceeds the category limit of ₹' . $category->expense_limit], 422);
        }

        $receipt_file = null;
        if ($request->hasFile('receipt_file')) {
            $file = $request->file('receipt_file');
            $receipt_file = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/reimbursements'), $receipt_file);
        }

        Reimbursement::create([
            'employee_id' => $employee->id,
            'company_id' => $employee->company_id,
            'category_id' => $category->id,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'amount' => $request->amount,
            'description' => $request->description,
            'receipt_file' => $receipt_file,
            'status' => 'Pending',
        ]);

        return response()->json(['success' => 'Reimbursement created successfully.']);
    }

    public function show($id)
    {
        $logged_user = auth()->user();
        $query = Reimbursement::with(['employee', 'category', 'approver'])->where('id', $id);
        if ($logged_user->company_id) {
            $ids = Company::accessibleIds($logged_user);
            if ($logged_user->userType === 'company') {
                $ids[] = (int) $logged_user->company_id;
            }
            $query->whereIn('company_id', array_values(array_unique($ids)));
        }
        $reimbursement = $query->firstOrFail();

        return view('reimbursements.show', compact('reimbursement'));
    }

    public function updateStatus(Request $request, $id)
    {
        $logged_user = auth()->user();
        $query = Reimbursement::where('id', $id);
        if ($logged_user->company_id) {
            $ids = Company::accessibleIds($logged_user);
            if ($logged_user->userType === 'company') {
                $ids[] = (int) $logged_user->company_id;
            }
            $query->whereIn('company_id', array_values(array_unique($ids)));
        }
        $reimbursement = $query->firstOrFail();

        $request->validate([
            'status' => 'required|in:Approved,Rejected',
            'admin_remarks' => 'nullable|string'
        ]);

        $reimbursement->update([
            'status' => $request->status,
            'admin_remarks' => $request->admin_remarks,
            'approved_by' => $logged_user->id
        ]);

        if ($request->ajax()) {
            return response()->json(['success' => 'Reimbursement status updated successfully.']);
        }

        return redirect()->back()->with('success', 'Reimbursement status updated successfully.');
    }

    public function getCompanyData($company_id)
    {
        // if (auth()->user()->role_users_id != 1 && auth()->user()->company_id != $company_id) {
        //     return response()->json(['error' => 'Unauthorized'], 403);
        // }

        $employees = Employee::where('company_id', $company_id)->where('is_active', 1)->select('id', 'first_name', 'last_name')->get();
        $categoryCompanyIds = [$company_id];
        $branch = Company::find($company_id);
        if ($branch && $branch->user_id) {
            $parentCompanyId = \App\Models\User::where('id', $branch->user_id)->value('company_id');
            if ($parentCompanyId) {
                $categoryCompanyIds[] = $parentCompanyId;
            }
        }
        if (auth()->check() && auth()->user()->company_id) {
            $categoryCompanyIds[] = auth()->user()->company_id;
        }
        $categories = ReimbursementCategory::whereIn('company_id', array_values(array_unique($categoryCompanyIds)))
            ->where('is_active', 1)
            ->select('id', 'name', 'expense_limit')
            ->get();

        return response()->json([
            'employees' => $employees,
            'categories' => $categories
        ]);
    }
}
