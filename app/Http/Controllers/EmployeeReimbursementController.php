<?php

namespace App\Http\Controllers;

use App\Models\ReimbursementCategory;
use Illuminate\Http\Request;

class EmployeeReimbursementController extends Controller
{
    public function index(Request $request)
    {
        $employee = $request->user()->employee;
        $company_id = $employee ? $employee->company_id : $request->user()->company_id;

        $categories = ReimbursementCategory::where('company_id', $company_id)->where('is_active', true)->get();
        return view('reimbursements.employee', compact('categories'));
    }
}
