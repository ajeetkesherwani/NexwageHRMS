<?php

namespace App\Http\Controllers;

use App\Models\PayrollBatch;
use App\Models\Employee;
use App\Models\SalaryComponent;
use App\Models\EmployeeSalaryStructure;
use App\Jobs\ProcessPayrollBatchJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class PayrollAdminController extends Controller
{
    /**
     * Display a listing of payroll batches
     */
    public function index()
    {
        $logged_user = auth()->user();
        if ($logged_user->can('view-payroll-batch')) {
            $batches = PayrollBatch::where('company_id', $logged_user->company_id)->latest()->get();
            return view('payroll.admin.index', compact('batches'));
        }
        return abort(403);
    }

    /**
     * Create a new payroll batch
     */
    public function store(Request $request)
    {
        $logged_user = auth()->user();
        
        $validator = Validator::make($request->all(), [
            'month_year' => 'required|string', // e.g., April-2024
            'processing_date' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()]);
        }

        // Check if batch already exists
        $exists = PayrollBatch::where('company_id', $logged_user->company_id)
            ->where('month_year', $request->month_year)
            ->exists();
        
        if ($exists) {
            return response()->json(['error' => 'Payroll batch for this month already exists.']);
        }

        $batch = PayrollBatch::create([
            'company_id' => $logged_user->company_id,
            'month_year' => $request->month_year,
            'processing_date' => $request->processing_date,
            'status' => 'draft',
            'created_by' => $logged_user->id
        ]);

        return response()->json(['success' => 'Batch created successfully.', 'batch_id' => $batch->id]);
    }

    /**
     * Start Background Processing
     */
    public function process($id)
    {
        $batch = PayrollBatch::findOrFail($id);
        
        // Dispatch Background Job
        ProcessPayrollBatchJob::dispatch($batch->id);

        return response()->json(['success' => 'Payroll processing started in background.']);
    }

    /**
     * Add/Update Salary Structure for Employee
     */
    public function updateSalaryStructure(Request $request)
    {
        $logged_user = auth()->user();
        
        // Validation logic...
        // This would link employee to components with amounts
        
        return response()->json(['success' => 'Salary structure updated.']);
    }
}
