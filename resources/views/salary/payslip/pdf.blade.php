<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ config('app.name') }} — {{ __('Payslip') }} {{ $month_year }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1a1a2e; margin: 24px; }
        .header { border-bottom: 3px solid #4f46e5; padding-bottom: 12px; margin-bottom: 18px; }
        .header h1 { margin: 0 0 4px; font-size: 20px; color: #4f46e5; }
        .header p { margin: 2px 0; color: #555; font-size: 10px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .meta td { padding: 6px 8px; border: 1px solid #e5e7eb; background: #f9fafb; }
        .meta strong { color: #374151; }
        .section-title { background: #4f46e5; color: #fff; padding: 6px 10px; font-size: 12px; font-weight: bold; margin: 14px 0 0; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.data th { background: #eef2ff; color: #3730a3; padding: 7px; border: 1px solid #c7d2fe; text-align: left; }
        table.data td { padding: 7px; border: 1px solid #e5e7eb; }
        table.data td.amount { text-align: right; font-weight: 600; }
        .total-row td { background: #f3f4f6; font-weight: bold; }
        .net-box { margin-top: 16px; padding: 12px 16px; background: #ecfdf5; border: 2px solid #10b981; text-align: right; }
        .net-box .label { font-size: 11px; color: #065f46; }
        .net-box .value { font-size: 18px; font-weight: bold; color: #047857; }
        .footer { margin-top: 24px; font-size: 9px; color: #9ca3af; text-align: center; }
    </style>
</head>
<body>

    <div class="header">
        <h1>{{ $company['company_name'] ?? config('app.name') }}</h1>
        @if(!empty($company['location']))
            <p>{{ $company['location']['address1'] ?? '' }}, {{ $company['location']['city'] ?? '' }} {{ $company['location']['country']['name'] ?? '' }} {{ $company['location']['zip'] ?? '' }}</p>
        @endif
        <p>{{ trans('file.Email') }}: {{ $company['email'] ?? '' }} | {{ trans('file.Phone') }}: {{ $company['contact_no'] ?? '' }}</p>
    </div>

    <h2 style="text-align:center; margin:0 0 14px; font-size:16px;">{{ __('Payslip') }} — {{ $month_year }}</h2>

    <table class="meta">
        <tr>
            <td><strong>{{ __('Employee ID') }}:</strong> {{ $user['username'] ?? '' }}</td>
            <td><strong>{{ __('Employee Name') }}:</strong> {{ $first_name }} {{ $last_name }}</td>
            <td><strong>{{ __('Payslip NO') }}:</strong> {{ $payslip_number ?? $id }}</td>
        </tr>
        <tr>
            <td><strong>{{ __('Joining Date') }}:</strong> {{ $joining_date ?? '' }}</td>
            <td><strong>{{ trans('file.Department') }}:</strong> {{ $department['department_name'] ?? '' }}</td>
            <td><strong>{{ __('Payslip Type') }}:</strong> {{ $payment_type }}</td>
        </tr>
    </table>

    <div class="section-title">{{ trans('file.Earnings') }}</div>
    <table class="data">
        <thead>
            <tr>
                <th>{{ trans('file.Description') }}</th>
                <th class="amount">{{ trans('file.Amount') }} ({{ config('variable.currency') }})</th>
            </tr>
        </thead>
        <tbody>
            @php
                $total_earnings = $payment_type == 'Monthly' ? (float) $basic_salary : (float) ($hours_amount ?? 0);
            @endphp
            <tr>
                <td>{{ $payment_type == 'Monthly' ? __('Basic Salary') : __('Basic Salary') . ' (' . __('Hourly') . ')' }}</td>
                <td class="amount">{{ number_format($total_earnings, 2) }}</td>
            </tr>
            @if(!empty($allowances))
                @foreach($allowances as $allowance)
                    @php $total_earnings += (float) $allowance['allowance_amount']; @endphp
                    <tr>
                        <td>{{ $allowance['allowance_title'] }}</td>
                        <td class="amount">{{ number_format((float) $allowance['allowance_amount'], 2) }}</td>
                    </tr>
                @endforeach
            @endif
            @if(!empty($commissions))
                @foreach($commissions as $commission)
                    @php $total_earnings += (float) $commission['commission_amount']; @endphp
                    <tr>
                        <td>{{ $commission['commission_title'] }}</td>
                        <td class="amount">{{ number_format((float) $commission['commission_amount'], 2) }}</td>
                    </tr>
                @endforeach
            @endif
            @if(!empty($other_payments))
                @foreach($other_payments as $other_payment)
                    @php $total_earnings += (float) $other_payment['other_payment_amount']; @endphp
                    <tr>
                        <td>{{ $other_payment['other_payment_title'] }}</td>
                        <td class="amount">{{ number_format((float) $other_payment['other_payment_amount'], 2) }}</td>
                    </tr>
                @endforeach
            @endif
            @if(!empty($overtimes))
                @foreach($overtimes as $overtime)
                    @php $total_earnings += (float) ($overtime['overtime_amount'] ?? 0); @endphp
                    <tr>
                        <td>{{ $overtime['overtime_title'] ?? 'Overtime' }}</td>
                        <td class="amount">{{ number_format((float) ($overtime['overtime_amount'] ?? 0), 2) }}</td>
                    </tr>
                @endforeach
            @endif
            <tr class="total-row">
                <td>{{ trans('file.Total') }} {{ trans('file.Earnings') }}</td>
                <td class="amount">{{ number_format($total_earnings, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">{{ trans('file.Deductions') }}</div>
    <table class="data">
        <thead>
            <tr>
                <th>{{ trans('file.Description') }}</th>
                <th class="amount">{{ trans('file.Amount') }} ({{ config('variable.currency') }})</th>
            </tr>
        </thead>
        <tbody>
            @php $total_deductions = 0; @endphp
            @if(!empty($loans))
                @foreach($loans as $loan)
                    @php $total_deductions += (float) ($loan['monthly_payable'] ?? 0); @endphp
                    <tr>
                        <td>{{ $loan['loan_title'] ?? 'Loan' }}</td>
                        <td class="amount">{{ number_format((float) ($loan['monthly_payable'] ?? 0), 2) }}</td>
                    </tr>
                @endforeach
            @endif
            @if(!empty($deductions))
                @foreach($deductions as $deduction)
                    @php $total_deductions += (float) ($deduction['deduction_amount'] ?? 0); @endphp
                    <tr>
                        <td>{{ $deduction['deduction_title'] }}</td>
                        <td class="amount">{{ number_format((float) $deduction['deduction_amount'], 2) }}</td>
                    </tr>
                @endforeach
            @endif
            @php $total_deductions += (float) ($pension_amount ?? 0); @endphp
            <tr>
                <td>{{ __('Pension Amount') }}</td>
                <td class="amount">{{ number_format((float) ($pension_amount ?? 0), 2) }}</td>
            </tr>
            <tr class="total-row">
                <td>{{ trans('file.Total') }} {{ trans('file.Deductions') }}</td>
                <td class="amount">{{ number_format($total_deductions, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="net-box">
        <div class="label">{{ __('Net Salary Paid') }}</div>
        <div class="value">{{ config('variable.currency') }} {{ number_format((float) $net_salary, 2) }}</div>
    </div>

    <div class="footer">
        {{ __('This is a computer-generated payslip and does not require a signature.') }} — {{ config('app.name') }}
    </div>

</body>
</html>
