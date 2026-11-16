<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Form 12BA</title>
<style>
    body{font-family:DejaVu Sans,sans-serif;font-size:10px;color:#111;margin:8px 14px}
    h2{text-align:center;margin:0;font-size:14px}.c{text-align:center}.r{text-align:right}
    table{border-collapse:collapse;width:100%;margin-top:6px}td,th{border:1px solid #555;padding:3px 5px}th{background:#eee}
</style></head>
<body>
@php
    $f = fn($n) => number_format((float) $n, 2);
    $nature = [
        'Accommodation', 'Cars / Other automotive', 'Sweeper, gardener, watchman or personal attendant', 'Gas, electricity, water',
        'Interest free or concessional loans', 'Holiday expenses', 'Free or concessional travel', 'Free meals', 'Free education',
        'Gifts, vouchers, etc.', 'Credit card expenses', 'Club expenses', 'Use of movable assets by employees', 'Transfer of assets to employees',
        'Value of any other benefit / amenity / service / privilege', 'Stock options allotted or transferred by employer',
        'Contribution by employer to fund and scheme referred to in section 17(2)(vii)', 'Annual accretion by way of interest, dividend etc. under 17(2)(viia)',
        'Other benefits or amenities',
    ];
    $matched = [];
    foreach ($perqs as $p) {
        $hay = strtolower($p['name'] . ' ' . $p['category']);
        $idx = 18;
        foreach (['accommodation' => 0, 'house' => 0, 'rent' => 0, 'car' => 1, 'vehicle' => 1, 'driver' => 2, 'gas' => 3, 'electric' => 3, 'water' => 3, 'loan' => 4,
                  'holiday' => 5, 'travel' => 6, 'meal' => 7, 'food' => 7, 'education' => 8, 'school' => 8, 'gift' => 9, 'voucher' => 9, 'credit card' => 10,
                  'club' => 11, 'laptop' => 12, 'mobile' => 12, 'asset' => 12, 'esop' => 15, 'stock' => 15, 'nps' => 16, 'superannuation' => 16] as $k => $i) {
            if (str_contains($hay, $k)) { $idx = $i; break; }
        }
        $matched[$idx] = ($matched[$idx] ?? 0) + $p['taxable'];
    }
@endphp
<h2>FORM NO. 12BA</h2>
<div class="c">[See rule 26A(2)(b)]</div>
<div class="c">Statement showing particulars of perquisites, other fringe benefits or amenities and profits in lieu of salary with value thereof</div>

<table>
    <tr><td style="width:45%">1. Name and address of employer</td><td>{{ $company->company_name ?? '' }}, {{ $company->email ?? '' }}</td></tr>
    <tr><td>2. TAN</td><td>{{ $company->tan_number ?? '' }}</td></tr>
    <tr><td>3. TDS Assessment Range of the employer</td><td></td></tr>
    <tr><td>4. Name, designation and PAN of employee</td><td>{{ $employee->first_name }} {{ $employee->last_name }}, {{ $employee->designation->designation_name ?? '' }}, PAN: {{ $employee->pan_number ?? '' }}</td></tr>
    <tr><td>5. Is the employee a director or a person with substantial interest in the company</td><td>No</td></tr>
    <tr><td>6. Income under the head "Salaries" of the employee (other than from perquisites)</td><td>{{ $f($salary17_1) }}</td></tr>
    <tr><td>7. Financial year</td><td>{{ $fy->name }}</td></tr>
    <tr><td>8. Valuation of Perquisites</td><td></td></tr>
</table>

<table>
    <tr><th style="width:5%">S.No</th><th>Nature of perquisite (see rule 3)</th><th class="r">Value of perquisite as per rules (Rs.)</th><th class="r">Amount, if any, recovered from the employee (Rs.)</th><th class="r">Amount of perquisite chargeable to tax (Rs.)</th></tr>
    @foreach($nature as $i => $n)
        <tr><td>{{ $i + 1 }}</td><td>{{ $n }}</td><td class="r">{{ $f($matched[$i] ?? 0) }}</td><td class="r">0.00</td><td class="r">{{ $f($matched[$i] ?? 0) }}</td></tr>
    @endforeach
    <tr><th></th><th>Total value of perquisites</th><th class="r">{{ $f($perqTotal) }}</th><th class="r">0.00</th><th class="r">{{ $f($perqTotal) }}</th></tr>
    <tr><td>20</td><td>Total value of profits in lieu of salary as per section 17(3)</td><td class="r">0.00</td><td class="r">0.00</td><td class="r">0.00</td></tr>
</table>

@if(count($perqs))
<table>
    <tr><th>Perquisite (as configured)</th><th>Category</th><th class="r">Months</th><th class="r">Value (Rs.)</th></tr>
    @foreach($perqs as $p)<tr><td>{{ $p['name'] }}</td><td>{{ $p['category'] }}</td><td class="r">{{ $p['months'] }}</td><td class="r">{{ $f($p['value']) }}</td></tr>@endforeach
</table>
@endif

<table>
    <tr><td style="width:60%">9. Details of tax: (a) Tax deducted from salary of the employee under section 192(1)</td><td class="r">{{ $f($tds) }}</td></tr>
    <tr><td>(b) Tax paid by employer on behalf of the employee under section 192(1A)</td><td class="r">0.00</td></tr>
    <tr><td>(c) Total tax paid</td><td class="r">{{ $f($tds) }}</td></tr>
    <tr><td>(d) Date of payment into Government treasury</td><td class="r">As per challans</td></tr>
</table>

<p style="margin-top:14px"><b>DECLARATION BY EMPLOYER</b><br>
I, ____________________ working as ____________________ (designation) do hereby declare on behalf of {{ $company->company_name ?? '' }} that the information given above is based on the books of account, documents and other relevant records or information available with us and the details of value of each such perquisite are in accordance with section 17 and rules framed thereunder and that such information is true and correct.</p>
<table style="border:0"><tr><td style="border:0">Place: ____________<br>Date: {{ now()->format('d-m-Y') }}</td><td style="border:0" class="r">Signature of the person responsible for deduction of tax<br><br>Full Name: ____________________<br>Designation: ____________________</td></tr></table>
</body></html>
