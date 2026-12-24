@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0">{{ __('Employee Master (UP Payslip)') }}</h4>
            <a href="{{ route('up_payslip.index') }}" class="btn btn-sm btn-light">{{ __('Back') }}</a>
        </div>
        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        <div class="card mb-3"><div class="card-body">
            <form method="POST" action="{{ route('up_payslip.employees.save') }}">
                @csrf
                <div class="row">
                    <div class="col-md-2 form-group"><label>{{ __('Employee ID') }} *</label><input name="employee_code" class="form-control" required></div>
                    <div class="col-md-3 form-group"><label>{{ __('Name') }} *</label><input name="name" class="form-control" required></div>
                    <div class="col-md-3 form-group"><label>{{ __('Father/Spouse Name') }}</label><input name="father_spouse_name" class="form-control"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Designation') }}</label><input name="designation" class="form-control"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Department') }}</label><input name="department" class="form-control"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Date of Joining') }}</label><input type="date" name="date_of_joining" class="form-control"></div>
                    <div class="col-md-2 form-group"><label>{{ __('PAN') }}</label><input name="pan" class="form-control"></div>
                    <div class="col-md-2 form-group"><label>{{ __('UAN') }}</label><input name="uan" class="form-control"></div>
                    <div class="col-md-2 form-group"><label>{{ __('PF No.') }}</label><input name="pf_number" class="form-control"></div>
                    <div class="col-md-2 form-group"><label>{{ __('ESI No.') }}</label><input name="esi_number" class="form-control"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Bank Name') }}</label><input name="bank_name" class="form-control"></div>
                    <div class="col-md-3 form-group"><label>{{ __('Account Number') }}</label><input name="account_number" class="form-control"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Basic Rate') }}</label><input type="number" step="0.01" name="basic_rate" class="form-control" value="20000"></div>
                    <div class="col-md-2 form-group"><label>{{ __('HRA Rate') }}</label><input type="number" step="0.01" name="hra_rate" class="form-control" value="8000"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Special Rate') }}</label><input type="number" step="0.01" name="special_allowance_rate" class="form-control" value="2000"></div>
                    <div class="col-md-3 form-group d-flex align-items-end">
                        <div>
                            <div class="form-check"><input type="checkbox" name="is_eps_eligible" value="1" checked class="form-check-input" id="eps"><label for="eps" class="form-check-label">{{ __('EPS Eligible') }}</label></div>
                            <div class="form-check"><input type="checkbox" name="is_disabled" value="1" class="form-check-input" id="dis"><label for="dis" class="form-check-label">{{ __('Person with Disability') }}</label></div>
                            <div class="form-check"><input type="checkbox" name="pf_on_actual_wages" value="1" class="form-check-input" id="act"><label for="act" class="form-check-label">{{ __('PF on Actual Wages') }}</label></div>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">{{ __('Save Employee') }}</button>
            </form>
        </div></div>

        <div class="card"><div class="card-body table-responsive">
            <table class="table table-bordered table-sm">
                <thead><tr><th>ID</th><th>Name</th><th>Designation</th><th>PAN</th><th>UAN</th><th>Bank A/C</th><th>EPS</th><th>Disabled</th><th>Action</th></tr></thead>
                <tbody>
                    @foreach ($employees as $emp)
                        <tr>
                            <td>{{ $emp->employee_code }}</td>
                            <td>{{ $emp->name }}</td>
                            <td>{{ $emp->designation }}</td>
                            <td>{{ $emp->maskedPan() }}</td>
                            <td>{{ $emp->uan }}</td>
                            <td>{{ $emp->maskedAccount() }}</td>
                            <td>{{ $emp->is_eps_eligible ? 'Yes' : 'No' }}</td>
                            <td>{{ $emp->is_disabled ? 'Yes' : 'No' }}</td>
                            <td>
                                <form method="POST" action="{{ route('up_payslip.employees.delete', $emp->id) }}">@csrf
                                    <button type="submit" class="btn btn-xs btn-danger">{{ __('Delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div></div>
    </div>
</section>
@endsection
