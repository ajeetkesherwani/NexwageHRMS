<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Reimbursement;
use App\Models\ReimbursementCategory;
use App\Models\User;
use Illuminate\Http\Request;

class EmployeeReimbursementController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $employee = $user->employee;
        $employeeId = $employee ? $employee->id : $user->id;
        $companyId = $employee ? $employee->company_id : $user->company_id;

        if ($request->ajax()) {
            $reimbursements = Reimbursement::with('category:id,name')
                ->where('employee_id', $employeeId)
                ->orderBy('id', 'desc')
                ->get(['id', 'start_date', 'end_date', 'amount', 'description', 'receipt_file', 'status', 'category_id', 'admin_remarks']);

            foreach ($reimbursements as $reimbursement) {
                if ($reimbursement->receipt_file) {
                    $reimbursement->receipt_file = asset('uploads/reimbursements/' . $reimbursement->receipt_file);
                }
            }

            return response()->json(['status' => true, 'data' => $reimbursements]);
        }

        $categoryCompanyIds = array_filter([$companyId]);
        if ($companyId) {
            $branch = Company::find($companyId);
            if ($branch && $branch->user_id) {
                $parentCompanyId = User::where('id', $branch->user_id)->value('company_id');
                if ($parentCompanyId) {
                    $categoryCompanyIds[] = $parentCompanyId;
                }
            }
        }

        $categories = ReimbursementCategory::whereIn('company_id', array_values(array_unique($categoryCompanyIds)))
            ->where('is_active', true)
            ->get();

        return view('reimbursements.employee', compact('categories'));
    }
}
