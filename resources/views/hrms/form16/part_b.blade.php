<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Form 16 Part B</title>
<style>
    body{font-family:DejaVu Sans,sans-serif;font-size:10px;color:#111;margin:8px 14px}
    h2{text-align:center;margin:0;font-size:14px}.c{text-align:center}.r{text-align:right}
    table{border-collapse:collapse;width:100%;margin-top:6px}td,th{border:1px solid #555;padding:3px 5px}
    th{background:#eee}.sec{background:#f4f4f4;font-weight:bold}
</style></head>
<body>
@php $f = fn($n) => number_format((float) $n, 2); @endphp
<h2>FORM NO. 16</h2>
<div class="c">[See rule 31(1)(a)]</div>
<div class="c"><b>PART B</b> &mdash; Details of Salary Paid and any other income and tax deducted</div>

<table>
    <tr><th colspan="2">Name and address of the Employer</th><th colspan="2">Name and designation of the Employee</th></tr>
    <tr><td colspan="2">{{ $company->company_name ?? '' }}<br>{{ $company->email ?? '' }}</td>
        <td colspan="2">{{ $employee->first_name }} {{ $employee->last_name }}<br>{{ $employee->designation->designation_name ?? '' }} ({{ $employee->staff_id }})</td></tr>
    <tr><th>PAN of Deductor</th><th>TAN of Deductor</th><th>PAN of Employee</th><th>Assessment Year</th></tr>
    <tr><td>{{ $company->pan_number ?? $company->pan_no ?? '' }}</td><td>{{ $company->tan_number ?? '' }}</td>
        <td>{{ $employee->pan_number ?? '' }}</td><td>{{ $assessmentYear }}</td></tr>
    <tr><th colspan="2">Period with the Employer</th><th colspan="2">Tax Regime</th></tr>
    <tr><td colspan="2">{{ \Carbon\Carbon::parse($fy->start_date)->format('d-m-Y') }} to {{ \Carbon\Carbon::parse($fy->end_date)->format('d-m-Y') }}</td><td colspan="2">{{ $regime }}</td></tr>
</table>

<table>
    <tr><th style="width:6%">S.No</th><th>Particulars</th><th class="r" style="width:20%">Rs.</th></tr>
    <tr class="sec"><td>1</td><td colspan="2">Gross Salary</td></tr>
    <tr><td></td><td>(a) Salary as per provisions contained in section 17(1)</td><td class="r">{{ $f($salary17_1) }}</td></tr>
    <tr><td></td><td>(b) Value of perquisites under section 17(2) (as per Form No. 12BA)</td><td class="r">{{ $f($perqTotal) }}</td></tr>
    <tr><td></td><td>(c) Profits in lieu of salary under section 17(3)</td><td class="r">0.00</td></tr>
    <tr><td></td><td>(d) Total</td><td class="r"><b>{{ $f($gross) }}</b></td></tr>
    <tr class="sec"><td>2</td><td colspan="2">Less: Allowances to the extent exempt under section 10</td></tr>
    <tr><td></td><td>Total amount of exemption claimed under section 10</td><td class="r">0.00</td></tr>
    <tr><td>3</td><td>Total amount of salary received from current employer [1(d) - 2]</td><td class="r">{{ $f($gross) }}</td></tr>
    <tr class="sec"><td>4</td><td colspan="2">Less: Deductions under section 16</td></tr>
    <tr><td></td><td>(a) Standard deduction under section 16(ia)</td><td class="r">{{ $f($standardDeduction) }}</td></tr>
    <tr><td></td><td>(b) Entertainment allowance under section 16(ii)</td><td class="r">0.00</td></tr>
    <tr><td></td><td>(c) Tax on employment under section 16(iii)</td><td class="r">{{ $f($pt) }}</td></tr>
    <tr><td>5</td><td>Total amount of deductions under section 16</td><td class="r">{{ $f($standardDeduction + $pt) }}</td></tr>
    <tr><td>6</td><td>Income chargeable under the head "Salaries" [3 - 5]</td><td class="r"><b>{{ $f($incomeChargeable) }}</b></td></tr>
    <tr><td>7</td><td>Add: Any other income reported by the employee</td><td class="r">0.00</td></tr>
    <tr><td>8</td><td>Gross total income (6 + 7)</td><td class="r">{{ $f($incomeChargeable) }}</td></tr>
    <tr><td>9</td><td>Deductions under Chapter VI-A (as declared &amp; verified)</td><td class="r">-</td></tr>
    <tr><td>10</td><td>Total taxable income</td><td class="r"><b>{{ $f($incomeChargeable) }}</b></td></tr>
    <tr><td>11</td><td>Total tax deducted at source during the year</td><td class="r"><b>{{ $f($tds) }}</b></td></tr>
</table>

<table>
    <tr><th>Month</th><th class="r">Gross Salary</th><th class="r">Professional Tax</th><th class="r">TDS Deducted</th><th class="r">Net Paid</th></tr>
    @forelse($months as $m)
        <tr><td>{{ $m['label'] }}</td><td class="r">{{ $f($m['gross']) }}</td><td class="r">{{ $f($m['pt']) }}</td><td class="r">{{ $f($m['tds']) }}</td><td class="r">{{ $f($m['net']) }}</td></tr>
    @empty
        <tr><td colspan="5" class="c">No processed payroll found for this financial year.</td></tr>
    @endforelse
    <tr><th>Total</th><th class="r">{{ $f($gross) }}</th><th class="r">{{ $f($pt) }}</th><th class="r">{{ $f($tds) }}</th><th class="r">{{ $f(array_sum(array_column($months, 'net'))) }}</th></tr>
</table>

<p style="margin-top:14px"><b>Verification</b><br>
I, ____________________, working in the capacity of ____________________ do hereby certify that the information given above is true, complete and correct and is based on the books of account, documents, TDS statements, and other available records.</p>
<table style="border:0"><tr><td style="border:0">Place: ____________<br>Date: {{ now()->format('d-m-Y') }}</td><td style="border:0" class="r">Signature of person responsible for deduction of tax<br><br>____________________</td></tr></table>
<p style="font-size:8px;color:#666">System generated from payroll records. Chapter VI-A deductions and exemptions should be reviewed against verified investment declarations before issue.</p>
</body></html>
