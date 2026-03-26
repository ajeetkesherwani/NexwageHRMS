@php
    $daysByDay = $daysByDay ?? collect();
@endphp

<div class="col-12">
    <div class="border rounded p-3">
        @foreach($orderedDays as $index => $day)
            @php
                $schedule = $daysByDay[$day['value']] ?? null;
                $isOff = (int) old("days.$index.is_off", $schedule->is_off ?? 0) === 1;
            @endphp
            <div class="row align-items-center mb-3 shift-day-row" data-day-index="{{ $index }}">
                <div class="col-md-3">
                    <label class="font-weight-bold mb-1">{{ __($day['label']) }}</label>
                    <input type="hidden" name="days[{{ $index }}][day_of_week]" value="{{ $day['value'] }}">
                </div>
                <div class="col-md-2">
                    <input type="hidden" name="days[{{ $index }}][is_off]" value="0">
                    <div class="custom-control custom-checkbox mt-2">
                        <input
                            type="checkbox"
                            class="custom-control-input js-off-day-toggle"
                            id="day_off_{{ $index }}"
                            name="days[{{ $index }}][is_off]"
                            value="1"
                            data-target="{{ $index }}"
                            {{ $isOff ? 'checked' : '' }}
                        >
                        <label class="custom-control-label" for="day_off_{{ $index }}">{{ __('Off Day') }}</label>
                    </div>
                </div>
                <div class="col-md-3">
                    <input
                        type="text"
                        name="days[{{ $index }}][in_time]"
                        class="form-control time js-day-time"
                        value="{{ old("days.$index.in_time", $schedule->in_time ?? '') }}"
                        placeholder="{{ __('In Time') }}"
                        {{ $isOff ? 'disabled' : '' }}
                    >
                </div>
                <div class="col-md-3">
                    <input
                        type="text"
                        name="days[{{ $index }}][out_time]"
                        class="form-control time js-day-time"
                        value="{{ old("days.$index.out_time", $schedule->out_time ?? '') }}"
                        placeholder="{{ __('Out Time') }}"
                        {{ $isOff ? 'disabled' : '' }}
                    >
                </div>
            </div>
        @endforeach
    </div>
</div>
