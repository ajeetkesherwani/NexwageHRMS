@php
    $pfEnabled = $pfEnabled ?? true;
    $esiEnabled = $esiEnabled ?? true;
    $pfWageBasis = $pfWageBasis ?? 'statutory_ceiling';
    $pfDeductLop = $pfDeductLop ?? false;
    $esiDeductLop = $esiDeductLop ?? false;
    $esiDeductAboveCeiling = $esiDeductAboveCeiling ?? false;
    $indianStates = $indianStates ?? collect();
@endphp

<div class="col-md-12">
    <hr>
    <h5>{{ __('Statutory/Payroll Information') }}</h5>
</div>

<div class="col-md-4 form-group">
    <div class="custom-control custom-checkbox">
        <input type="hidden" name="pf_enabled" value="0">
        <input type="checkbox" class="custom-control-input" name="pf_enabled" id="pf_enabled" value="1"
            {{ $pfEnabled ? 'checked' : '' }}>
        <label class="custom-control-label text-bold" for="pf_enabled">{{ __('PF Enabled') }}</label>
    </div>
    <small class="text-muted">{{ __('12% of PF wages. UAN required when enabled.') }}</small>
</div>

<div class="col-md-4 form-group pf-wage-basis-wrap">
    <label class="text-bold">{{ __('PF deduction on') }}</label>
    <select name="pf_wage_basis" id="pf_wage_basis" class="selectpicker form-control"
        title="{{ __('Select PF wage basis...') }}">
        <option value="statutory_ceiling" {{ $pfWageBasis === 'statutory_ceiling' ? 'selected' : '' }}>
            {{ __('Statutory ceiling (₹15,000 wage — max ₹1,800/month)') }}
        </option>
        <option value="actual_wages" {{ $pfWageBasis === 'actual_wages' ? 'selected' : '' }}>
            {{ __('Actual PF wages (12% of full PF-applicable salary)') }}
        </option>
    </select>
    <small class="text-muted">{{ __('For salary above ₹15,000, choose whether PF is on ceiling or full wages.') }}</small>
</div>

<div class="col-md-4 form-group">
    <div class="custom-control custom-checkbox">
        <input type="hidden" name="pf_deduct_lop" value="0">
        <input type="checkbox" class="custom-control-input" name="pf_deduct_lop" id="pf_deduct_lop" value="1"
            {{ $pfDeductLop ? 'checked' : '' }}>
        <label class="custom-control-label text-bold" for="pf_deduct_lop">{{ __('Reduce PF for LOP/LWP') }}</label>
    </div>
    <small class="text-muted">{{ __('When enabled: PF × paid days ÷ calendar days in month.') }}</small>
</div>

<div class="col-md-4 form-group">
    <div class="custom-control custom-checkbox">
        <input type="hidden" name="esi_enabled" value="0">
        <input type="checkbox" class="custom-control-input" name="esi_enabled" id="esi_enabled" value="1"
            {{ $esiEnabled ? 'checked' : '' }}>
        <label class="custom-control-label text-bold" for="esi_enabled">{{ __('ESI Enabled') }}</label>
    </div>
    <small class="text-muted">{{ __('0.75% when gross ≤ ₹21,000 or in ESI contribution period.') }}</small>
</div>

<div class="col-md-4 form-group">
    <div class="custom-control custom-checkbox">
        <input type="hidden" name="esi_deduct_lop" value="0">
        <input type="checkbox" class="custom-control-input" name="esi_deduct_lop" id="esi_deduct_lop" value="1"
            {{ $esiDeductLop ? 'checked' : '' }}>
        <label class="custom-control-label text-bold" for="esi_deduct_lop">{{ __('Reduce ESI for LOP/LWP') }}</label>
    </div>
    <small class="text-muted">{{ __('When enabled: ESI × paid days ÷ calendar days in month.') }}</small>
</div>

<div class="col-md-4 form-group">
    <div class="custom-control custom-checkbox">
        <input type="hidden" name="esi_deduct_above_ceiling" value="0">
        <input type="checkbox" class="custom-control-input" name="esi_deduct_above_ceiling" id="esi_deduct_above_ceiling" value="1"
            {{ $esiDeductAboveCeiling ? 'checked' : '' }}>
        <label class="custom-control-label text-bold" for="esi_deduct_above_ceiling">{{ __('Deduct ESI above ceiling') }}</label>
    </div>
    <small class="text-muted">{{ __('Deduct ESI even if gross wage > ₹21,000.') }}</small>
</div>

<div class="col-md-4 form-group">
    <label class="text-bold">{{ __('ESIC Number') }}</label>
    <input type="text" name="esic_number" id="esic_number" placeholder="{{ __('ESIC Number') }}"
        class="form-control" value="{{ $esicNumber ?? '' }}">
</div>

<div class="col-md-4 form-group">
    <label class="text-bold">{{ __('PF Number') }}</label>
    <input type="text" name="pf_number" id="pf_number" placeholder="{{ __('PF Number') }}"
        class="form-control" value="{{ $pfNumber ?? '' }}">
</div>

<div class="col-md-4 form-group">
    <label class="text-bold">{{ __('UAN Number') }} <span class="text-danger pf-uan-required" style="{{ $pfEnabled ? '' : 'display:none' }}">*</span></label>
    <input type="text" name="uan_number" id="uan_number" placeholder="{{ __('12-digit UAN') }}"
        class="form-control" maxlength="12" value="{{ $uanNumber ?? '' }}">
</div>

<div class="col-md-4 form-group">
    <label class="text-bold">{{ __('PAN Number') }}</label>
    <input type="text" name="pan_number" id="pan_number" placeholder="{{ __('PAN Number') }}"
        class="form-control" value="{{ $panNumber ?? '' }}">
</div>

<div class="col-md-4 form-group">
    <label class="text-bold">{{ __('Aadhaar Number') }}</label>
    <input type="text" name="aadhaar_number" id="aadhaar_number" placeholder="{{ __('Aadhaar Number') }}"
        class="form-control" value="{{ $aadhaarNumber ?? '' }}">
</div>

<div class="col-md-4 form-group">
    <label class="text-bold">{{ __('Tax Regime') }} <span class="text-danger">*</span></label>
    <select name="tax_regime" id="tax_regime" required class="selectpicker form-control"
        title="{{ __('Select Tax Regime...') }}">
        <option value="new" {{ ($taxRegime ?? 'new') === 'new' ? 'selected' : '' }}>{{ __('New') }}</option>
        <option value="old" {{ ($taxRegime ?? '') === 'old' ? 'selected' : '' }}>{{ __('Old') }}</option>
    </select>
</div>

<div class="col-md-4 form-group">
    <label class="text-bold">{{ __('HRA city type (rent accommodation)') }}</label>
    <select name="hra_residence_city_type" id="hra_residence_city_type" class="selectpicker form-control"
        title="{{ __('Select...') }}">
        <option value="non_metro" {{ ($hraCityType ?? 'non_metro') === 'non_metro' ? 'selected' : '' }}>
            {{ __('Non-metro city (40% of basic for HRA suggestion)') }}
        </option>
        <option value="metro" {{ ($hraCityType ?? '') === 'metro' ? 'selected' : '' }}>
            {{ __('Metro city (50% of basic for HRA suggestion)') }}
        </option>
    </select>
</div>

<div class="col-md-6 form-group">
    <div class="custom-control custom-checkbox mb-2">
        <input type="hidden" name="is_pt_applicable" value="0">
        <input type="checkbox" class="custom-control-input" name="is_pt_applicable" id="is_pt_applicable" value="1"
            {{ ($isPtApplicable ?? true) ? 'checked' : '' }}>
        <label class="custom-control-label text-bold" for="is_pt_applicable">{{ __('Professional Tax (PT) Applicable') }}</label>
    </div>

    <label class="text-bold">{{ __('Professional Tax State') }}</label>
    <select name="professional_tax_state" id="professional_tax_state" class="selectpicker form-control"
        data-live-search="true" title="{{ __('Select state for PT...') }}">
        <option value="">{{ __('Auto from address state') }}</option>
        @foreach ($indianStates as $state)
            <option value="{{ $state->name }}" {{ ($professionalTaxState ?? '') === $state->name ? 'selected' : '' }}>
                {{ $state->name }}
            </option>
        @endforeach
    </select>
    <small class="text-muted">{{ __('Leave blank to use employee address / work location state during payroll.') }}</small>
</div>
