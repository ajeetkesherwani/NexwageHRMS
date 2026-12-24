@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0">{{ __('Company Settings (UP Payslip Generator)') }}</h4>
            <a href="{{ route('up_payslip.index') }}" class="btn btn-sm btn-light">{{ __('Back') }}</a>
        </div>
        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        <div class="card"><div class="card-body">
            <form method="POST" action="{{ route('up_payslip.settings.save') }}" enctype="multipart/form-data">
                @csrf
                <div class="row">
                    <div class="col-md-4 form-group"><label>{{ __('Company Name') }} *</label><input name="name" class="form-control" value="{{ $company->name }}" required></div>
                    <div class="col-md-4 form-group"><label>{{ __('PF Code') }}</label><input name="pf_code" class="form-control" value="{{ $company->pf_code }}"></div>
                    <div class="col-md-4 form-group"><label>{{ __('ESI Code') }}</label><input name="esi_code" class="form-control" value="{{ $company->esi_code }}"></div>
                    <div class="col-md-6 form-group"><label>{{ __('Address') }}</label><textarea name="address" class="form-control" rows="2">{{ $company->address }}</textarea></div>
                    <div class="col-md-3 form-group"><label>{{ __('State') }}</label>
                        <select name="state" class="form-control">
                            @foreach ($states as $st)<option value="{{ $st }}" @selected($company->state === $st)>{{ $st }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-3 form-group"><label>{{ __('Statutory Form') }}</label>
                        <select name="form_type" class="form-control">
                            <option value="Form IX (Uttar Pradesh)" @selected($company->form_type === 'Form IX (Uttar Pradesh)')>Form IX (Uttar Pradesh)</option>
                            <option value="Form V (Central)" @selected($company->form_type === 'Form V (Central)')>Form V (Central)</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group"><label>{{ __('Logo') }}</label><input type="file" name="logo" class="form-control" accept=".png,.jpg,.jpeg"></div>
                    <div class="col-md-4 form-group d-flex align-items-end">
                        <div class="form-check mb-2">
                            <input type="checkbox" class="form-check-input" id="pfActualCo" name="pf_on_actual_wages" value="1" @checked($company->pf_on_actual_wages)>
                            <label class="form-check-label" for="pfActualCo">{{ __('Contribute PF on Actual Wages (Default)') }}</label>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">{{ __('Save Settings') }}</button>
            </form>
        </div></div>
    </div>
</section>
@endsection
