<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\FinalSettlement;
use App\Models\Form16Record;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExtendedPayrollController extends Controller
{
    /**
     * View Final Settlement Summary
     */
    public function settlement(Request $request)
    {
        $employeeId = $request->user()->emp_id;

        $settlement = FinalSettlement::where('employee_id', $employeeId)->first();

        if (!$settlement) {
            return response()->json(['success' => false, 'message' => 'No settlement record found.'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $settlement
        ]);
    }

    /**
     * List and Download Form 16
     */
    public function form16(Request $request)
    {
        $employeeId = $request->user()->emp_id;

        $records = Form16Record::with('financialYear')
            ->where('employee_id', $employeeId)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $records->map(function($record) {
                return [
                    'id' => $record->id,
                    'financial_year' => $record->financialYear->name ?? 'N/A',
                    'total_income' => $record->total_taxable_income,
                    'total_tax' => $record->total_tax_deducted,
                    'download_url' => Storage::url($record->file_path)
                ];
            })
        ]);
    /**
     * Employee Payroll Dashboard
     */
    public function dashboard(Request $request, \App\Services\Payroll\PayrollDashboardService $dashboardService)
    {
        $user = $request->user();
        $analytics = $dashboardService->getAnalytics($user->company_id, now()->format('F-Y'));

        return response()->json([
            'success' => true,
            'data' => $analytics
        ]);
    }

    /**
     * View Loan Details & EMI History
     */
    public function loans(Request $request)
    {
        $employeeId = $request->user()->emp_id;

        $loans = \App\Models\EmployeeLoan::where('employee_id', $employeeId)->get();

        return response()->json([
            'success' => true,
            'data' => $loans
        ]);
    }
}
