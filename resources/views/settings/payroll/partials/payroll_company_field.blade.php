@php
    use App\Services\Payroll\PayrollOrganizationScope;
    $payrollMasterCompanyId = PayrollOrganizationScope::masterCompanyId();
    $payrollMasterCompanyName = PayrollOrganizationScope::masterCompanyLabel();
    $fieldName = $fieldName ?? 'company_id';
@endphp
@if ($payrollMasterCompanyId)
    <input type="hidden" name="{{ $fieldName }}" value="{{ $payrollMasterCompanyId }}">
    <div class="form-control-plaintext border rounded px-2 py-1 bg-light payroll-company-name">
        <strong>{{ $payrollMasterCompanyName }}</strong>
    </div>
@else
    <div class="text-danger small">{{ __('No company found for your account.') }}</div>
@endif
