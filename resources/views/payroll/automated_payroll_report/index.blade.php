@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4>Automated Payroll Report</h4>
                <div>
                    <a href="{{ route('payroll.automated-report.export-esi') }}" class="btn btn-primary"><i class="fa fa-download"></i> ESI Report</a>
                    <a href="{{ route('payroll.automated-report.export-pf') }}" class="btn btn-primary"><i class="fa fa-download"></i> PF Report</a>
                    <a href="{{ route('payroll.automated-report.export-tds') }}" class="btn btn-primary"><i class="fa fa-download"></i> TDS Report</a>
                    <a href="{{ route('payroll.automated-report.export-all') }}" class="btn btn-primary"><i class="fa fa-download"></i> All Details Report</a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Company</th>
                                <th>Month/Year</th>
                                <th>Basic Salary</th>
                                <th>Gross Earnings</th>
                                <th>Total Deductions</th>
                                <th>Net Salary</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($records as $record)
                            <tr>
                                <td>{{ $record->employee->first_name }} {{ $record->employee->last_name }}</td>
                                <td>{{ $record->company->company_name ?? '' }}</td>
                                <td>{{ $record->month_year }}</td>
                                <td>{{ number_format($record->basic_salary, 2) }}</td>
                                <td>{{ number_format($record->gross_earnings, 2) }}</td>
                                <td>{{ number_format($record->total_deductions, 2) }}</td>
                                <td>{{ number_format($record->net_salary, 2) }}</td>
                                <td><span class="badge badge-info">{{ ucfirst($record->status) }}</span></td>
                                <td>
                                    <a href="{{ route('payroll.automated-report.show', $record->id) }}" class="btn btn-sm btn-info" title="View"><i class="dripicons-preview"></i></a>
                                    <a href="{{ route('payroll.automated-report.edit', $record->id) }}" class="btn btn-sm btn-primary" title="Edit"><i class="dripicons-pencil"></i></a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $records->links() }}
            </div>
        </div>
    </div>
</section>
@endsection
