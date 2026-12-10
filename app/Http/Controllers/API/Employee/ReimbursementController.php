<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\Reimbursement;
use App\Models\ReimbursementCategory;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class ReimbursementController extends Controller
{
    public function categories(Request $request)
    {
        $employee = $request->user();
        $employee = Employee::where('id', $employee->id)->first();
        $company_id = $employee->company_id;


        $categories = ReimbursementCategory::where('company_id', $company_id)
            ->where('is_active', '1')
            ->get(['name', 'id']);

        return response()->json(['status' => true, 'data' => $categories]);
    }

    public function index(Request $request)
    {
        $employee_id = $request->user()->employee->id ?? null;
        if (!$employee_id) {
            $employee_id = $request->user()->id; // Fallback if user structure is different
        }

        $query = Reimbursement::with('category:id,name')
            ->where('employee_id', $employee_id);

        if ($request->filled('status')) {
            $status = strtolower(trim((string) $request->input('status')));
            if (in_array($status, ['applied', 'pending'], true)) {
                $query->whereIn('status', ['Applied', 'applied', 'Pending', 'pending']);
            } else {
                $query->whereRaw('LOWER(status) = ?', [$status]);
            }
        }

        $reimbursements = $query->orderBy('id', 'desc')->get(['id', 'start_date', 'end_date', 'amount', 'description', 'receipt_file', 'status', 'category_id']);
        foreach ($reimbursements as $reimbursement) {
            if ($reimbursement->receipt_file) {
                $reimbursement->receipt_file = asset('uploads/reimbursements/' . $reimbursement->receipt_file);
            }
        }
        return response()->json(['status' => true, 'data' => $reimbursements]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:reimbursement_categories,id',
            'amount' => 'required|numeric|min:0.01',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'receipt_file' => 'nullable|file|max:10240|mimes:jpeg,png,jpg,pdf',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
        }

        $category = ReimbursementCategory::find($request->category_id);

        // Expense Limits check
        if ($category->expense_limit && $request->amount > $category->expense_limit) {
            return response()->json([
                'status' => false,
                'message' => 'The amount exceeds the allowed limit for this category. (Limit: ' . $category->expense_limit . ')'
            ], 422);
        }

        $employee = $request->user();
        $employee = Employee::where('id', $employee->id)->first();
        $company_id = $employee->company_id;
        $employee_id = $employee->id;

        $data = $request->only(['category_id', 'amount', 'description', 'start_date', 'end_date']);
        $data['company_id'] = $company_id;
        $data['employee_id'] = $employee_id;
        $data['status'] = 'Pending';

        if ($request->hasFile('receipt_file')) {
            $file = $request->receipt_file;
            $file_name = time() . '_' . rand(100, 999) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/reimbursements'), $file_name);
            $data['receipt_file'] = $file_name;
        }

        $reimbursement = Reimbursement::create($data);
        if ($reimbursement->receipt_file) {
            $reimbursement->receipt_file = asset('uploads/reimbursements/' . $reimbursement->receipt_file);
        }

        return response()->json(['status' => true, 'message' => 'Reimbursement submitted successfully', 'data' => $reimbursement], 201);
    }

    public function show(Request $request, $id)
    {
        $employee_id = $request->user()->employee->id ?? $request->user()->id;
        $reimbursement = Reimbursement::with('category')->where('id', $id)->where('employee_id', $employee_id)->first();

        if (!$reimbursement) {
            return response()->json(['status' => false, 'message' => 'Reimbursement not found'], 404);
        }

        if ($reimbursement->receipt_file) {
            $reimbursement->receipt_file = asset('uploads/reimbursements/' . $reimbursement->receipt_file);
        }

        return response()->json(['status' => true, 'data' => $reimbursement]);
    }

    public function update(Request $request, $id)
    {
        $employee_id = $request->user()->employee->id ?? $request->user()->id;
        $reimbursement = Reimbursement::where('id', $id)->where('employee_id', $employee_id)->first();

        if (!$reimbursement) {
            return response()->json(['status' => false, 'message' => 'Reimbursement not found'], 404);
        }

        if (!in_array(strtolower((string) $reimbursement->status), ['pending', 'applied'], true)) {
            return response()->json(['status' => false, 'message' => 'Only pending or applied reimbursements can be edited'], 403);
        }

        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:reimbursement_categories,id',
            'amount' => 'required|numeric|min:0.01',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'receipt_file' => 'nullable|file|max:10240|mimes:jpeg,png,jpg,pdf',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
        }

        $category = ReimbursementCategory::find($request->category_id);

        // Expense Limits check
        if ($category->expense_limit && $request->amount > $category->expense_limit) {
            return response()->json([
                'status' => false,
                'message' => 'The amount exceeds the allowed limit for this category. (Limit: ' . $category->expense_limit . ')'
            ], 422);
        }

        $data = $request->only(['category_id', 'amount', 'description', 'start_date', 'end_date']);

        if ($request->hasFile('receipt_file')) {
            if ($reimbursement->receipt_file) {
                $file_path = public_path('uploads/reimbursements/' . $reimbursement->receipt_file);
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
            $file = $request->receipt_file;
            $file_name = time() . '_' . rand(100, 999) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/reimbursements'), $file_name);
            $data['receipt_file'] = $file_name;
        }

        $reimbursement->update($data);
        if ($reimbursement->receipt_file) {
            $reimbursement->receipt_file = asset('uploads/reimbursements/' . $reimbursement->receipt_file);
        }

        return response()->json(['status' => true, 'message' => 'Reimbursement updated successfully', 'data' => $reimbursement]);
    }

    public function destroy(Request $request, $id)
    {
        $employee_id = $request->user()->employee->id ?? $request->user()->id;
        $reimbursement = Reimbursement::where('id', $id)->where('employee_id', $employee_id)->first();

        if (!$reimbursement) {
            return response()->json(['status' => false, 'message' => 'Reimbursement not found'], 404);
        }

        if (!in_array(strtolower((string) $reimbursement->status), ['pending', 'applied'], true)) {
            return response()->json(['status' => false, 'message' => 'Only pending or applied reimbursements can be deleted'], 403);
        }

        if ($reimbursement->receipt_file) {
            $file_path = public_path('uploads/reimbursements/' . $reimbursement->receipt_file);
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }

        $reimbursement->delete();
        return response()->json(['status' => true, 'message' => 'Reimbursement deleted successfully']);
    }
}
