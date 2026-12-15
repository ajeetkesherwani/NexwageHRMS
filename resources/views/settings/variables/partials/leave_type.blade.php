<div class="container-fluid">
    <div class="card mb-0">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="card-title mb-0">{{ __('Add Leave Type') }}</h3>
                <button type="button" id="sync_leave_balances_btn" class="btn btn-sm btn-outline-success">
                    <i class="fa fa-refresh"></i> {{ __('Sync Leave Balances') }}
                </button>
            </div>
            <form method="post" id="leave_type_form" class="form-horizontal" novalidate>
                @csrf
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label for="leave_company_id">{{ trans('file.Company') }}</label>
                        <x-company-dropdown name="company_id" id="leave_company_id" />
                    </div>
                    <div class="col-md-3 form-group">
                        <label for="leave_type">{{ __('Leave Name') }} *</label>
                        <input type="text" name="leave_type" id="leave_type" class="form-control"
                            placeholder="{{ __('Leave Name') }}" value="{{ old('leave_type') }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label for="leave_code">{{ __('Leave Code') }}</label>
                        <input type="text" name="leave_code" id="leave_code" class="form-control"
                            placeholder="{{ __('Leave Code') }}" value="{{ old('leave_code') }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label for="year_type">{{ __('Year Type') }} *</label>
                        <select name="year_type" id="year_type" class="form-control selectpicker" required onchange="leaveTypeToggleYearTypeFields('create')">
                            <option value="financial" selected>{{ __('Financial Year') }}</option>
                            <option value="calendar">{{ __('Calendar Year') }}</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group" id="financial_year_start_month_wrapper">
                        <label for="financial_year_start_month">{{ __('Financial Year Start Month') }} *</label>
                        <select name="financial_year_start_month" id="financial_year_start_month" class="form-control selectpicker" data-live-search="true">
                            @foreach(range(1, 12) as $month)
                                <option value="{{ $month }}" {{ $month == 4 ? 'selected' : '' }}>
                                    {{ \Carbon\Carbon::create(null, $month, 1)->format('F') }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label for="allocation_frequency">{{ __('Allocation Frequency') }} *</label>
                        <select name="allocation_frequency" id="allocation_frequency" class="form-control selectpicker" data-live-search="false">
                            <option value="yearly" {{ old('allocation_frequency') == 'yearly' ? 'selected' : '' }}>{{ __('Yearly') }}</option>
                            <option value="quarterly" {{ old('allocation_frequency') == 'quarterly' ? 'selected' : '' }}>{{ __('Quarterly') }}</option>
                            <option value="monthly" {{ old('allocation_frequency') == 'monthly' ? 'selected' : '' }}>{{ __('Monthly') }}</option>
                            <option value="onboarding" {{ old('allocation_frequency') == 'onboarding' ? 'selected' : '' }}>{{ __('Onboarding') }}</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 form-group frequency_field" id="allocation_day_wrapper" style="display:none;">
                        <label for="allocation_day">{{ __('Allocation Day') }} (1-31) *</label>
                        <input type="number" min="1" max="31" name="allocation_day" id="allocation_day" class="form-control"
                            placeholder="{{ __('Allocation Day') }}" value="{{ old('allocation_day') }}">
                    </div>
                    <div class="col-md-3 form-group frequency_field" id="allocation_month_wrapper" style="display:none;">
                        <label for="allocation_month">{{ __('Allocation Month') }} (1-12) *</label>
                        <input type="number" min="1" max="12" name="allocation_month" id="allocation_month" class="form-control"
                            placeholder="{{ __('Allocation Month') }}" value="{{ old('allocation_month') }}">
                    </div>
                    <div class="col-md-3 form-group frequency_field" id="allocation_offset_wrapper" style="display:none;">
                        <label for="allocation_offset_days">{{ __('Days After Quarter Start') }} *</label>
                        <input type="number" min="0" max="30" name="allocation_offset_days" id="allocation_offset_days" class="form-control"
                            placeholder="{{ __('Offset Days') }}" value="{{ old('allocation_offset_days', 0) }}">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-2 form-group">
                        <label for="allocation_value">{{ __('Allocation Value') }} *</label>
                        <input type="number" step="0.5" name="allocation_value" id="allocation_value" class="form-control"
                            placeholder="{{ __('Allocation Value') }}" value="{{ old('allocation_value', 0) }}" required>
                    </div>
                    <div class="col-md-2 form-group">
                        <label for="pro_rata_applicable">{{ __('Pro Rata Applicable') }}</label>
                        <select name="pro_rata_applicable" id="pro_rata_applicable" class="form-control selectpicker">
                            <option value="0" {{ old('pro_rata_applicable') == '0' ? 'selected' : '' }}>{{ __('No') }}</option>
                            <option value="1" {{ old('pro_rata_applicable') == '1' ? 'selected' : '' }}>{{ __('Yes') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label for="allocated_day">{{ __('Leave Per Year') }}</label>
                        <input type="number" step="0.01" min="0" name="allocated_day" id="allocated_day" class="form-control"
                            placeholder="{{ __('Leave Per Year') }}" value="{{ old('allocated_day') }}">
                    </div>
                    <div class="col-md-2 form-group">
                        <label for="max_per_month">{{ __('Max Per Month') }}</label>
                        <input type="number" step="0.01" min="0" name="max_per_month" id="max_per_month" class="form-control"
                            placeholder="{{ __('Max Per Month') }}" value="{{ old('max_per_month') }}">
                    </div>
                    <div class="col-md-2 form-group">
                        <label for="max_consecutive_days">{{ __('Max Consecutive Days') }}</label>
                        <input type="number" min="1" name="max_consecutive_days" id="max_consecutive_days" class="form-control"
                            placeholder="{{ __('Max Consecutive Days') }}" value="{{ old('max_consecutive_days') }}">
                    </div>
                    <div class="col-md-2 form-group">
                        <label for="applicable_gender">{{ __('Applicable Gender') }}</label>
                        <select name="applicable_gender" id="applicable_gender" class="form-control selectpicker" data-live-search="false">
                            <option value="all" {{ old('applicable_gender', 'all') === 'all' ? 'selected' : '' }}>{{ __('All') }}</option>
                            <option value="male" {{ old('applicable_gender') === 'male' ? 'selected' : '' }}>{{ __('Male') }}</option>
                            <option value="female" {{ old('applicable_gender') === 'female' ? 'selected' : '' }}>{{ __('Female') }}</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 form-group">
                        <input type="hidden" name="is_accrual_based" value="0">
                        <div class="custom-control custom-checkbox mt-4">
                            <input type="checkbox" name="is_accrual_based" id="is_accrual_based" value="1" class="custom-control-input"
                                {{ old('is_accrual_based') ? 'checked' : '' }}>
                            <label class="custom-control-label" for="is_accrual_based">{{ __('Accrual Based') }}</label>
                        </div>
                    </div>
                    <div class="col-md-3 form-group">
                        <input type="hidden" name="carry_forward_allowed" value="0">
                        <div class="custom-control custom-checkbox mt-4">
                            <input type="checkbox" name="carry_forward_allowed" id="carry_forward_allowed" value="1" class="custom-control-input"
                                {{ old('carry_forward_allowed') ? 'checked' : '' }}>
                            <label class="custom-control-label" for="carry_forward_allowed">{{ __('Carry Forward Allowed') }}</label>
                        </div>
                    </div>
                    <div class="col-md-2 form-group">
                        <input type="hidden" name="is_paid" value="0">
                        <div class="custom-control custom-checkbox mt-4">
                            <input type="checkbox" name="is_paid" id="is_paid" value="1" class="custom-control-input"
                                {{ old('is_paid', 1) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="is_paid">{{ __('Paid Leave') }}</label>
                        </div>
                    </div>
                    <div class="col-md-2 form-group">
                        <input type="hidden" name="allow_exceed" value="0">
                        <div class="custom-control custom-checkbox mt-4">
                            <input type="checkbox" name="allow_exceed" id="allow_exceed" value="1" class="custom-control-input"
                                {{ old('allow_exceed') ? 'checked' : '' }}>
                            <label class="custom-control-label" for="allow_exceed">{{ __('Allow Exceed') }}</label>
                        </div>
                    </div>
                    <!-- <div class="col-md-2 form-group">
                        <input type="hidden" name="is_system_generated" value="0">
                        <div class="custom-control custom-checkbox mt-4">
                            <input type="checkbox" name="is_system_generated" id="is_system_generated" value="1" class="custom-control-input"
                                {{ old('is_system_generated') ? 'checked' : '' }}>
                            <label class="custom-control-label" for="is_system_generated">{{ __('System Generated') }}</label>
                        </div>
                    </div> -->
                </div>

                <div class="row">
                    <div class="col-md-3 form-group">
                        <input type="hidden" name="requires_approval" value="0">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" name="requires_approval" id="requires_approval" value="1" class="custom-control-input"
                                {{ old('requires_approval', 1) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="requires_approval">{{ __('Requires Approval') }}</label>
                        </div>
                    </div>
                    <div class="col-md-3 form-group">
                        <input type="hidden" name="allow_half_day" value="0">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" name="allow_half_day" id="allow_half_day" value="1" class="custom-control-input"
                                {{ old('allow_half_day', 1) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="allow_half_day">{{ __('Allow Half Day') }}</label>
                        </div>
                    </div>
                </div>

                <div class="row" id="accrual_per_month_wrapper" style="{{ old('is_accrual_based') ? '' : 'display: none;' }}">
                    <div class="col-md-4 form-group">
                        <label for="accrual_per_month">{{ __('Accrual Per Month') }}</label>
                        <input type="number" step="0.01" min="0" name="accrual_per_month" id="accrual_per_month" class="form-control"
                            placeholder="{{ __('Accrual Per Month') }}" value="{{ old('accrual_per_month') }}">
                    </div>
                </div>

                <div class="row" id="max_carry_forward_wrapper" style="{{ old('carry_forward_allowed') ? '' : 'display: none;' }}">
                    <div class="col-md-4 form-group">
                        <label for="max_carry_forward">{{ __('Max Carry Forward') }}</label>
                        <input type="number" step="0.01" min="0" name="max_carry_forward" id="max_carry_forward" class="form-control"
                            placeholder="{{ __('Max Carry Forward') }}" value="{{ old('max_carry_forward') }}">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 form-group mb-0">
                        <input type="submit" name="leave_type_submit" id="leave_type_submit" class="btn btn-success"
                            value="{{ trans('file.Save') }}">
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<span class="leave_result"></span>

<div class="table-responsive">
    <table id="leave_type-table" class="mt-0 table">
        <thead>
            <tr>
                <th>{{ __('Leave Name') }}</th>
                <th>{{ __('Leave Code') }}</th>
                <th>{{ __('Leave Per Year') }}</th>
                <th>{{ __('Max Per Month') }}</th>
                <th>{{ __('Paid') }}</th>
                <th>{{ __('Allow Exceed') }}</th>
                <th>{{ __('Branch') }}</th>
                <th class="not-exported">{{ trans('file.action') }}</th>
            </tr>
        </thead>
        <tfoot>
            <tr>
                <th>{{ __('Leave Name') }}</th>
                <th>{{ __('Leave Code') }}</th>
                <th>{{ __('Leave Per Year') }}</th>
                <th>{{ __('Max Per Month') }}</th>
                <th>{{ __('Paid') }}</th>
                <th>{{ __('Allow Exceed') }}</th>
                <th>{{ __('Branch') }}</th>
                <th></th>
            </tr>
        </tfoot>
    </table>
</div>

<div id="LeaveEditModal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 id="LeaveModalLabel" class="modal-title">{{ trans('file.Edit') }}</h5>
                <button type="button" data-dismiss="modal" id="leave_close" aria-label="Close" class="close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <span class="leave_result_edit"></span>

            <div class="modal-body">
                <form method="post" id="leave_type_form_edit" class="form-horizontal" enctype="multipart/form-data" novalidate>
                    @csrf
                    <input type="hidden" name="hidden_leave_id" id="hidden_leave_id">

                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label for="leave_company_id_edit">{{ trans('file.Company') }}</label>
                            <x-company-dropdown name="company_id_edit" id="leave_company_id_edit" />
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="leave_type_edit">{{ __('Leave Name') }} *</label>
                            <input type="text" name="leave_type_edit" id="leave_type_edit" class="form-control"
                                placeholder="{{ __('Leave Name') }}" value="{{ old('leave_type_edit') }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="leave_code_edit">{{ __('Leave Code') }}</label>
                            <input type="text" name="leave_code_edit" id="leave_code_edit" class="form-control"
                                placeholder="{{ __('Leave Code') }}" value="{{ old('leave_code_edit') }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="year_type_edit">{{ __('Year Type') }} *</label>
                            <select name="year_type_edit" id="year_type_edit" class="form-control selectpicker" required onchange="leaveTypeToggleYearTypeFields('edit')">
                                <option value="financial">{{ __('Financial Year') }}</option>
                                <option value="calendar">{{ __('Calendar Year') }}</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group" id="financial_year_start_month_wrapper_edit">
                            <label for="financial_year_start_month_edit">{{ __('Financial Year Start Month') }} *</label>
                            <select name="financial_year_start_month_edit" id="financial_year_start_month_edit" class="form-control selectpicker" data-live-search="true">
                                @foreach(range(1, 12) as $month)
                                    <option value="{{ $month }}">
                                        {{ \Carbon\Carbon::create(null, $month, 1)->format('F') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="allocation_frequency_edit">{{ __('Allocation Frequency') }} *</label>
                            <select name="allocation_frequency_edit" id="allocation_frequency_edit" class="form-control selectpicker" data-live-search="false">
                                <option value="yearly" {{ old('allocation_frequency_edit') == 'yearly' ? 'selected' : '' }}>{{ __('Yearly') }}</option>
                                <option value="quarterly" {{ old('allocation_frequency_edit') == 'quarterly' ? 'selected' : '' }}>{{ __('Quarterly') }}</option>
                                <option value="monthly" {{ old('allocation_frequency_edit') == 'monthly' ? 'selected' : '' }}>{{ __('Monthly') }}</option>
                                <option value="onboarding" {{ old('allocation_frequency_edit') == 'onboarding' ? 'selected' : '' }}>{{ __('Onboarding') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 form-group frequency_field_edit" id="allocation_day_wrapper_edit" style="display:none;">
                            <label for="allocation_day_edit">{{ __('Allocation Day') }} (1-31) *</label>
                            <input type="number" min="1" max="31" name="allocation_day_edit" id="allocation_day_edit" class="form-control"
                                placeholder="{{ __('Allocation Day') }}" value="{{ old('allocation_day_edit') }}">
                        </div>
                        <div class="col-md-3 form-group frequency_field_edit" id="allocation_month_wrapper_edit" style="display:none;">
                            <label for="allocation_month_edit">{{ __('Allocation Month') }} (1-12) *</label>
                            <input type="number" min="1" max="12" name="allocation_month_edit" id="allocation_month_edit" class="form-control"
                                placeholder="{{ __('Allocation Month') }}" value="{{ old('allocation_month_edit') }}">
                        </div>
                        <div class="col-md-3 form-group frequency_field_edit" id="allocation_offset_wrapper_edit" style="display:none;">
                            <label for="allocation_offset_days_edit">{{ __('Days After Quarter Start') }} *</label>
                            <input type="number" min="0" max="30" name="allocation_offset_days_edit" id="allocation_offset_days_edit" class="form-control"
                                placeholder="{{ __('Offset Days') }}" value="{{ old('allocation_offset_days_edit', 0) }}">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-2 form-group">
                            <label for="allocation_value_edit">{{ __('Allocation Value') }} *</label>
                            <input type="number" step="0.5" name="allocation_value_edit" id="allocation_value_edit" class="form-control"
                                placeholder="{{ __('Allocation Value') }}" value="{{ old('allocation_value_edit', 0) }}" required>
                        </div>
                        <div class="col-md-2 form-group">
                            <label for="pro_rata_applicable_edit">{{ __('Pro Rata Applicable') }}</label>
                            <select name="pro_rata_applicable_edit" id="pro_rata_applicable_edit" class="form-control selectpicker">
                                <option value="0" {{ old('pro_rata_applicable_edit') == '0' ? 'selected' : '' }}>{{ __('No') }}</option>
                                <option value="1" {{ old('pro_rata_applicable_edit') == '1' ? 'selected' : '' }}>{{ __('Yes') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label for="allocated_day_edit">{{ __('Leave Per Year') }}</label>
                            <input type="number" step="0.01" min="0" name="allocated_day_edit" id="allocated_day_edit" class="form-control"
                                placeholder="{{ __('Leave Per Year') }}" value="{{ old('allocated_day_edit') }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="max_per_month_edit">{{ __('Max Per Month') }}</label>
                            <input type="number" step="0.01" min="0" name="max_per_month_edit" id="max_per_month_edit" class="form-control"
                                placeholder="{{ __('Max Per Month') }}" value="{{ old('max_per_month_edit') }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="max_consecutive_days_edit">{{ __('Max Consecutive Days') }}</label>
                            <input type="number" min="1" name="max_consecutive_days_edit" id="max_consecutive_days_edit" class="form-control"
                                placeholder="{{ __('Max Consecutive Days') }}" value="{{ old('max_consecutive_days_edit') }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="applicable_gender_edit">{{ __('Applicable Gender') }}</label>
                            <select name="applicable_gender_edit" id="applicable_gender_edit" class="form-control selectpicker" data-live-search="false">
                                <option value="all" {{ old('applicable_gender_edit', 'all') === 'all' ? 'selected' : '' }}>{{ __('All') }}</option>
                                <option value="male" {{ old('applicable_gender_edit') === 'male' ? 'selected' : '' }}>{{ __('Male') }}</option>
                                <option value="female" {{ old('applicable_gender_edit') === 'female' ? 'selected' : '' }}>{{ __('Female') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 form-group">
                            <input type="hidden" name="is_accrual_based_edit" value="0">
                            <div class="custom-control custom-checkbox mt-4">
                                <input type="checkbox" name="is_accrual_based_edit" id="is_accrual_based_edit" value="1" class="custom-control-input"
                                    {{ old('is_accrual_based_edit') ? 'checked' : '' }}>
                                <label class="custom-control-label" for="is_accrual_based_edit">{{ __('Accrual Based') }}</label>
                            </div>
                        </div>
                        <div class="col-md-3 form-group">
                            <input type="hidden" name="carry_forward_allowed_edit" value="0">
                            <div class="custom-control custom-checkbox mt-4">
                                <input type="checkbox" name="carry_forward_allowed_edit" id="carry_forward_allowed_edit" value="1" class="custom-control-input"
                                    {{ old('carry_forward_allowed_edit') ? 'checked' : '' }}>
                                <label class="custom-control-label" for="carry_forward_allowed_edit">{{ __('Carry Forward Allowed') }}</label>
                            </div>
                        </div>
                        <div class="col-md-2 form-group">
                            <input type="hidden" name="is_paid_edit" value="0">
                            <div class="custom-control custom-checkbox mt-4">
                                <input type="checkbox" name="is_paid_edit" id="is_paid_edit" value="1" class="custom-control-input"
                                    {{ old('is_paid_edit', 1) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="is_paid_edit">{{ __('Paid Leave') }}</label>
                            </div>
                        </div>
                        <div class="col-md-2 form-group">
                            <input type="hidden" name="allow_exceed_edit" value="0">
                            <div class="custom-control custom-checkbox mt-4">
                                <input type="checkbox" name="allow_exceed_edit" id="allow_exceed_edit" value="1" class="custom-control-input"
                                    {{ old('allow_exceed_edit') ? 'checked' : '' }}>
                                <label class="custom-control-label" for="allow_exceed_edit">{{ __('Allow Exceed') }}</label>
                            </div>
                        </div>
                        <div class="col-md-2 form-group">
                            <input type="hidden" name="is_system_generated_edit" value="0">
                            <div class="custom-control custom-checkbox mt-4">
                                <input type="checkbox" name="is_system_generated_edit" id="is_system_generated_edit" value="1" class="custom-control-input"
                                    {{ old('is_system_generated_edit') ? 'checked' : '' }}>
                                <label class="custom-control-label" for="is_system_generated_edit">{{ __('System Generated') }}</label>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 form-group">
                            <input type="hidden" name="requires_approval_edit" value="0">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" name="requires_approval_edit" id="requires_approval_edit" value="1" class="custom-control-input"
                                    {{ old('requires_approval_edit', 1) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="requires_approval_edit">{{ __('Requires Approval') }}</label>
                            </div>
                        </div>
                        <div class="col-md-3 form-group">
                            <input type="hidden" name="allow_half_day_edit" value="0">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" name="allow_half_day_edit" id="allow_half_day_edit" value="1" class="custom-control-input"
                                    {{ old('allow_half_day_edit', 1) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="allow_half_day_edit">{{ __('Allow Half Day') }}</label>
                            </div>
                        </div>
                    </div>

                    <div class="row" id="accrual_per_month_wrapper_edit" style="{{ old('is_accrual_based_edit') ? '' : 'display: none;' }}">
                        <div class="col-md-4 form-group">
                            <label for="accrual_per_month_edit">{{ __('Accrual Per Month') }}</label>
                            <input type="number" step="0.01" min="0" name="accrual_per_month_edit" id="accrual_per_month_edit" class="form-control"
                                placeholder="{{ __('Accrual Per Month') }}" value="{{ old('accrual_per_month_edit') }}">
                        </div>
                    </div>

                    <div class="row" id="max_carry_forward_wrapper_edit" style="{{ old('carry_forward_allowed_edit') ? '' : 'display: none;' }}">
                        <div class="col-md-4 form-group">
                            <label for="max_carry_forward_edit">{{ __('Max Carry Forward') }}</label>
                            <input type="number" step="0.01" min="0" name="max_carry_forward_edit" id="max_carry_forward_edit" class="form-control"
                                placeholder="{{ __('Max Carry Forward') }}" value="{{ old('max_carry_forward_edit') }}">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 form-group mb-0">
                            <input type="submit" name="leave_type_edit_submit" id="leave_type_edit_submit" class="btn btn-success"
                                value="{{ trans('file.Edit') }}">
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).on('click', '#sync_leave_balances_btn', function () {
    var $btn = $(this);
    $btn.prop('disabled', true);
    $.ajax({
        url: "{{ route('leave_type.sync') }}",
        method: "POST",
        data: { _token: "{{ csrf_token() }}" },
        success: function (res) {
            alert(res.success || 'Leave balances synced successfully.');
        },
        error: function () {
            alert('Failed to sync leave balances.');
        },
        complete: function () {
            $btn.prop('disabled', false);
        }
    });
});
</script>
@endpush
