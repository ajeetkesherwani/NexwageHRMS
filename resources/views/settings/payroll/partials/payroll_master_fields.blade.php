@php
    $suffix = $suffix ?? '';
    $idPrefix = $idPrefix ?? '';
@endphp
<div class="col-md-2">
    <select name="payment_frequency{{ $suffix }}" id="{{ $idPrefix }}payment_frequency{{ $suffix }}" class="form-control" title="{{ __('Payment frequency') }}">
        <option value="monthly">{{ __('Monthly') }}</option>
        <option value="quarterly">{{ __('Quarterly') }}</option>
        <option value="half_yearly">{{ __('Half yearly') }}</option>
        <option value="annual">{{ __('Annual') }}</option>
        <option value="one_time">{{ __('One time') }}</option>
    </select>
    <small class="text-muted d-block">{{ __('Frequency / duration') }}</small>
</div>
<div class="col-md-2">
    <select name="calculation_type{{ $suffix }}" id="{{ $idPrefix }}calculation_type{{ $suffix }}" class="form-control selectpicker js-calc-type">
        <option value="fixed">{{ __('Fixed amount') }}</option>
        <option value="percentage">{{ __('Percentage') }}</option>
        <option value="per_unit">{{ __('Per unit (meal/day/km)') }}</option>
    </select>
    <small class="text-muted d-block">{{ __('Calculation') }}</small>
</div>
<div class="col-md-2 calc-base-field" style="display:none;">
    <input type="text" name="calculation_base{{ $suffix }}" id="{{ $idPrefix }}calculation_base{{ $suffix }}" class="form-control" placeholder="{{ __('Base code e.g. BASIC') }}">
    <small class="text-muted d-block">{{ __('% of component') }}</small>
</div>
<div class="col-md-2 calc-unit-field" style="display:none;">
    <select name="unit_type{{ $suffix }}" id="{{ $idPrefix }}unit_type{{ $suffix }}" class="form-control">
        <option value="none">{{ __('Unit') }}</option>
        <option value="per_meal">{{ __('Per meal') }}</option>
        <option value="per_day">{{ __('Per day') }}</option>
        <option value="per_km">{{ __('Per KM') }}</option>
        <option value="per_unit">{{ __('Per unit') }}</option>
    </select>
</div>
<div class="col-md-2 calc-unit-field" style="display:none;">
    <input type="number" step="0.01" min="0" name="unit_rate{{ $suffix }}" id="{{ $idPrefix }}unit_rate{{ $suffix }}" class="form-control" placeholder="{{ __('Rate per unit') }}">
    <small class="text-muted d-block">{{ __('e.g. ₹50/meal') }}</small>
</div>
<div class="col-md-2 calc-unit-field" style="display:none;">
    <input type="number" step="0.01" min="0" name="units_per_period{{ $suffix }}" id="{{ $idPrefix }}units_per_period{{ $suffix }}" class="form-control" placeholder="{{ __('Units / period') }}">
    <small class="text-muted d-block">{{ __('e.g. 22 meals/month') }}</small>
</div>
<div class="col-md-2 calc-fixed-field">
    <input type="number" step="0.01" min="0" name="default_value{{ $suffix }}" id="{{ $idPrefix }}default_value{{ $suffix }}" class="form-control" placeholder="{{ __('Default monthly') }}">
    <small class="text-muted d-block js-default-hint">{{ __('Amount in ₹') }}</small>
</div>
<div class="col-md-2">
    <input type="number" step="0.01" min="0" name="exempt_limit{{ $suffix }}" id="{{ $idPrefix }}exempt_limit{{ $suffix }}" class="form-control" placeholder="{{ __('Exempt limit') }}">
    <small class="text-muted d-block">{{ __('Tax exempt cap (optional)') }}</small>
</div>

