@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0">{{ __('My Payslips') }}</h4>
            </div>
            <div class="card-body">
                @if ($batchSlips->isEmpty() && $legacySlips->isEmpty())
                    <div class="alert alert-info mb-0">{{ __('No generated payslips found yet.') }}</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>{{ __('Month') }}</th>
                                    <th>{{ __('Basic Salary') }}</th>
                                    <th>{{ __('Gross Earnings') }}</th>
                                    <th>{{ __('Total Deductions') }}</th>
                                    <th>{{ __('Net Salary') }}</th>
                                    <th>{{ __('Processing Date') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($batchSlips as $slip)
                                    <tr>
                                        <td>{{ $slip->batch->month_year ?? '-' }}</td>
                                        <td>{{ number_format((float) ($slip->basic_salary ?? 0), 2) }}</td>
                                        <td>{{ number_format((float) $slip->gross_earnings, 2) }}</td>
                                        <td>{{ number_format((float) $slip->total_deductions, 2) }}</td>
                                        <td><strong>{{ number_format((float) $slip->net_salary, 2) }}</strong></td>
                                        <td>{{ $slip->batch->processing_date ?? '-' }}</td>
                                        <td>
                                            <a href="{{ route('employee.my_payslips.pdf', $slip->id) }}" class="btn btn-sm btn-primary">
                                                <i class="dripicons-download"></i> {{ __('Download PDF') }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                                @foreach ($legacySlips as $slip)
                                    <tr>
                                        <td>{{ $slip->month_year ?? '-' }}</td>
                                        <td>{{ number_format((float) $slip->basic_salary, 2) }}</td>
                                        <td>{{ number_format((float) $slip->basic_salary, 2) }}</td>
                                        <td>0.00</td>
                                        <td><strong>{{ number_format((float) $slip->net_salary, 2) }}</strong></td>
                                        <td>{{ optional($slip->created_at)->format('Y-m-d') ?? '-' }}</td>
                                        <td>
                                            <a href="{{ route('payslip_details.show', $slip->payslip_key) }}" class="btn btn-sm btn-info">
                                                <i class="dripicons-preview"></i> {{ __('View') }}
                                            </a>
                                            <a href="{{ route('payslip.pdf', $slip->payslip_key) }}" class="btn btn-sm btn-primary">
                                                <i class="dripicons-download"></i> {{ __('Download PDF') }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
