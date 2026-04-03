@extends('layout.main')

@section('content')
    <section>
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header border-bottom">
                        <h5 class="card-title">{{ __('Edit Leave Type') }}</h5>
                    </div>
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <form action="{{ route('leave_type.update', $leaveType->id) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>{{ __('Company/Branch') }}</label>
                                    <select name="company_id" class="form-control">
                                        <option value="">{{ __('Global / All Companies') }}</option>
                                        @foreach($companies as $company)
                                            <option value="{{ $company->id }}" {{ old('company_id', $leaveType->company_id) == $company->id ? 'selected' : '' }}>
                                                {{ $company->company_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>{{ __('Leave Name') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="leave_type" class="form-control" required
                                        value="{{ old('leave_type', $leaveType->leave_type) }}">
                                </div>

                                <div class="col-md-6 form-group">
                                    <label>{{ __('Leave Code') }}</label>
                                    <input type="text" name="leave_code" class="form-control"
                                        value="{{ old('leave_code', $leaveType->leave_code) }}">
                                </div>

                                <div class="col-md-6 form-group">
                                    <label>{{ __('Year Type') }} <span class="text-danger">*</span></label>
                                    <select name="year_type" id="year_type" class="form-control" required
                                        onchange="toggleYearTypeFields()">
                                        <option value="financial" {{ old('year_type', $leaveType->year_type ?? 'financial') == 'financial' ? 'selected' : '' }}>{{ __('Financial Year') }}
                                        </option>
                                        <option value="calendar" {{ old('year_type', $leaveType->year_type) == 'calendar' ? 'selected' : '' }}>{{ __('Calendar Year') }}</option>
                                    </select>
                                </div>

                                <div class="col-md-6 form-group" id="financial_year_start_month_wrapper">
                                    <label>{{ __('Financial Year Start Month') }} <span class="text-danger">*</span></label>
                                    <select name="financial_year_start_month" id="financial_year_start_month"
                                        class="form-control selectpicker" data-live-search="true">
                                        @foreach(range(1, 12) as $month)
                                            <option value="{{ $month }}" {{ old('financial_year_start_month', $leaveType->financial_year_start_month ?? 4) == $month ? 'selected' : '' }}>
                                                {{ \Carbon\Carbon::create(null, $month, 1)->format('F') }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>{{ __('Allocation Frequency') }} <span class="text-danger">*</span></label>
                                    <select name="allocation_frequency" id="allocation_frequency" class="form-control"
                                        required onchange="toggleFrequencyFields()">
                                        <option value="yearly" {{ old('allocation_frequency', $leaveType->allocation_frequency) == 'yearly' ? 'selected' : '' }}>
                                            {{ __('Yearly') }}
                                        </option>
                                        <option value="quarterly" {{ old('allocation_frequency', $leaveType->allocation_frequency) == 'quarterly' ? 'selected' : '' }}>
                                            {{ __('Quarterly') }}
                                        </option>
                                        <option value="monthly" {{ old('allocation_frequency', $leaveType->allocation_frequency) == 'monthly' ? 'selected' : '' }}>
                                            {{ __('Monthly') }}
                                        </option>
                                        <option value="onboarding" {{ old('allocation_frequency', $leaveType->allocation_frequency) == 'onboarding' ? 'selected' : '' }}>
                                            {{ __('Onboarding') }}
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-6 form-group frequency_field" id="allocation_day_wrapper"
                                    style="display:none;">
                                    <label>{{ __('Allocation Day (1-31)') }} <span class="text-danger">*</span></label>
                                    <input type="number" name="allocation_day" id="allocation_day" min="1" max="31"
                                        class="form-control"
                                        value="{{ old('allocation_day', $leaveType->allocation_day) }}">
                                </div>

                                <div class="col-md-6 form-group frequency_field" id="allocation_month_wrapper"
                                    style="display:none;">
                                    <label>{{ __('Allocation Month (1-12)') }} <span class="text-danger">*</span></label>
                                    <input type="number" name="allocation_month" id="allocation_month" min="1" max="12"
                                        class="form-control"
                                        value="{{ old('allocation_month', $leaveType->allocation_month) }}">
                                </div>

                                <div class="col-md-6 form-group frequency_field" id="allocation_offset_wrapper"
                                    style="display:none;">
                                    <label>{{ __('Days after quarter start') }} <span class="text-danger">*</span></label>
                                    <input type="number" name="allocation_offset_days" id="allocation_offset_days" min="0"
                                        max="30" class="form-control"
                                        value="{{ old('allocation_offset_days', $leaveType->allocation_offset_days ?? 0) }}">
                                </div>

                                <div class="col-md-6 form-group">
                                    <label>{{ __('Allocation Value') }} <span class="text-danger">*</span></label>
                                    <input type="number" step="0.5" name="allocation_value" class="form-control" required
                                        value="{{ old('allocation_value', $leaveType->allocation_value) }}">
                                </div>

                                <div class="col-md-6 form-group">
                                    <label>{{ __('Pro Rata Applicable') }}</label>
                                    <select name="pro_rata_applicable" class="form-control">
                                        <option value="0" {{ old('pro_rata_applicable', $leaveType->pro_rata_applicable) == '0' ? 'selected' : '' }}>{{ __('No') }}
                                        </option>
                                        <option value="1" {{ old('pro_rata_applicable', $leaveType->pro_rata_applicable) == '1' ? 'selected' : '' }}>{{ __('Yes') }}
                                        </option>
                                    </select>
                                </div>

                                <!-- Accrual Check -->
                                <div class="col-md-6 form-group">
                                    <label>{{ __('Accrual Based') }}</label>
                                    <select name="is_accrual_based" class="form-control" id="is_accrual_based"
                                        onchange="toggleAccrualFields()">
                                        <option value="0" {{ old('is_accrual_based', $leaveType->is_accrual_based) == '0' ? 'selected' : '' }}>{{ __('No') }}</option>
                                        <option value="1" {{ old('is_accrual_based', $leaveType->is_accrual_based) == '1' ? 'selected' : '' }}>{{ __('Yes') }}</option>
                                    </select>
                                </div>
                                <div class="col-md-6 form-group" id="accrual_per_month_wrapper" style="display:none;">
                                    <label>{{ __('Accrual Per Month') }}</label>
                                    <input type="number" step="0.1" name="accrual_per_month" class="form-control"
                                        value="{{ old('accrual_per_month', $leaveType->accrual_per_month) }}">
                                </div>

                                <!-- Carry Forward -->
                                <div class="col-md-6 form-group">
                                    <label>{{ __('Carry Forward Allowed') }}</label>
                                    <select name="carry_forward_allowed" class="form-control" id="carry_forward_allowed"
                                        onchange="toggleCarryForward()">
                                        <option value="0" {{ old('carry_forward_allowed', $leaveType->carry_forward_allowed) == '0' ? 'selected' : '' }}>{{ __('No') }}
                                        </option>
                                        <option value="1" {{ old('carry_forward_allowed', $leaveType->carry_forward_allowed) == '1' ? 'selected' : '' }}>{{ __('Yes') }}
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-6 form-group" id="max_carry_forward_wrapper" style="display:none;">
                                    <label>{{ __('Max Carry Forward') }}</label>
                                    <input type="number" step="1" name="max_carry_forward" class="form-control"
                                        value="{{ old('max_carry_forward', $leaveType->max_carry_forward) }}">
                                </div>

                                <div class="col-md-4 form-group mt-3">
                                    <label><input type="checkbox" name="is_paid" value="1" {{ old('is_paid', $leaveType->is_paid) ? 'checked' : '' }}> {{ __('Paid Leave') }}</label>
                                </div>
                                <div class="col-md-4 form-group mt-3">
                                    <label><input type="checkbox" name="allow_half_day" value="1" {{ old('allow_half_day', $leaveType->allow_half_day) ? 'checked' : '' }}>
                                        {{ __('Allow Half Day') }}</label>
                                </div>
                                <div class="col-md-4 form-group mt-3">
                                    <label><input type="checkbox" name="requires_approval" value="1" {{ old('requires_approval', $leaveType->requires_approval) ? 'checked' : '' }}>
                                        {{ __('Requires Approval') }}</label>
                                </div>
                            </div>

                            <div class="form-group row mt-4">
                                <div class="col-md-12 text-center">
                                    <button class="btn btn-primary" type="submit">{{ __('Update') }}</button>
                                    <a href="{{ route('leave_type.index') }}"
                                        class="btn btn-secondary">{{ __('Cancel') }}</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @push('scripts')
        <script>
            function toggleAccrualFields() {
                var isAccrual = document.getElementById('is_accrual_based').value;
                document.getElementById('accrual_per_month_wrapper').style.display = isAccrual == '1' ? 'block' : 'none';
            }

            function toggleCarryForward() {
                var isCarry = document.getElementById('carry_forward_allowed').value;
                document.getElementById('max_carry_forward_wrapper').style.display = isCarry == '1' ? 'block' : 'none';
            }

            function toggleYearTypeFields() {
                var yearType = document.getElementById('year_type').value;
                var wrapper = document.getElementById('financial_year_start_month_wrapper');
                var input = document.getElementById('financial_year_start_month');
                if (yearType === 'financial') {
                    wrapper.style.display = 'block';
                    input.setAttribute('required', 'required');
                } else {
                    wrapper.style.display = 'none';
                    input.removeAttribute('required');
                }
                toggleFrequencyFields();
            }

            function toggleFrequencyFields() {
                var freq = document.getElementById('allocation_frequency').value;

                // Hide all first
                document.getElementById('allocation_day_wrapper').style.display = 'none';
                document.getElementById('allocation_month_wrapper').style.display = 'none';
                document.getElementById('allocation_offset_wrapper').style.display = 'none';

                // Remove required attributes
                document.getElementById('allocation_day').removeAttribute('required');
                document.getElementById('allocation_month').removeAttribute('required');
                document.getElementById('allocation_offset_days').removeAttribute('required');

                if (freq === 'monthly') {
                    document.getElementById('allocation_day_wrapper').style.display = 'block';
                    document.getElementById('allocation_day').setAttribute('required', 'required');
                } else if (freq === 'quarterly') {
                    document.getElementById('allocation_offset_wrapper').style.display = 'block';
                    document.getElementById('allocation_offset_days').setAttribute('required', 'required');
                } else if (freq === 'yearly') {
                    document.getElementById('allocation_day_wrapper').style.display = 'block';
                    document.getElementById('allocation_month_wrapper').style.display = 'block';
                    document.getElementById('allocation_day').setAttribute('required', 'required');
                    document.getElementById('allocation_month').setAttribute('required', 'required');
                }
            }

            document.addEventListener('DOMContentLoaded', function () {
                toggleAccrualFields();
                toggleCarryForward();
                toggleYearTypeFields();
                toggleFrequencyFields();
            });
        </script>
    @endpush
@endsection