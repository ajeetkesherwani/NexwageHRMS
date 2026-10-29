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

        $query = Reimbursement::with(['employee', 'category']);
        if ($company_id) {
            $query->where('company_id', $company_id);
        }

        $reimbursements = $query->orderBy('id', 'desc')->get();

        // Fetch valid data for the modal based on the filtered company
        $modal_company_id = $company_id ?? (auth()->user()->company_id ?? Company::first()->id);
        $employees = Employee::where('company_id', $modal_company_id)->where('is_active', 1)->select('id', 'first_name', 'last_name')->get();
        $categories = ReimbursementCategory::where('company_id', $modal_company_id)->where('is_active', 1)->get();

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

        if ($employee->company_id != $category->company_id) {
            return response()->json(['message' => 'Employee and Category company mismatch.'], 422);
        }

        if ($category->expense_limit && $request->amount > $category->expense_limit) {
            return response()->json(['message' => 'Amount exceeds the category limit of $' . $category->expense_limit], 422);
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
        $company_id = session('company_id');
        if (!$company_id && auth()->user()->role_users_id != 1) {
            $company_id = auth()->user()->company_id;
        }

        $query = Reimbursement::with(['employee', 'category', 'approver'])->where('id', $id);
        if ($company_id) {
            $query->where('company_id', $company_id);
        }
        $reimbursement = $query->firstOrFail();

        return view('reimbursements.show', compact('reimbursement'));
    }

    public function updateStatus(Request $request, $id)
    {
        $company_id = session('company_id');
        if (!$company_id && auth()->user()->role_users_id != 1) {
            $company_id = auth()->user()->company_id;
        }

        $query = Reimbursement::where('id', $id);
        if ($company_id) {
            $query->where('company_id', $company_id);
        }
        $reimbursement = $query->firstOrFail();

        $request->validate([
            'status' => 'required|in:Approved,Rejected',
            'admin_remarks' => 'nullable|string'
        ]);

        $reimbursement->update([
            'status' => $request->status,
            'admin_remarks' => $request->admin_remarks,
            'approved_by' => auth()->user()->id
        ]);

        return redirect()->back()->with('success', 'Reimbursement status updated successfully.');
    }

    public function getCompanyData($company_id)
    {
        // if (auth()->user()->role_users_id != 1 && auth()->user()->company_id != $company_id) {
        //     return response()->json(['error' => 'Unauthorized'], 403);
        // }

        $employees = Employee::where('company_id', $company_id)->where('is_active', 1)->select('id', 'first_name', 'last_name')->get();
        $categories = ReimbursementCategory::where('company_id', $company_id)->where('is_active', 1)->select('id', 'name', 'expense_limit')->get();

        return response()->json([
            'employees' => $employees,
            'categories' => $categories
        ]);
    }
}
