<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Payslip - {{ $entry->employee->employee_code }} - {{ $periodLabel }}</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9.5px; color: #111; margin: 0; padding: 0; line-height: 1.3; }
        .sheet { border: 1px solid #222; padding: 10px 12px; }
        table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: middle; }
        .logo { max-height: 44px; max-width: 110px; }
        .co-name { font-size: 14px; font-weight: bold; text-transform: uppercase; }
        .muted { color: #333; font-size: 8.5px; }
        .title-bar { border-top: 1px solid #222; border-bottom: 1px solid #222; padding: 4px 0; margin: 6px 0; text-align: center; font-weight: bold; font-size: 10.5px; }
        .box-table th, .box-table td { border: 1px solid #444; padding: 3px 5px; }
        .box-table th { background: #efefef; text-align: left; font-weight: bold; }
        .num { text-align: right; }
        .two-col td { width: 50%; vertical-align: top; padding: 0; }
        .att-bar { margin: 6px 0; }
        .att-bar td { border: 1px solid #444; padding: 3px 6px; text-align: center; }
        .summary-box { border: 1px solid #222; padding: 6px 8px; margin-top: 6px; background: #f8f8f8; }
        .employer-box { margin-top: 6px; }
        .footer { margin-top: 10px; font-size: 8.5px; border-top: 1px dashed #666; padding-top: 6px; }
        .sig-row { margin-top: 22px; }
        .sig-row td { width: 50%; text-align: center; padding-top: 18px; }
        .sig-line { border-top: 1px solid #222; width: 160px; margin: 0 auto 2px; }
    </style>
</head>
<body>
<div class="sheet">
    <table class="header-table">
        <tr>
            <td style="width: 18%;">
                @if (!empty($logoBase64))
                    <img src="{{ $logoBase64 }}" class="logo" alt="Logo">
                @endif
            </td>
            <td style="width: 62%; text-align: center;">
                <div class="co-name">{{ $company->name }}</div>
                <div class="muted">{{ $company->address }}</div>
                <div class="muted">
                    PF Code: {{ $company->pf_code ?: '-' }} | ESI Code: {{ $company->esi_code ?: '-' }}
                </div>
            </td>
            <td style="width: 20%; text-align: right;" class="muted">
                <div><strong>{{ $company->form_type }}</strong></div>
                <div>Date of Issue: {{ $entry->pay_date->format('d-m-Y') }}</div>
            </td>
        </tr>
    </table>

    <div class="title-bar">Payslip for {{ $periodLabel }} (Wage Period: {{ $entry->wage_period }})</div>

    <table class="box-table">
        <tr>
            <td style="width: 18%;"><strong>Employee Name</strong></td>
            <td style="width: 32%;">{{ $entry->employee->name }}</td>
            <td style="width: 18%;"><strong>Employee ID</strong></td>
            <td style="width: 32%;">{{ $entry->employee->employee_code }}</td>
        </tr>
        <tr>
            <td><strong>Father/Spouse Name</strong></td>
            <td>{{ $entry->employee->father_spouse_name ?: '-' }}</td>
            <td><strong>Date of Joining</strong></td>
            <td>{{ optional($entry->employee->date_of_joining)->format('d-m-Y') ?: '-' }}</td>
        </tr>
        <tr>
            <td><strong>Designation</strong></td>
            <td>{{ $entry->employee->designation ?: '-' }}</td>
            <td><strong>Department</strong></td>
            <td>{{ $entry->employee->department ?: '-' }}</td>
        </tr>
        <tr>
            <td><strong>PAN</strong></td>
            <td>{{ $entry->employee->maskedPan() }}</td>
            <td><strong>UAN</strong></td>
            <td>{{ $entry->employee->uan ?: '-' }}</td>
        </tr>
        <tr>
            <td><strong>PF Number</strong></td>
            <td>{{ $entry->employee->pf_number ?: '-' }}</td>
            <td><strong>ESI Number</strong></td>
            <td>{{ $entry->employee->esi_number ?: '-' }}</td>
        </tr>
        <tr>
            <td><strong>Bank Name</strong></td>
            <td>{{ $entry->employee->bank_name ?: '-' }}</td>
            <td><strong>Bank A/C No.</strong></td>
            <td>{{ $entry->employee->maskedAccount() }}</td>
        </tr>
    </table>

    <table class="att-bar">
        <tr>
            <td><strong>Days in Month:</strong> {{ $entry->days_in_month }}</td>
            <td><strong>Paid Days:</strong> {{ number_format((float) $entry->paid_days, 1) }}</td>
            <td><strong>LOP Days:</strong> {{ number_format((float) $entry->lop_days, 1) }}</td>
            <td><strong>Overtime Hours:</strong> {{ number_format((float) $entry->overtime_hours, 2) }}</td>
        </tr>
    </table>

    <table class="two-col">
        <tr>
            <td style="padding-right: 4px;">
                <table class="box-table">
                    <thead>
                        <tr>
                            <th>Earnings</th>
                            <th class="num">Rate</th>
                            <th class="num">Current</th>
                            <th class="num">YTD</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td>Basic</td><td class="num">{{ number_format((float) $entry->employee->basic_rate, 2) }}</td><td class="num">{{ number_format((float) $entry->basic, 2) }}</td><td class="num">{{ number_format($ytd['basic'], 2) }}</td></tr>
                        <tr><td>DA</td><td class="num">{{ number_format((float) $entry->employee->da_rate, 2) }}</td><td class="num">{{ number_format((float) $entry->da, 2) }}</td><td class="num">{{ number_format($ytd['da'], 2) }}</td></tr>
                        <tr><td>HRA</td><td class="num">{{ number_format((float) $entry->employee->hra_rate, 2) }}</td><td class="num">{{ number_format((float) $entry->hra, 2) }}</td><td class="num">{{ number_format($ytd['hra'], 2) }}</td></tr>
                        <tr><td>Conveyance</td><td class="num">{{ number_format((float) $entry->employee->conveyance_rate, 2) }}</td><td class="num">{{ number_format((float) $entry->conveyance, 2) }}</td><td class="num">{{ number_format($ytd['conveyance'], 2) }}</td></tr>
                        <tr><td>Special Allowance</td><td class="num">{{ number_format((float) $entry->employee->special_allowance_rate, 2) }}</td><td class="num">{{ number_format((float) $entry->special_allowance, 2) }}</td><td class="num">{{ number_format($ytd['special_allowance'], 2) }}</td></tr>
                        <tr><td>Overtime</td><td class="num">-</td><td class="num">{{ number_format((float) $entry->overtime_amount, 2) }}</td><td class="num">{{ number_format($ytd['overtime_amount'], 2) }}</td></tr>
                        <tr><td>Bonus</td><td class="num">-</td><td class="num">{{ number_format((float) $entry->bonus, 2) }}</td><td class="num">{{ number_format($ytd['bonus'], 2) }}</td></tr>
                        <tr><td>Arrears</td><td class="num">-</td><td class="num">{{ number_format((float) $entry->arrears, 2) }}</td><td class="num">{{ number_format($ytd['arrears'], 2) }}</td></tr>
                        <tr><td>Reimbursements</td><td class="num">-</td><td class="num">{{ number_format((float) $entry->reimbursements, 2) }}</td><td class="num">{{ number_format($ytd['reimbursements'], 2) }}</td></tr>
                        <tr>
                            <th colspan="2">Gross Earnings</th>
                            <th class="num">{{ number_format((float) $entry->gross_earnings, 2) }}</th>
                            <th class="num">{{ number_format($ytd['gross_earnings'], 2) }}</th>
                        </tr>
                    </tbody>
                </table>
            </td>
            <td style="padding-left: 4px;">
                <table class="box-table">
                    <thead>
                        <tr>
                            <th>Deductions</th>
                            <th class="num">Current</th>
                            <th class="num">YTD</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td>Provident Fund (PF)</td><td class="num">{{ number_format((float) $entry->pf_employee, 2) }}</td><td class="num">{{ number_format($ytd['pf_employee'], 2) }}</td></tr>
                        <tr><td>VPF</td><td class="num">{{ number_format((float) $entry->vpf, 2) }}</td><td class="num">{{ number_format($ytd['vpf'], 2) }}</td></tr>
                        <tr><td>ESI</td><td class="num">{{ number_format((float) $entry->esi_employee, 2) }}</td><td class="num">{{ number_format($ytd['esi_employee'], 2) }}</td></tr>
                        <tr><td>TDS</td><td class="num">{{ number_format((float) $entry->tds, 2) }}</td><td class="num">{{ number_format($ytd['tds'], 2) }}</td></tr>
                        <tr><td>Professional Tax</td><td class="num">{{ number_format((float) $entry->professional_tax, 2) }}</td><td class="num">{{ number_format($ytd['professional_tax'], 2) }}</td></tr>
                        <tr><td>Labour Welfare Fund</td><td class="num">{{ number_format((float) $entry->labour_welfare_fund, 2) }}</td><td class="num">{{ number_format($ytd['labour_welfare_fund'], 2) }}</td></tr>
                        <tr><td>Loan / Advance</td><td class="num">{{ number_format((float) $entry->loan_advance, 2) }}</td><td class="num">{{ number_format($ytd['loan_advance'], 2) }}</td></tr>
                        <tr><td>Other Deductions</td><td class="num">{{ number_format((float) $entry->other_deductions, 2) }}</td><td class="num">{{ number_format($ytd['other_deductions'], 2) }}</td></tr>
                        <tr><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td></tr>
                        <tr>
                            <th>Total Deductions</th>
                            <th class="num">{{ number_format((float) $entry->total_deductions, 2) }}</th>
                            <th class="num">{{ number_format($ytd['total_deductions'], 2) }}</th>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <div class="summary-box">
        <table>
            <tr>
                <td><strong>Gross Earnings:</strong> Rs. {{ number_format((float) $entry->gross_earnings, 2) }}</td>
                <td><strong>Total Deductions:</strong> Rs. {{ number_format((float) $entry->total_deductions, 2) }}</td>
                <td class="num"><strong>Net Pay:</strong> Rs. {{ number_format((float) $entry->net_pay, 2) }}</td>
            </tr>
            <tr>
                <td colspan="3" style="padding-top: 3px;"><strong>Net Pay (in words):</strong> {{ $netPayWords }}</td>
            </tr>
        </table>
    </div>

    <div class="employer-box">
        <table class="box-table">
            <thead>
                <tr>
                    <th colspan="4">Employer Contributions (Not Deducted from Net Pay) | Code on Wages Base: Rs. {{ number_format((float) $entry->code_wages, 2) }}</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>EPF:</strong> Rs. {{ number_format((float) $entry->pf_employer_epf, 2) }}</td>
                    <td><strong>EPS:</strong> Rs. {{ number_format((float) $entry->pf_employer_eps, 2) }}</td>
                    <td><strong>EDLI:</strong> Rs. {{ number_format((float) $entry->pf_employer_edli, 2) }}</td>
                    <td><strong>ESI:</strong> Rs. {{ number_format((float) $entry->esi_employer, 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="footer">
        <div>Computer-generated payslip, no signature required.</div>
        @if ($signatureBlock)
            <table class="sig-row">
                <tr>
                    <td>
                        <div class="sig-line"></div>
                        <div>Employer / Authorised Signatory</div>
                    </td>
                    <td>
                        <div class="sig-line"></div>
                        <div>Employee Signature</div>
                    </td>
                </tr>
            </table>
        @endif
    </div>
</div>
</body>
</html>
