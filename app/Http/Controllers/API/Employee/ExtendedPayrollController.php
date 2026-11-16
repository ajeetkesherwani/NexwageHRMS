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
        $user = $request->user();

        $settlement = FinalSettlement::where('company_id', $user->company_id)
            ->where('employee_id', $user->emp_id ?: $user->id)
            ->first();

        if (!$settlement) {
            return response()->json(['success' => false, 'message' => 'No settlement record found.'], 404);
        }

        return response()->json(['success' => true, 'data' => $settlement]);
    }

    public function form16(Request $request)
    {
        $user = $request->user();

        $records = Form16Record::with('financialYear')
            ->where('company_id', $user->company_id)
            ->where('employee_id', $user->emp_id ?: $user->id)
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => collect($records->items())->map(fn($r) => [
                'id'             => $r->id,
                'financial_year' => $r->financialYear->name ?? 'N/A',
                'total_income'   => $r->total_taxable_income,
                'total_tax'      => $r->total_tax_deducted,
                'download_url'   => Storage::url($r->file_path),
            ]),
            'meta' => ['current_page' => $records->currentPage(), 'last_page' => $records->lastPage()],
        ]);
    }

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
        $user = $request->user();

        $loans = \App\Models\EmployeeLoan::where('company_id', $user->company_id)
            ->where('employee_id', $user->emp_id ?: $user->id)
            ->whereIn('status', ['active', 'paused'])
            ->get();

        return response()->json(['success' => true, 'data' => $loans]);
    }
}
