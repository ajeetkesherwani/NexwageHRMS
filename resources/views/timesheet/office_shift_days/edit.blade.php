@extends('layout.main')

@section('content')
    <section class="forms">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header d-flex align-items-center">
                            <h3>{{ __('Edit Office Shift Days') }}</h3>
                        </div>
                        <div class="card-body">
                            <p class="italic"><small>{{ __('The field labels marked with * are required input fields') }}.</small></p>

                            <form id="office_shift_days_form" class="form-horizontal">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="shift_id" value="{{ $officeShift->id }}">

                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label>{{ __('Select Office Shift') }}</label>
                                            <select class="form-control selectpicker" disabled>
                                                @foreach($shifts as $shift)
                                                    <option value="{{ $shift->id }}" {{ $shift->id == $officeShift->id ? 'selected' : '' }}>{{ $shift->shift_name }} ({{ optional($shift->company)->company_name ?? __('No Company') }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    @include('timesheet.partials.office_shift_schedule_fields', [
                                        'orderedDays' => $orderedDays,
                                        'daysByDay' => $daysByDay,
                                    ])

                                    <div class="col-12">
                                        <span id="form_result"></span>
                                    </div>

                                    <div class="col-md-6 offset-md-3 mt-3">
                                        <div class="form-group text-center">
                                            <input type="submit" class="btn btn-success btn-block" value="{{ __('Update') }}">
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @include('timesheet.partials.office_shift_form_script', [
        'formSelector' => '#office_shift_days_form',
        'submitUrl' => route('office_shift_days.update', $officeShift->id),
        'redirectUrl' => route('office_shift_days.index'),
    ])
@endpush
