@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid">
        <div class="card">
            <div class="card-header">
                <h4>Edit Payroll Record: {{ $record->employee->first_name }} {{ $record->employee->last_name }} ({{ $record->month_year }})</h4>
            </div>
            <div class="card-body">
                <form action="{{ route('payroll.automated-report.update', $record->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Basic Salary</label>
                            <input type="number" step="0.01" name="basic_salary" class="form-control" value="{{ old('basic_salary', $record->basic_salary) }}" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>HRA</label>
                            <input type="number" step="0.01" name="hra" class="form-control" value="{{ old('hra', $record->hra) }}" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Gross Earnings</label>
                            <input type="number" step="0.01" name="gross_earnings" class="form-control" value="{{ old('gross_earnings', $record->gross_earnings) }}" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Net Salary</label>
                            <input type="number" step="0.01" name="net_salary" class="form-control" value="{{ old('net_salary', $record->net_salary) }}" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>PF Employee</label>
                            <input type="number" step="0.01" name="pf_employee" class="form-control" value="{{ old('pf_employee', $record->pf_employee) }}" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>ESI Employee</label>
                            <input type="number" step="0.01" name="esi_employee" class="form-control" value="{{ old('esi_employee', $record->esi_employee) }}" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Professional Tax</label>
                            <input type="number" step="0.01" name="professional_tax" class="form-control" value="{{ old('professional_tax', $record->professional_tax) }}" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>TDS</label>
                            <input type="number" step="0.01" name="tds" class="form-control" value="{{ old('tds', $record->tds) }}" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Total Deductions</label>
                            <input type="number" step="0.01" name="total_deductions" class="form-control" value="{{ old('total_deductions', $record->total_deductions) }}" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>LOP Days</label>
                            <input type="number" step="0.01" name="lop_days" class="form-control" value="{{ old('lop_days', $record->lop_days) }}" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <option value="draft" {{ $record->status == 'draft' ? 'selected' : '' }}>Draft</option>
                                <option value="reviewed" {{ $record->status == 'reviewed' ? 'selected' : '' }}>Reviewed</option>
                                <option value="declared" {{ $record->status == 'declared' ? 'selected' : '' }}>Declared</option>
                                <option value="rejected" {{ $record->status == 'rejected' ? 'selected' : '' }}>Rejected</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mt-3">
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                            <a href="{{ route('payroll.automated-report.index') }}" class="btn btn-secondary">Cancel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
