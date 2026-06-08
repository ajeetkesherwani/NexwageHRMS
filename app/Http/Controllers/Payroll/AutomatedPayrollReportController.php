<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\EmployeeAutomatedPayrollData;
use Illuminate\Support\Facades\DB;

class AutomatedPayrollReportController extends Controller
{
    public function index(Request $request)
    {
        $logged_user = auth()->user();
        $query = EmployeeAutomatedPayrollData::with(['employee', 'company']);

        if ($logged_user->company_id) {
            $query->where('company_id', $logged_user->company_id);
        }

        $records = $query->orderBy('created_at', 'desc')->paginate(15);

        return view('payroll.automated_payroll_report.index', compact('records'));
    }

    public function show($id)
    {
        $record = EmployeeAutomatedPayrollData::with(['employee', 'company', 'financialYear'])->findOrFail($id);
        
        $logged_user = auth()->user();
        if ($logged_user->company_id && $record->company_id != $logged_user->company_id) {
            abort(403, 'Unauthorized action.');
        }

        return view('payroll.automated_payroll_report.show', compact('record'));
    }

    public function edit($id)
    {
        $record = EmployeeAutomatedPayrollData::with(['employee'])->findOrFail($id);
        
        $logged_user = auth()->user();
        if ($logged_user->company_id && $record->company_id != $logged_user->company_id) {
            abort(403, 'Unauthorized action.');
        }

        return view('payroll.automated_payroll_report.edit', compact('record'));
    }

    public function update(Request $request, $id)
    {
        $record = EmployeeAutomatedPayrollData::findOrFail($id);

        $logged_user = auth()->user();
        if ($logged_user->company_id && $record->company_id != $logged_user->company_id) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'basic_salary' => 'required|numeric|min:0',
            'hra' => 'required|numeric|min:0',
            'gross_earnings' => 'required|numeric|min:0',
            'net_salary' => 'required|numeric|min:0',
            'pf_employee' => 'required|numeric|min:0',
            'esi_employee' => 'required|numeric|min:0',
            'professional_tax' => 'required|numeric|min:0',
            'tds' => 'required|numeric|min:0',
            'total_deductions' => 'required|numeric|min:0',
            'lop_days' => 'required|numeric|min:0',
        ]);

        $record->update([
            'basic_salary' => $request->basic_salary,
            'hra' => $request->hra,
            'gross_earnings' => $request->gross_earnings,
            'net_salary' => $request->net_salary,
            'pf_employee' => $request->pf_employee,
            'esi_employee' => $request->esi_employee,
            'professional_tax' => $request->professional_tax,
            'tds' => $request->tds,
            'total_deductions' => $request->total_deductions,
            'lop_days' => $request->lop_days,
            'status' => $request->status ?? $record->status,
        ]);

        return redirect()->route('payroll.automated-report.index')->with('success', 'Payroll record updated successfully.');
    }

    public function exportEsi(Request $request)
    {
        $logged_user = auth()->user();
        $query = EmployeeAutomatedPayrollData::with(['employee', 'company']);
        
        if ($logged_user->company_id) {
            $query->where('company_id', $logged_user->company_id);
        }

        $records = $query->orderBy('created_at', 'desc')->get();

        $filename = "esi_report_" . date('Ymd_His') . ".csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() use($records) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Employee Name', 'Staff ID', 'Month/Year', 'Employee ESI', 'Employer ESI']);

            foreach ($records as $record) {
                fputcsv($file, [
                    $record->employee ? $record->employee->first_name . ' ' . $record->employee->last_name : '',
                    $record->employee ? $record->employee->staff_id : '',
                    $record->month_year,
                    $record->esi_employee,
                    $record->esi_employer,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportPf(Request $request)
    {
        $logged_user = auth()->user();
        $query = EmployeeAutomatedPayrollData::with(['employee', 'company']);
        
        if ($logged_user->company_id) {
            $query->where('company_id', $logged_user->company_id);
        }

        $records = $query->orderBy('created_at', 'desc')->get();

        $filename = "pf_report_" . date('Ymd_His') . ".csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() use($records) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Employee Name', 'Staff ID', 'Month/Year', 'Employee PF', 'Employer PF']);

            foreach ($records as $record) {
                fputcsv($file, [
                    $record->employee ? $record->employee->first_name . ' ' . $record->employee->last_name : '',
                    $record->employee ? $record->employee->staff_id : '',
                    $record->month_year,
                    $record->pf_employee,
                    $record->pf_employer,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportTds(Request $request)
    {
        $logged_user = auth()->user();
        $query = EmployeeAutomatedPayrollData::with(['employee', 'company']);
        
        if ($logged_user->company_id) {
            $query->where('company_id', $logged_user->company_id);
        }

        $records = $query->orderBy('created_at', 'desc')->get();

        $filename = "tds_report_" . date('Ymd_His') . ".csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() use($records) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Employee Name', 'Staff ID', 'Month/Year', 'TDS']);

            foreach ($records as $record) {
                fputcsv($file, [
                    $record->employee ? $record->employee->first_name . ' ' . $record->employee->last_name : '',
                    $record->employee ? $record->employee->staff_id : '',
                    $record->month_year,
                    $record->tds,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportAll(Request $request)
    {
        $logged_user = auth()->user();
        $query = EmployeeAutomatedPayrollData::with(['employee', 'company']);
        
        if ($logged_user->company_id) {
            $query->where('company_id', $logged_user->company_id);
        }

        $records = $query->orderBy('created_at', 'desc')->get();

        $filename = "automated_payroll_report_" . date('Ymd_His') . ".csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() use($records) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'Employee Name', 'Staff ID', 'Company', 'Month/Year', 'Basic Salary', 
                'HRA', 'Gross Earnings', 'Total Deductions', 'Net Salary', 'Employee PF', 
                'Employer PF', 'Employee ESI', 'Employer ESI', 'Professional Tax', 'TDS', 
                'LOP Days', 'Status'
            ]);

            foreach ($records as $record) {
                fputcsv($file, [
                    $record->employee ? $record->employee->first_name . ' ' . $record->employee->last_name : '',
                    $record->employee ? $record->employee->staff_id : '',
                    $record->company ? $record->company->company_name : '',
                    $record->month_year,
                    $record->basic_salary,
                    $record->hra,
                    $record->gross_earnings,
                    $record->total_deductions,
                    $record->net_salary,
                    $record->pf_employee,
                    $record->pf_employer,
                    $record->esi_employee,
                    $record->esi_employer,
                    $record->professional_tax,
                    $record->tds,
                    $record->lop_days,
                    $record->status,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
