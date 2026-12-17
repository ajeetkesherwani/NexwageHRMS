@php
    $selectedCompanyId = old('company_id', $officeShift->company_id ?? ($companies->first()->id ?? null));
    $weekdayMap = collect($officeShift?->weekdays ?? [])->keyBy('day_of_week');
    $weekRuleMap = collect($officeShift?->weekRules ?? [])->keyBy(fn ($rule) => $rule->day_of_week . '-' . $rule->week_of_month);
@endphp

<div class="card border-0 shadow-sm">
    <div class="card-body">
        {{-- Validation summary --}}
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0 pl-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Shift form --}}
        <form action="{{ $action }}" method="POST">
            @csrf
            @if ($method !== 'POST')
                @method($method)
            @endif

            {{-- Basic shift details --}}
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="company_id" class="form-label">{{ __('Branch') }}</label>
                    <select name="company_id" id="company_id" class="form-control @error('company_id') is-invalid @enderror">
                        <option value="">{{ __('Select Branch') }}</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" {{ (string) $selectedCompanyId === (string) $company->id ? 'selected' : '' }}>
                                {{ $company->company_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('company_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label for="name" class="form-label">{{ __('Shift Name') }}</label>
                    <input
                        type="text"
                        name="name"
                        id="name"
                        class="form-control @error('name') is-invalid @enderror"
                        value="{{ old('name', $officeShift->name ?? '') }}"
                        placeholder="{{ __('Enter shift name') }}"
                    >
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <div class="form-check mt-2">
                        <input type="hidden" name="is_default" value="0">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            role="switch"
                            id="is_default"
                            name="is_default"
                            value="1"
                            {{ (int) old('is_default', $officeShift->is_default ?? 0) === 1 ? 'checked' : '' }}
                        >
                        <label class="form-check-label" for="is_default">{{ __('Set as default shift') }}</label>
                    </div>
                </div>
            </div>

            {{-- Weekday schedule grid --}}
            <div class="mt-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">{{ __('Weekday Schedule') }}</h5>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="copy_to_all_days_btn">
                        <i class="fa fa-copy"></i> {{ __('Copy to All Days') }}
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('Day') }}</th>
                                <th class="text-center">{{ __('Off Day') }}</th>
                                <th>{{ __('In Time') }}</th>
                                <th>{{ __('Out Time') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orderedDays as $index => $day)
                                @php
                                    $weekday = $weekdayMap->get($day['value']);
                                    $isOff = (int) old("weekdays.$index.is_off", $weekday->is_off ?? 0) === 1;
                                    $inTime = old("weekdays.$index.in_time", isset($weekday->in_time) ? substr($weekday->in_time, 0, 5) : '');
                                    $outTime = old("weekdays.$index.out_time", isset($weekday->out_time) ? substr($weekday->out_time, 0, 5) : '');
                                @endphp
                                <tr>
                                    <td class="font-weight-bold">
                                        {{ __($day['label']) }}
                                        <input type="hidden" name="weekdays[{{ $index }}][day_of_week]" value="{{ $day['value'] }}">
                                    </td>
                                    <td class="text-center">
                                        <input type="hidden" name="weekdays[{{ $index }}][is_off]" value="0">
                                        <div class="form-check d-inline-flex justify-content-center">
                                            <input
                                                class="form-check-input js-off-day"
                                                type="checkbox"
                                                value="1"
                                                id="weekday_off_{{ $index }}"
                                                name="weekdays[{{ $index }}][is_off]"
                                                data-row="{{ $index }}"
                                                {{ $isOff ? 'checked' : '' }}
                                            >
                                        </div>
                                    </td>
                                    <td>
                                        <input
                                            type="time"
                                            name="weekdays[{{ $index }}][in_time]"
                                            class="form-control js-weekday-time weekday-in-{{ $index }} @error("weekdays.$index.in_time") is-invalid @enderror"
                                            value="{{ $inTime }}"
                                            {{ $isOff ? 'disabled' : '' }}
                                        >
                                        @error("weekdays.$index.in_time")
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </td>
                                    <td>
                                        <input
                                            type="time"
                                            name="weekdays[{{ $index }}][out_time]"
                                            class="form-control js-weekday-time weekday-out-{{ $index }} @error("weekdays.$index.out_time") is-invalid @enderror"
                                            value="{{ $outTime }}"
                                            {{ $isOff ? 'disabled' : '' }}
                                        >
                                        @error("weekdays.$index.out_time")
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Week-of-month off rule matrix --}}
            <div class="mt-4">
                <h5 class="mb-3">{{ __('Week-Based Off Rules') }}</h5>
                <p class="text-muted small">{{ __('Check the boxes for days that should be marked off on a specific week of the month.') }}</p>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('Week of Month') }}</th>
                                @foreach ($orderedDays as $day)
                                    <th class="text-center">{{ __($day['label']) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @php $ruleIndex = 0; @endphp
                            @foreach ($weekNumbers as $week)
                                <tr>
                                    <td class="font-weight-bold">{{ __('Week') }} {{ $week }}</td>
                                    @foreach ($orderedDays as $day)
                                        @php
                                            $ruleKey = $day['value'] . '-' . $week;
                                            $existingRule = $weekRuleMap->get($ruleKey);
                                            $checked = (int) old("week_rules.$ruleIndex.is_off", $existingRule->is_off ?? 0) === 1;
                                        @endphp
                                        <td class="text-center">
                                            <input type="hidden" name="week_rules[{{ $ruleIndex }}][day_of_week]" value="{{ $day['value'] }}">
                                            <input type="hidden" name="week_rules[{{ $ruleIndex }}][week_of_month]" value="{{ $week }}">
                                            <input type="hidden" name="week_rules[{{ $ruleIndex }}][is_off]" value="0">
                                            <div class="form-check d-inline-flex justify-content-center">
                                                <input
                                                    class="form-check-input"
                                                    type="checkbox"
                                                    value="1"
                                                    id="week_rule_{{ $week }}_{{ $day['value'] }}"
                                                    name="week_rules[{{ $ruleIndex }}][is_off]"
                                                    {{ $checked ? 'checked' : '' }}
                                                >
                                            </div>
                                        </td>
                                        @php $ruleIndex++; @endphp
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Form actions --}}
            <div class="d-flex justify-content-end mt-4">
                <a href="{{ route('office-shifts.index') }}" class="btn btn-light border mr-2">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-success">{{ $submitLabel }}</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        (function () {
            function toggleWeekdayInputs(checkbox) {
                var rowIndex = checkbox.getAttribute('data-row');
                var inputs = document.querySelectorAll('.weekday-in-' + rowIndex + ', .weekday-out-' + rowIndex);

                inputs.forEach(function (input) {
                    input.disabled = checkbox.checked;

                    if (checkbox.checked) {
                        input.value = '';
                    }
                });
            }

            document.querySelectorAll('.js-off-day').forEach(function (checkbox) {
                toggleWeekdayInputs(checkbox);

                checkbox.addEventListener('change', function () {
                    toggleWeekdayInputs(checkbox);
                });
            });

            var copyBtn = document.getElementById('copy_to_all_days_btn');
            if (copyBtn) {
                copyBtn.addEventListener('click', function () {
                    var checkboxes = Array.from(document.querySelectorAll('.js-off-day'));
                    var sourceRow = null;
                    for (var i = 0; i < checkboxes.length; i++) {
                        if (!checkboxes[i].checked) {
                            sourceRow = checkboxes[i].dataset.row;
                            break;
                        }
                    }
                    if (sourceRow === null) return;

                    var srcIn = document.querySelector('.weekday-in-' + sourceRow);
                    var srcOut = document.querySelector('.weekday-out-' + sourceRow);
                    if (!srcIn || !srcOut) return;

                    checkboxes.forEach(function (cb) {
                        var row = cb.dataset.row;
                        if (!cb.checked && row !== sourceRow) {
                            var inEl = document.querySelector('.weekday-in-' + row);
                            var outEl = document.querySelector('.weekday-out-' + row);
                            if (inEl) inEl.value = srcIn.value;
                            if (outEl) outEl.value = srcOut.value;
                        }
                    });
                });
            }
        })();
    </script>
@endpush
