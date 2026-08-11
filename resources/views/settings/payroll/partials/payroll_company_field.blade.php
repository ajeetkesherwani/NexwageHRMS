@php
    use App\Models\Company;
    // use App\Services\Payroll\PayrollOrganizationScope;
    // $payrollMasterCompanyId = PayrollOrganizationScope::masterCompanyId();
    // dd($payrollMasterCompanyId);
    // $payrollAllCompanyNames = PayrollOrganizationScope::tenantBranchNames();
    // $fieldName = $fieldName ?? 'company_id';
    $logged_user = auth()->user();
    if ($logged_user->company_id) {
        $companies = Company::where('id', $logged_user->company_id)->where('is_active', 1)->select('id', 'company_name')->get();
    } else {
        $companies = Company::where('user_id', $logged_user->id)->select('id', 'company_name')->get();

    }
@endphp
@if ($companies)
    <select name="company_id" id="company_id" class="form-control">
        <option value="" selected disabled>{{ __('Select Company') }}</option>
        @foreach ($companies as $company)
            <option value="{{ $company->id }}">{{ $company->company_name }}</option>
        @endforeach
    </select>
@else
    <div class="text-danger small">{{ __('No company found for your account.') }}</div>
@endif