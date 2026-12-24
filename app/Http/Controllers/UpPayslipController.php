<?php

namespace App\Http\Controllers;

use App\Models\UpPayslipCompany;
use App\Models\UpPayslipEmployee;
use App\Models\UpPayslipEntry;
use App\Services\Payslip\IndianNumberToWords;
use App\Services\Payslip\UpPayslipCalculator;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use ZipArchive;

class UpPayslipController extends Controller
{
    public function __construct(
        protected UpPayslipCalculator $calculator
    ) {
    }

    protected function resolveCompany(): UpPayslipCompany
    {
        return UpPayslipCompany::firstOrCreate(
            ['user_id' => auth()->id()],
            [
                'name' => auth()->user()->company_name ?? config('app.name', 'Private Limited Company'),
                'address' => 'Uttar Pradesh, India',
                'state' => config('up_payslip.default_state', 'UP'),
                'form_type' => config('up_payslip.default_form_type', 'Form IX (Uttar Pradesh)'),
            ]
        );
    }

    protected function financialYearBounds(string $wagePeriod): array
    {
        [$year, $month] = array_map('intval', explode('-', $wagePeriod));
        $fyStartYear = $month >= 4 ? $year : ($year - 1);
        return [sprintf('%04d-04', $fyStartYear), $wagePeriod];
    }

    protected function computeYtd(UpPayslipEntry $entry): array
    {
        [$fyStart, $fyEnd] = $this->financialYearBounds($entry->wage_period);
        $fields = [
            'basic', 'da', 'hra', 'conveyance', 'special_allowance',
            'overtime_amount', 'bonus', 'arrears', 'reimbursements',
            'pf_employee', 'vpf', 'esi_employee', 'tds', 'professional_tax',
            'labour_welfare_fund', 'loan_advance', 'other_deductions',
            'gross_earnings', 'total_deductions', 'net_pay',
        ];

        $selects = array_map(fn ($f) => "COALESCE(SUM({$f}), 0) as {$f}", $fields);
        $row = UpPayslipEntry::where('employee_id', $entry->employee_id)
            ->whereBetween('wage_period', [$fyStart, $fyEnd])
            ->selectRaw(implode(', ', $selects))
            ->first();

        $ytd = [];
        foreach ($fields as $f) {
            $ytd[$f] = (float) ($row?->$f ?? 0);
        }
        return $ytd;
    }

    public function index(Request $request)
    {
        $company = $this->resolveCompany();
        $wagePeriod = $request->query('wage_period', now()->format('Y-m'));

        $employees = UpPayslipEmployee::where('company_id', $company->id)
            ->orderBy('name')
            ->get();

        $entries = UpPayslipEntry::with('employee')
            ->where('company_id', $company->id)
            ->where('wage_period', $wagePeriod)
            ->orderByDesc('id')
            ->get();

        return view('up_payslip.index', compact('company', 'employees', 'entries', 'wagePeriod'));
    }

    public function settings()
    {
        $company = $this->resolveCompany();
        $states = array_keys(config('up_payslip.professional_tax', ['UP' => 0]));
        return view('up_payslip.settings', compact('company', 'states'));
    }

    public function saveSettings(Request $request)
    {
        $company = $this->resolveCompany();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:1000',
            'pf_code' => 'nullable|string|max:50',
            'esi_code' => 'nullable|string|max:50',
            'state' => 'required|string|max:10',
            'form_type' => 'required|string|max:60',
            'pf_on_actual_wages' => 'nullable|boolean',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ]);

        if ($request->hasFile('logo')) {
            if ($company->logo_path) {
                Storage::disk('public')->delete($company->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('up_payslip_logos', 'public');
        }

        $data['pf_on_actual_wages'] = $request->boolean('pf_on_actual_wages');
        $company->update($data);

        return back()->with('success', 'Company settings saved.');
    }

    public function employees()
    {
        $company = $this->resolveCompany();
        $employees = UpPayslipEmployee::where('company_id', $company->id)->orderBy('name')->get();
        return view('up_payslip.employees', compact('company', 'employees'));
    }

    public function saveEmployee(Request $request)
    {
        $company = $this->resolveCompany();
        $data = $request->validate([
            'id' => 'nullable|integer',
            'employee_code' => 'required|string|max:50',
            'name' => 'required|string|max:255',
            'father_spouse_name' => 'nullable|string|max:255',
            'designation' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'date_of_joining' => 'nullable|date',
            'pan' => 'nullable|string|max:20',
            'uan' => 'nullable|string|max:20',
            'pf_number' => 'nullable|string|max:50',
            'esi_number' => 'nullable|string|max:30',
            'bank_name' => 'nullable|string|max:255',
            'account_number' => 'nullable|string|max:50',
            'basic_rate' => 'nullable|numeric|min:0',
            'da_rate' => 'nullable|numeric|min:0',
            'hra_rate' => 'nullable|numeric|min:0',
            'conveyance_rate' => 'nullable|numeric|min:0',
            'special_allowance_rate' => 'nullable|numeric|min:0',
        ]);

        $data['is_disabled'] = $request->boolean('is_disabled');
        $data['is_eps_eligible'] = $request->boolean('is_eps_eligible', true);
        $data['pf_on_actual_wages'] = $request->boolean('pf_on_actual_wages');
        $data['company_id'] = $company->id;

        if (!empty($data['id'])) {
            $emp = UpPayslipEmployee::where('company_id', $company->id)->findOrFail($data['id']);
            $emp->update($data);
        } else {
            UpPayslipEmployee::updateOrCreate(
                ['company_id' => $company->id, 'employee_code' => $data['employee_code']],
                $data
            );
        }

        return back()->with('success', 'Employee saved.');
    }

    public function deleteEmployee($id)
    {
        $company = $this->resolveCompany();
        UpPayslipEmployee::where('company_id', $company->id)->where('id', $id)->delete();
        return back()->with('success', 'Employee deleted.');
    }

    protected function persistCalculatedEntry(UpPayslipCompany $company, UpPayslipEmployee $employee, array $input): UpPayslipEntry
    {
        $calc = $this->calculator->calculate([
            ...$input,
            'state' => $company->state,
            'is_disabled' => $employee->is_disabled,
            'is_eps_eligible' => $employee->is_eps_eligible,
            'pf_on_actual_wages' => $employee->pf_on_actual_wages || $company->pf_on_actual_wages,
            'esi_covered_period' => $employee->esi_covered_period,
        ]);

        if ($calc['esi_applicable'] && $calc['esi_period_key'] && $employee->esi_covered_period !== $calc['esi_period_key']) {
            $employee->update(['esi_covered_period' => $calc['esi_period_key']]);
        }

        return UpPayslipEntry::updateOrCreate(
            ['employee_id' => $employee->id, 'wage_period' => $input['wage_period']],
            [
                'company_id' => $company->id,
                'pay_date' => $input['pay_date'],
                'days_in_month' => (int) $input['days_in_month'],
                'paid_days' => (float) $input['paid_days'],
                'lop_days' => (float) ($input['lop_days'] ?? 0),
                'overtime_hours' => (float) ($input['overtime_hours'] ?? 0),
                'basic' => (float) ($input['basic'] ?? 0),
                'da' => (float) ($input['da'] ?? 0),
                'hra' => (float) ($input['hra'] ?? 0),
                'conveyance' => (float) ($input['conveyance'] ?? 0),
                'special_allowance' => (float) ($input['special_allowance'] ?? 0),
                'overtime_amount' => (float) ($input['overtime_amount'] ?? 0),
                'bonus' => (float) ($input['bonus'] ?? 0),
                'arrears' => (float) ($input['arrears'] ?? 0),
                'reimbursements' => (float) ($input['reimbursements'] ?? 0),
                'pf_employee' => $calc['pf_employee'],
                'vpf' => $calc['vpf'],
                'esi_employee' => $calc['esi_employee'],
                'tds' => $calc['tds'],
                'professional_tax' => $calc['professional_tax'],
                'labour_welfare_fund' => $calc['labour_welfare_fund'],
                'loan_advance' => $calc['loan_advance'],
                'other_deductions' => $calc['other_deductions'],
                'pf_employer_epf' => $calc['pf_employer_epf'],
                'pf_employer_eps' => $calc['pf_employer_eps'],
                'pf_employer_edli' => $calc['pf_employer_edli'],
                'esi_employer' => $calc['esi_employer'],
                'code_wages' => $calc['code_wages'],
                'gross_earnings' => $calc['gross_earnings'],
                'total_deductions' => $calc['total_deductions'],
                'net_pay' => $calc['net_pay'],
                'show_signature_block' => (bool) ($input['show_signature_block'] ?? false),
            ]
        );
    }

    public function storeEntry(Request $request)
    {
        $company = $this->resolveCompany();
        $validated = $request->validate([
            'employee_id' => 'required|integer',
            'wage_period' => 'required|regex:/^\d{4}-\d{2}$/',
            'pay_date' => 'required|date',
            'days_in_month' => 'required|integer|min:1|max:31',
            'paid_days' => 'required|numeric|min:0|max:31|lte:days_in_month',
            'lop_days' => 'nullable|numeric|min:0|max:31',
            'overtime_hours' => 'nullable|numeric|min:0',
            'basic' => 'required|numeric|min:0',
            'da' => 'nullable|numeric|min:0',
            'hra' => 'nullable|numeric|min:0',
            'conveyance' => 'nullable|numeric|min:0',
            'special_allowance' => 'nullable|numeric|min:0',
            'overtime_amount' => 'nullable|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',
            'arrears' => 'nullable|numeric|min:0',
            'reimbursements' => 'nullable|numeric|min:0',
            'vpf' => 'nullable|numeric|min:0',
            'tds' => 'nullable|numeric|min:0',
            'labour_welfare_fund' => 'nullable|numeric|min:0',
            'loan_advance' => 'nullable|numeric|min:0',
            'other_deductions' => 'nullable|numeric|min:0',
        ]);

        $employee = UpPayslipEmployee::where('company_id', $company->id)->findOrFail($validated['employee_id']);
        $validated['show_signature_block'] = $request->boolean('show_signature_block');

        try {
            $this->persistCalculatedEntry($company, $employee, $validated);
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['net_pay' => $e->getMessage()]);
        }

        return redirect()->route('up_payslip.index', ['wage_period' => $validated['wage_period']])
            ->with('success', 'Payslip entry generated successfully.');
    }

    public function downloadSample()
    {
        $headers = [
            'employee_code', 'wage_period', 'pay_date', 'days_in_month', 'paid_days', 'lop_days',
            'overtime_hours', 'basic', 'da', 'hra', 'conveyance', 'special_allowance',
            'overtime_amount', 'bonus', 'arrears', 'reimbursements',
            'vpf', 'tds', 'labour_welfare_fund', 'loan_advance', 'other_deductions',
        ];
        $sampleRow = [
            'EMP001', now()->format('Y-m'), now()->endOfMonth()->toDateString(), 30, 30, 0,
            0, 20000, 0, 8000, 0, 2000,
            0, 0, 0, 0,
            0, 0, 0, 0, 0,
        ];

        $callback = function () use ($headers, $sampleRow) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            fputcsv($out, $sampleRow);
            fclose($out);
        };

        return response()->streamDownload($callback, 'up_payslip_sample.csv', ['Content-Type' => 'text/csv']);
    }

    public function bulkUpload(Request $request)
    {
        $company = $this->resolveCompany();
        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls|max:10240',
        ]);

        $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        if (count($rows) < 2) {
            return back()->withErrors(['file' => 'The uploaded file has no data rows.']);
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
        $created = 0;

        DB::beginTransaction();
        try {
            foreach (array_slice($rows, 1) as $idx => $rawRow) {
                if (empty(array_filter($rawRow, fn ($v) => $v !== null && $v !== ''))) {
                    continue;
                }
                $rowNum = $idx + 2;
                $assoc = array_combine($header, array_pad($rawRow, count($header), null));
                $empCode = trim((string) ($assoc['employee_code'] ?? ''));
                $employee = UpPayslipEmployee::where('company_id', $company->id)
                    ->where('employee_code', $empCode)
                    ->first();

                if (!$employee) {
                    throw new \RuntimeException("Row {$rowNum}: Employee code '{$empCode}' not found.");
                }

                $this->persistCalculatedEntry($company, $employee, [
                    'wage_period' => trim((string) ($assoc['wage_period'] ?? now()->format('Y-m'))),
                    'pay_date' => trim((string) ($assoc['pay_date'] ?? now()->endOfMonth()->toDateString())),
                    'days_in_month' => (int) ($assoc['days_in_month'] ?? 30),
                    'paid_days' => (float) ($assoc['paid_days'] ?? 30),
                    'lop_days' => (float) ($assoc['lop_days'] ?? 0),
                    'overtime_hours' => (float) ($assoc['overtime_hours'] ?? 0),
                    'basic' => (float) ($assoc['basic'] ?? 0),
                    'da' => (float) ($assoc['da'] ?? 0),
                    'hra' => (float) ($assoc['hra'] ?? 0),
                    'conveyance' => (float) ($assoc['conveyance'] ?? 0),
                    'special_allowance' => (float) ($assoc['special_allowance'] ?? 0),
                    'overtime_amount' => (float) ($assoc['overtime_amount'] ?? 0),
                    'bonus' => (float) ($assoc['bonus'] ?? 0),
                    'arrears' => (float) ($assoc['arrears'] ?? 0),
                    'reimbursements' => (float) ($assoc['reimbursements'] ?? 0),
                    'vpf' => (float) ($assoc['vpf'] ?? 0),
                    'tds' => (float) ($assoc['tds'] ?? 0),
                    'labour_welfare_fund' => (float) ($assoc['labour_welfare_fund'] ?? 0),
                    'loan_advance' => (float) ($assoc['loan_advance'] ?? 0),
                    'other_deductions' => (float) ($assoc['other_deductions'] ?? 0),
                ]);
                $created++;
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('success', "Processed {$created} payslip(s) successfully.");
    }

    protected function buildViewData(UpPayslipCompany $company, UpPayslipEntry $entry, bool $signatureBlock): array
    {
        $ytd = $this->computeYtd($entry);
        $netPayWords = IndianNumberToWords::convert((float) $entry->net_pay);
        $periodLabel = Carbon::createFromFormat('Y-m', $entry->wage_period)->format('F Y');
        $logoBase64 = null;
        if ($company->logo_path && Storage::disk('public')->exists($company->logo_path)) {
            $bytes = Storage::disk('public')->get($company->logo_path);
            $ext = pathinfo($company->logo_path, PATHINFO_EXTENSION) ?: 'png';
            $logoBase64 = 'data:image/' . $ext . ';base64,' . base64_encode($bytes);
        }

        return compact('company', 'entry', 'ytd', 'netPayWords', 'periodLabel', 'signatureBlock', 'logoBase64');
    }

    public function preview(Request $request, $id)
    {
        $company = $this->resolveCompany();
        $entry = UpPayslipEntry::with('employee')->where('company_id', $company->id)->findOrFail($id);
        $signatureBlock = $request->boolean('signature', $entry->show_signature_block);
        return view('up_payslip.preview', $this->buildViewData($company, $entry, $signatureBlock));
    }

    public function downloadPdf(Request $request, $id)
    {
        $company = $this->resolveCompany();
        $entry = UpPayslipEntry::with('employee')->where('company_id', $company->id)->findOrFail($id);
        $signatureBlock = $request->boolean('signature', $entry->show_signature_block);
        $pdf = PDF::loadView('up_payslip.pdf', $this->buildViewData($company, $entry, $signatureBlock))
            ->setPaper('a4', 'portrait');

        $filename = "Payslip_{$entry->employee->employee_code}_{$entry->wage_period}.pdf";
        return $pdf->download($filename);
    }

    public function regenerateEntry($id)
    {
        $company = $this->resolveCompany();
        $entry = UpPayslipEntry::with('employee')->where('company_id', $company->id)->findOrFail($id);

        try {
            $this->persistCalculatedEntry($company, $entry->employee, [
                'wage_period' => $entry->wage_period,
                'pay_date' => $entry->pay_date->toDateString(),
                'days_in_month' => $entry->days_in_month,
                'paid_days' => $entry->paid_days,
                'lop_days' => $entry->lop_days,
                'overtime_hours' => $entry->overtime_hours,
                'basic' => $entry->basic,
                'da' => $entry->da,
                'hra' => $entry->hra,
                'conveyance' => $entry->conveyance,
                'special_allowance' => $entry->special_allowance,
                'overtime_amount' => $entry->overtime_amount,
                'bonus' => $entry->bonus,
                'arrears' => $entry->arrears,
                'reimbursements' => $entry->reimbursements,
                'vpf' => $entry->vpf,
                'tds' => $entry->tds,
                'labour_welfare_fund' => $entry->labour_welfare_fund,
                'loan_advance' => $entry->loan_advance,
                'other_deductions' => $entry->other_deductions,
                'show_signature_block' => $entry->show_signature_block,
            ]);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['net_pay' => $e->getMessage()]);
        }

        return back()->with('success', 'Payslip regenerated successfully.');
    }

    public function deleteEntry($id)
    {
        $company = $this->resolveCompany();
        UpPayslipEntry::where('company_id', $company->id)->where('id', $id)->delete();
        return back()->with('success', 'Payslip deleted successfully.');
    }

    public function bulkZip(Request $request)
    {
        $company = $this->resolveCompany();
        $wagePeriod = $request->query('wage_period', now()->format('Y-m'));
        $signatureBlock = $request->boolean('signature', false);

        $entries = UpPayslipEntry::with('employee')
            ->where('company_id', $company->id)
            ->where('wage_period', $wagePeriod)
            ->get();

        if ($entries->isEmpty()) {
            return back()->withErrors(['zip' => "No payslips found for {$wagePeriod}."]);
        }

        $zipPath = storage_path("app/payslips_{$company->id}_{$wagePeriod}.zip");
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return back()->withErrors(['zip' => 'Unable to create ZIP archive.']);
        }

        foreach ($entries as $entry) {
            $pdf = PDF::loadView('up_payslip.pdf', $this->buildViewData($company, $entry, $signatureBlock))
                ->setPaper('a4', 'portrait');
            $zip->addFromString("Payslip_{$entry->employee->employee_code}_{$wagePeriod}.pdf", $pdf->output());
        }
        $zip->close();

        return response()->download($zipPath, "Payslips_{$wagePeriod}.zip")->deleteFileAfterSend(true);
    }
}
