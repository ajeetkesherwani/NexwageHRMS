<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\FinancialYear;
use App\Models\PayrollBatch;
use App\Models\PayrollBatchItem;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class EmployeePayslipTestSeeder extends Seeder
{
    /**
     * Seed a locked payroll batch & payslip item for testing employee app payslip APIs.
     *
     * Usage:
     *   php artisan db:seed --class=EmployeePayslipTestSeeder
     *   SEED_EMPLOYEE_ID=342 SEED_MONTH_YEAR=Nov-2026 php artisan db:seed --class=EmployeePayslipTestSeeder
     */
    public function run(): void
    {
        $employeeId = env('SEED_EMPLOYEE_ID');
        $employee = $employeeId
            ? Employee::find((int) $employeeId)
            : (Employee::where('is_active', 1)->first() ?? Employee::first());

        if (!$employee) {
            $this->command?->error('No employee found to seed payslip.');
            return;
        }

        $monthYear = env('SEED_MONTH_YEAR') ?: now()->subMonth()->format('M-Y');
        $monthDate = Carbon::parse($monthYear)->startOfMonth();

        $fy = FinancialYear::where('company_id', $employee->company_id)
            ->whereDate('start_date', '<=', $monthDate)
            ->whereDate('end_date', '>=', $monthDate)
            ->first()
            ?? FinancialYear::where('company_id', $employee->company_id)->where('is_current', 1)->first();

        $batch = PayrollBatch::updateOrCreate(
            [
                'company_id' => $employee->company_id,
                'month_year' => $monthYear,
            ],
            [
                'financial_year_id' => $fy?->id,
                'processing_date' => $monthDate->copy()->endOfMonth()->toDateString(),
                'status' => 'locked',
                'created_by' => $employee->company_id,
            ]
        );

        $basic = (float) ($employee->basic_salary > 0 ? $employee->basic_salary : 25000);
        $hra = round($basic * 0.40, 2);
        $specialAllowance = round($basic * 0.20, 2);
        $gross = round($basic + $hra + $specialAllowance, 2);

        $pf = round(min($basic, 15000) * 0.12, 2);
        $pt = 200.00;
        $tds = 500.00;
        $totalDeductions = round($pf + $pt + $tds, 2);
        $netSalary = round($gross - $totalDeductions, 2);

        $item = PayrollBatchItem::updateOrCreate(
            [
                'payroll_batch_id' => $batch->id,
                'employee_id' => $employee->id,
            ],
            [
                'basic_salary' => $basic,
                'gross_earnings' => $gross,
                'total_deductions' => $totalDeductions,
                'net_salary' => $netSalary,
                'lop_days' => 0,
                'lop_amount' => 0,
                'earnings_breakdown' => [
                    'BASIC' => ['name' => 'Basic Salary', 'amount' => $basic],
                    'HRA' => ['name' => 'House Rent Allowance', 'amount' => $hra],
                    'SPECIAL_ALLOWANCE' => ['name' => 'Special Allowance', 'amount' => $specialAllowance],
                ],
                'deductions_breakdown' => [
                    'PF' => ['name' => 'Provident Fund', 'amount' => $pf],
                    'PT' => ['name' => 'Professional Tax', 'amount' => $pt],
                    'TDS' => ['name' => 'Income Tax (TDS)', 'amount' => $tds],
                ],
                'statutory_breakdown' => [
                    'PF' => ['name' => 'Provident Fund', 'amount' => $pf, 'enabled' => true],
                    'PT' => ['name' => 'Professional Tax', 'amount' => $pt],
                    'TDS' => ['name' => 'Income Tax (TDS)', 'amount' => $tds],
                ],
            ]
        );

        $batch->update([
            'total_earnings' => PayrollBatchItem::where('payroll_batch_id', $batch->id)->sum('gross_earnings'),
            'total_deductions' => PayrollBatchItem::where('payroll_batch_id', $batch->id)->sum('total_deductions'),
            'net_payable' => PayrollBatchItem::where('payroll_batch_id', $batch->id)->sum('net_salary'),
        ]);

        $this->command?->info("Seeded locked payslip for Employee #{$employee->id} ({$employee->first_name} {$employee->last_name})");
        $this->command?->info("Month: {$monthYear} | Batch ID: {$batch->id} | Payslip Item ID: {$item->id} | Net: {$netSalary}");
        $this->command?->info("Test List API: GET /api/v1/employee/payroll/payslips");
        $this->command?->info("Test Detail API: GET /api/v1/employee/payroll/payslips/{$item->id}");
        $this->command?->info("Test PDF API: GET /api/v1/employee/payroll/payslips/{$item->id}/download");
    }
}
