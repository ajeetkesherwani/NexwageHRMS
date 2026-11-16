<?php

namespace App\Http\Controllers\Hrms;

use App\Models\Employee;
use App\Models\EmployeePerquisiteAssignment;
use App\Models\FinancialYear;
use App\Models\Form16Record;
use App\Models\PayrollBatchItem;
use App\Models\Payslip;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Form 16 Part B (salary & TDS summary) and Form 12BA (perquisites statement),
 * built from processed payroll (payroll batches, falling back to legacy payslips).
 */
class Form16Controller extends HrmsBaseController
{
    public function index(Request $request)
    {
        $this->authorizeAny('view-form16');
        $companyId = $request->integer('company_id') ?: null;

        return view('hrms.form16.index', [
            'companies' => $this->companies(),
            'employees' => $this->employees($companyId),
            'years' => $this->years(),
            'companyId' => $companyId,
        ]);
    }

    public function download(Request $request, string $form, $employeeId)
    {
        abort_unless(in_array($form, ['part-b', '12ba'], true), 404);
        $employee = Employee::with(['company', 'designation', 'department'])->findOrFail($employeeId);
        if ((int) auth()->id() !== (int) $employee->id) {
            $this->authorizeAny('view-form16');
            $this->assertRecordAccessible($employee);
        }
        $fy = $this->resolveYear($request->input('financial_year_id'), $employee->company_id);
        abort_unless($fy, 404, __('No financial year configured.'));

        $data = $this->buildData($employee, $fy);
        $view = $form === 'part-b' ? 'hrms.form16.part_b' : 'hrms.form16.form_12ba';
        $pdf = Pdf::loadView($view, $data);
        $name = ($form === 'part-b' ? 'Form16_PartB_' : 'Form12BA_') . ($employee->staff_id ?: $employee->id) . '_' . str_replace(['/', ' '], '-', $fy->name) . '.pdf';

        // Generated on demand only - salary/tax PDFs are not stored on the public disk.
        return $pdf->download($name);
    }

    public function mine(Request $request)
    {
        $employee = Employee::find(auth()->id());
        abort_unless($employee, 404);

        return view('hrms.form16.mine', [
            'employee' => $employee,
            'years' => $this->years($employee->company_id),
        ]);
    }

    private function years(?int $companyId = null)
    {
        $ids = $companyId ? [$companyId] : $this->companyIds();

        return FinancialYear::where(fn ($q) => $q->whereIn('company_id', $ids ?: [0])->orWhereNull('company_id'))
            ->orderByDesc('start_date')->get();
    }

    private function resolveYear($fyId, $companyId): ?FinancialYear
    {
        if ($fyId) {
            $fy = FinancialYear::find($fyId);
            if ($fy && ($fy->company_id === null || (int) $fy->company_id === (int) $companyId)) {
                return $fy;
            }
        }

        return FinancialYear::where(fn ($q) => $q->where('company_id', $companyId)->orWhereNull('company_id'))
            ->orderByDesc('is_current')->orderByDesc('start_date')->first();
    }

    private function buildData(Employee $employee, FinancialYear $fy): array
    {
        $start = Carbon::parse($fy->start_date)->startOfDay();
        $end = Carbon::parse($fy->end_date)->endOfDay();
        $months = [];

        $items = PayrollBatchItem::with('batch')
            ->where('employee_id', $employee->id)
            ->whereHas('batch', fn ($q) => $q->whereNotIn('status', ['reversed', 'cancelled', 'draft']))
            ->get();

        foreach ($items as $item) {
            $date = $this->monthDate($item->batch->month_year ?? null);
            if (!$date || $date->lt($start) || $date->gt($end)) {
                continue;
            }
            $st = (array) $item->statutory_breakdown;
            $key = $date->format('Y-m');
            $months[$key] = [
                'label' => $date->format('M Y'),
                'gross' => (float) $item->gross_earnings,
                'tds' => (float) ($st['TDS']['amount'] ?? 0),
                'pf' => (float) ($st['PF']['amount'] ?? $st['EPF']['amount'] ?? 0),
                'pt' => (float) ($st['PT']['amount'] ?? 0),
                'net' => (float) $item->net_salary,
            ];
        }

        // Legacy payslips for months not covered by payroll batches
        foreach (Payslip::where('employee_id', $employee->id)->get() as $slip) {
            $date = $this->monthDate($slip->month_year);
            if (!$date || $date->lt($start) || $date->gt($end) || isset($months[$date->format('Y-m')])) {
                continue;
            }
            $allow = collect($slip->allowances ?? [])->sum(fn ($a) => (float) ($a['allowance_amount'] ?? $a['amount'] ?? 0));
            $other = collect($slip->other_payments ?? [])->sum(fn ($a) => (float) ($a['other_payment_amount'] ?? $a['amount'] ?? 0));
            $tax = json_decode((string) $slip->getRawOriginal('tax_breakdown_json'), true) ?: [];
            $tds = (float) ($tax['monthly_tds'] ?? 0);
            if (!$tds) {
                $tds = collect($slip->deductions ?? [])->filter(fn ($d) => stripos(($d['deduction_title'] ?? $d['name'] ?? ''), 'tds') !== false
                    || stripos(($d['deduction_title'] ?? $d['name'] ?? ''), 'income tax') !== false)
                    ->sum(fn ($d) => (float) ($d['deduction_amount'] ?? $d['amount'] ?? 0));
            }
            $months[$date->format('Y-m')] = [
                'label' => $date->format('M Y'),
                'gross' => (float) $slip->basic_salary + $allow + $other,
                'tds' => $tds, 'pf' => 0, 'pt' => 0,
                'net' => (float) $slip->net_salary,
            ];
        }
        ksort($months);

        $gross = array_sum(array_column($months, 'gross'));
        $tds = array_sum(array_column($months, 'tds'));
        $pt = array_sum(array_column($months, 'pt'));
        $regime = strtolower((string) ($employee->tax_regime ?: 'new'));
        $standardDeduction = str_contains($regime, 'old') ? 50000 : 75000;
        $standardDeduction = min($standardDeduction, $gross);

        // Perquisites (Form 12BA)
        $perqs = EmployeePerquisiteAssignment::with('definition')
            ->where('employee_id', $employee->id)
            ->get()
            ->map(function ($a) use ($start, $end) {
                $from = $a->effective_from ? Carbon::parse($a->effective_from)->max($start) : $start->copy();
                $to = $a->effective_to ? Carbon::parse($a->effective_to)->min($end) : $end->copy();
                $monthsActive = $to->lt($from) ? 0 : ($from->diffInMonths($to) + 1);
                if (!$a->is_active && !$a->effective_to) {
                    $monthsActive = 0;
                }
                $value = round((float) $a->assigned_amount * $monthsActive, 2);

                return [
                    'name' => $a->definition->name ?? ('Perquisite #' . $a->perquisite_definition_id),
                    'category' => $a->definition->category ?? '',
                    'months' => $monthsActive,
                    'value' => $value,
                    'recovered' => 0,
                    'taxable' => $value,
                ];
            })->filter(fn ($p) => $p['value'] > 0)->values();

        $perqTotal = $perqs->sum('taxable');

        return [
            'employee' => $employee,
            'company' => $employee->company,
            'fy' => $fy,
            'assessmentYear' => (Carbon::parse($fy->end_date)->year) . '-' . substr((string) (Carbon::parse($fy->end_date)->year + 1), 2),
            'months' => $months,
            'gross' => $gross,
            'tds' => $tds,
            'pt' => $pt,
            'standardDeduction' => $standardDeduction,
            'perqs' => $perqs,
            'perqTotal' => $perqTotal,
            'salary17_1' => max(0, $gross - $perqTotal),
            'incomeChargeable' => max(0, $gross - $standardDeduction - $pt),
            'regime' => str_contains($regime, 'old') ? 'Old Regime' : 'New Regime (115BAC)',
        ];
    }

    private function monthDate($value): ?Carbon
    {
        if (!$value) {
            return null;
        }
        foreach (['F-Y', 'Y-m', 'm-Y', 'M-Y', 'F Y', 'Y-m-d'] as $fmt) {
            try {
                $d = Carbon::createFromFormat($fmt, (string) $value);
                if ($d) {
                    return $d->startOfMonth()->addDays(14);
                }
            } catch (\Throwable $e) {
            }
        }
        try {
            return Carbon::parse($value)->startOfMonth()->addDays(14);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
