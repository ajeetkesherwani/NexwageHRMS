@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h4 class="mb-0">{{ __('UP Payslip Generator') }} — {{ $company->name }}</h4>
            <div>
                <a href="{{ route('up_payslip.settings') }}" class="btn btn-sm btn-outline-secondary">{{ __('Company Settings') }}</a>
                <a href="{{ route('up_payslip.employees') }}" class="btn btn-sm btn-outline-secondary">{{ __('Employee Master') }}</a>
                <a href="{{ route('up_payslip.sample') }}" class="btn btn-sm btn-info">{{ __('Download Sample CSV') }}</a>
                <a href="{{ route('up_payslip.bulk_zip', ['wage_period' => $wagePeriod]) }}" class="btn btn-sm btn-success">{{ __('Download Bulk ZIP') }}</a>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif

        <div class="row">
            <div class="col-md-7">
                <div class="card mb-3">
                    <div class="card-header">{{ __('Single Monthly Entry') }}</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('up_payslip.entry.store') }}">
                            @csrf
                            <div class="row">
                                <div class="col-md-4 form-group"><label>{{ __('Employee') }} *</label>
                                    <select name="employee_id" class="form-control" required>
                                        <option value="">-- {{ __('Select') }} --</option>
                                        @foreach ($employees as $emp)
                                            <option value="{{ $emp->id }}">{{ $emp->employee_code }} - {{ $emp->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 form-group"><label>{{ __('Wage Period (YYYY-MM)') }} *</label>
                                    <input type="month" name="wage_period" class="form-control" value="{{ $wagePeriod }}" required>
                                </div>
                                <div class="col-md-4 form-group"><label>{{ __('Pay Date') }} *</label>
                                    <input type="date" name="pay_date" class="form-control" value="{{ now()->endOfMonth()->toDateString() }}" required>
                                </div>
                                <div class="col-md-3 form-group"><label>{{ __('Days in Month') }}</label><input type="number" name="days_in_month" class="form-control" value="30" required></div>
                                <div class="col-md-3 form-group"><label>{{ __('Paid Days') }}</label><input type="number" step="0.5" name="paid_days" class="form-control" value="30" required></div>
                                <div class="col-md-3 form-group"><label>{{ __('LOP Days') }}</label><input type="number" step="0.5" name="lop_days" class="form-control" value="0"></div>
                                <div class="col-md-3 form-group"><label>{{ __('OT Hours') }}</label><input type="number" step="0.25" name="overtime_hours" class="form-control" value="0"></div>

                                <div class="col-md-3 form-group"><label>{{ __('Basic') }} *</label><input type="number" step="0.01" name="basic" class="form-control" value="20000" required></div>
                                <div class="col-md-3 form-group"><label>{{ __('DA') }}</label><input type="number" step="0.01" name="da" class="form-control" value="0"></div>
                                <div class="col-md-3 form-group"><label>{{ __('HRA') }}</label><input type="number" step="0.01" name="hra" class="form-control" value="8000"></div>
                                <div class="col-md-3 form-group"><label>{{ __('Conveyance') }}</label><input type="number" step="0.01" name="conveyance" class="form-control" value="0"></div>
                                <div class="col-md-3 form-group"><label>{{ __('Special Allow.') }}</label><input type="number" step="0.01" name="special_allowance" class="form-control" value="2000"></div>
                                <div class="col-md-3 form-group"><label>{{ __('OT Amount') }}</label><input type="number" step="0.01" name="overtime_amount" class="form-control" value="0"></div>
                                <div class="col-md-3 form-group"><label>{{ __('Bonus') }}</label><input type="number" step="0.01" name="bonus" class="form-control" value="0"></div>
                                <div class="col-md-3 form-group"><label>{{ __('Arrears') }}</label><input type="number" step="0.01" name="arrears" class="form-control" value="0"></div>
                                <div class="col-md-3 form-group"><label>{{ __('Reimbursements') }}</label><input type="number" step="0.01" name="reimbursements" class="form-control" value="0"></div>
                                <div class="col-md-3 form-group"><label>{{ __('VPF') }}</label><input type="number" step="0.01" name="vpf" class="form-control" value="0"></div>
                                <div class="col-md-3 form-group"><label>{{ __('TDS (Manual)') }}</label><input type="number" step="0.01" name="tds" class="form-control" value="0"></div>
                                <div class="col-md-3 form-group"><label>{{ __('LWF') }}</label><input type="number" step="0.01" name="labour_welfare_fund" class="form-control" value="0"></div>
                                <div class="col-md-4 form-group"><label>{{ __('Loan / Advance') }}</label><input type="number" step="0.01" name="loan_advance" class="form-control" value="0"></div>
                                <div class="col-md-4 form-group"><label>{{ __('Other Deductions') }}</label><input type="number" step="0.01" name="other_deductions" class="form-control" value="0"></div>
                                <div class="col-md-4 form-group d-flex align-items-end">
                                    <div class="form-check mb-2">
                                        <input type="checkbox" class="form-check-input" id="sigCheck" name="show_signature_block" value="1">
                                        <label class="form-check-label" for="sigCheck">{{ __('Show Signature Block') }}</label>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">{{ __('Generate Payslip') }}</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="card mb-3">
                    <div class="card-header">{{ __('Bulk Upload (Excel / CSV)') }}</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('up_payslip.bulk_upload') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="form-group">
                                <label>{{ __('Upload CSV / XLSX / XLS') }}</label>
                                <input type="file" name="file" class="form-control" accept=".csv,.xlsx,.xls" required>
                            </div>
                            <button type="submit" class="btn btn-success">{{ __('Upload & Generate') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>{{ __('Generated Payslips for') }} {{ $wagePeriod }}</span>
                <form method="GET" action="{{ route('up_payslip.index') }}" class="form-inline">
                    <input type="month" name="wage_period" class="form-control form-control-sm mr-2" value="{{ $wagePeriod }}">
                    <button type="submit" class="btn btn-sm btn-outline-primary">{{ __('Filter') }}</button>
                </form>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-sm">
                    <thead>
                        <tr>
                            <th>{{ __('Emp Code') }}</th>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Code Wages') }}</th>
                            <th>{{ __('Gross') }}</th>
                            <th>{{ __('PF (Emp)') }}</th>
                            <th>{{ __('ESI (Emp)') }}</th>
                            <th>{{ __('Deductions') }}</th>
                            <th>{{ __('Net Pay') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($entries as $item)
                            <tr>
                                <td>{{ $item->employee->employee_code }}</td>
                                <td>{{ $item->employee->name }}</td>
                                <td>{{ number_format((float) $item->code_wages, 2) }}</td>
                                <td>{{ number_format((float) $item->gross_earnings, 2) }}</td>
                                <td>{{ number_format((float) $item->pf_employee, 2) }}</td>
                                <td>{{ number_format((float) $item->esi_employee, 2) }}</td>
                                <td>{{ number_format((float) $item->total_deductions, 2) }}</td>
                                <td><strong>{{ number_format((float) $item->net_pay, 2) }}</strong></td>
                                <td>
                                    <a href="{{ route('up_payslip.preview', $item->id) }}" class="btn btn-xs btn-info">{{ __('Preview') }}</a>
                                    <a href="{{ route('up_payslip.pdf', $item->id) }}" class="btn btn-xs btn-primary">{{ __('PDF') }}</a>
                                    <form method="POST" action="{{ route('up_payslip.entry.regenerate', $item->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-warning">{{ __('Regenerate') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('up_payslip.entry.delete', $item->id) }}" class="d-inline" onsubmit="return confirm('{{ __('Delete this payslip?') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-danger">{{ __('Delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted">{{ __('No payslips generated for this period yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection
