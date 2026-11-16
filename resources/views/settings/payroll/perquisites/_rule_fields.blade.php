@php
    $field = $field ?? 'meta';
    $idPrefix = $idPrefix ?? 'perq_rule_';
@endphp
{{-- "As per IT rule chart" settings. These are defaults; they can be changed per employee during allocation. --}}
<div class="row px-3 mb-2 perq-field perq-rule perq-rule-accommodation" style="display:none;">
    <div class="col-md-12"><small class="text-muted">{{ __('Rent Free Accommodation — defaults (can be changed per employee during allocation)') }}</small></div>
    <div class="col-md-4">
        <label class="mb-0 small">{{ __('Accommodation type') }}</label>
        <select name="{{ $field }}[accommodation_type]" id="{{ $idPrefix }}accommodation_type" class="form-control">
            <option value="employer_owned">{{ __('Owned by employer') }}</option>
            <option value="leased">{{ __('Taken on lease / rent by employer') }}</option>
            <option value="hotel">{{ __('Hotel (15 days and above)') }}</option>
            <option value="central_govt">{{ __('Provided by Central Government') }}</option>
        </select>
    </div>
    <div class="col-md-4">
        <label class="mb-0 small">{{ __('City population (2011 Census)') }}</label>
        <select name="{{ $field }}[city_population]" id="{{ $idPrefix }}city_population" class="form-control">
            <option value="above_40_lakh">{{ __('Above 40 lakh — 10% of salary') }}</option>
            <option value="15_to_40_lakh">{{ __('15 lakh to 40 lakh — 7.5% of salary') }}</option>
            <option value="upto_15_lakh">{{ __('Up to 15 lakh — 5% of salary') }}</option>
        </select>
    </div>
</div>
<div class="row px-3 mb-2 perq-field perq-rule perq-rule-vehicle" style="display:none;">
    <div class="col-md-12"><small class="text-muted">{{ __('Vehicle — defaults (can be changed per employee during allocation)') }}</small></div>
    <div class="col-md-2">
        <label class="mb-0 small">{{ __('Engine capacity') }}</label>
        <select name="{{ $field }}[engine_capacity]" id="{{ $idPrefix }}engine_capacity" class="form-control">
            <option value="upto_1600">{{ __('Up to 1.6 litre') }}</option>
            <option value="above_1600">{{ __('Above 1.6 litre') }}</option>
        </select>
    </div>
    <div class="col-md-2">
        <label class="mb-0 small">{{ __('Car owned by') }}</label>
        <select name="{{ $field }}[owned_by]" id="{{ $idPrefix }}owned_by" class="form-control">
            <option value="employer">{{ __('Employer (owned / hired)') }}</option>
            <option value="employee">{{ __('Employee') }}</option>
        </select>
    </div>
    <div class="col-md-2">
        <label class="mb-0 small">{{ __('Driver provided') }}</label>
        <select name="{{ $field }}[driver_provided]" id="{{ $idPrefix }}driver_provided" class="form-control">
            <option value="0">{{ __('No') }}</option>
            <option value="1">{{ __('Yes') }}</option>
        </select>
    </div>
    <div class="col-md-3">
        <label class="mb-0 small">{{ __('Used for') }}</label>
        <select name="{{ $field }}[usage]" id="{{ $idPrefix }}usage" class="form-control">
            <option value="both">{{ __('Both official and personal') }}</option>
            <option value="official">{{ __('Only official duties') }}</option>
            <option value="personal">{{ __('Only personal use') }}</option>
            <option value="other_conveyance">{{ __('Other conveyance owned by employee') }}</option>
        </select>
    </div>
    <div class="col-md-3">
        <label class="mb-0 small">{{ __('Running expense') }}</label>
        <select name="{{ $field }}[expense_borne_by]" id="{{ $idPrefix }}expense_borne_by" class="form-control">
            <option value="employer">{{ __('Reimbursed / paid by employer') }}</option>
            <option value="employee">{{ __('Met directly by employee') }}</option>
        </select>
    </div>
</div>
