@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid">
        <div class="card">
            <div class="card-header">
                <h4 class="d-inline-block">Payroll Record: {{ $record->employee->first_name }} {{ $record->employee->last_name }} ({{ $record->month_year }})</h4>
                <a href="{{ route('payroll.automated-report.index') }}" class="btn btn-secondary float-right">Back</a>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h5>Financial Data</h5>
                        <table class="table table-bordered">
                            <tr><th>Basic Salary</th><td>{{ number_format($record->basic_salary, 2) }}</td></tr>
                            <tr><th>HRA</th><td>{{ number_format($record->hra, 2) }}</td></tr>
                            <tr><th>Gross Earnings</th><td>{{ number_format($record->gross_earnings, 2) }}</td></tr>
                            <tr><th>Net Salary</th><td>{{ number_format($record->net_salary, 2) }}</td></tr>
                            <tr><th>PF Employee</th><td>{{ number_format($record->pf_employee, 2) }}</td></tr>
                            <tr><th>ESI Employee</th><td>{{ number_format($record->esi_employee, 2) }}</td></tr>
                            <tr><th>Professional Tax</th><td>{{ number_format($record->professional_tax, 2) }}</td></tr>
                            <tr><th>TDS</th><td>{{ number_format($record->tds, 2) }}</td></tr>
                            <tr><th>Total Deductions</th><td>{{ number_format($record->total_deductions, 2) }}</td></tr>
                            <tr><th>LOP Days</th><td>{{ number_format($record->lop_days, 2) }}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h5>Earnings Breakdown</h5>
                        <table class="table table-sm table-bordered">
                            <thead class="bg-light">
                                <tr>
                                    <th>Component</th>
                                    <th>Fixed Amount</th>
                                    <th>Calculated Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(is_iterable($record->earnings_breakdown))
                                    @foreach($record->earnings_breakdown as $key => $earning)
                                        @if(is_array($earning) && isset($earning['name']))
                                        <tr>
                                            <td>{{ $earning['name'] }}</td>
                                            <td>{{ number_format($earning['fixed_amount'] ?? 0, 2) }}</td>
                                            <td>{{ number_format($earning['calculated_amount'] ?? 0, 2) }}</td>
                                        </tr>
                                        @endif
                                    @endforeach
                                @else
                                    <tr><td colspan="3" class="text-center text-muted">No Data</td></tr>
                                @endif
                            </tbody>
                        </table>

                        <h5 class="mt-4">Deductions Breakdown</h5>
                        <table class="table table-sm table-bordered">
                            <thead class="bg-light">
                                <tr>
                                    <th>Component</th>
                                    <th>Fixed Amount</th>
                                    <th>Calculated Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(is_iterable($record->deductions_breakdown))
                                    @foreach($record->deductions_breakdown as $key => $deduction)
                                        @if(is_array($deduction) && isset($deduction['name']))
                                        <tr>
                                            <td>{{ $deduction['name'] }}</td>
                                            <td>{{ number_format($deduction['fixed_amount'] ?? 0, 2) }}</td>
                                            <td>{{ number_format($deduction['calculated_amount'] ?? 0, 2) }}</td>
                                        </tr>
                                        @endif
                                    @endforeach
                                @else
                                    <tr><td colspan="3" class="text-center text-muted">No Data</td></tr>
                                @endif
                            </tbody>
                        </table>

                        <h5 class="mt-4">Statutory & Other Breakdown</h5>
                        <table class="table table-sm table-bordered">
                            <thead class="bg-light">
                                <tr>
                                    <th>Component</th>
                                    <th>Amount</th>
                                    <th>Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(is_iterable($record->statutory_breakdown))
                                    @foreach($record->statutory_breakdown as $key => $stat)
                                        @if(is_array($stat) && isset($stat['name']))
                                        <tr>
                                            <td>{{ $stat['name'] }}</td>
                                            <td>{{ number_format($stat['amount'] ?? 0, 2) }}</td>
                                            <td>
                                                @foreach($stat as $k => $v)
                                                    @if(!in_array($k, ['name', 'amount', 'breakdown']))
                                                        <span class="badge badge-secondary mb-1">{{ str_replace('_', ' ', Str::title($k)) }}: {{ is_scalar($v) ? $v : json_encode($v) }}</span>
                                                    @endif
                                                @endforeach
                                            </td>
                                        </tr>
                                        @elseif(!is_array($stat))
                                        <tr>
                                            <td>{{ str_replace('_', ' ', Str::title($key)) }}</td>
                                            <td>{{ is_numeric($stat) ? number_format($stat, 2) : $stat }}</td>
                                            <td>-</td>
                                        </tr>
                                        @endif
                                    @endforeach
                                @else
                                    <tr><td colspan="3" class="text-center text-muted">No Data</td></tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
