@extends('layout.main')

@section('content')
    <section class="py-4">
        <div class="container-fluid">
            {{-- Page header --}}
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="mb-1">{{ __('Edit Office Shift') }}</h2>
                    <p class="text-muted mb-0">{{ __('Update the shift details, weekday schedule, and week-based off rules.') }}</p>
                </div>

                <a href="{{ route('office-shifts.index') }}" class="btn btn-light border">
                    {{ __('Back to List') }}
                </a>
            </div>

            @include('timesheet.office_shift._form', [
                'action' => route('office-shifts.update', $officeShift->id),
                'method' => 'PUT',
                'officeShift' => $officeShift,
                'submitLabel' => __('Update Shift'),
            ])
        </div>
    </section>
@endsection
