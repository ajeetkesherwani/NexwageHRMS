@extends('layout.main')

@section('content')
    <section class="py-4">
        <div class="container-fluid">
            {{-- Page header and primary action --}}
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="mb-1">{{ __('Office Shifts') }}</h2>
                    <p class="text-muted mb-0">{{ __('Manage shift timings, weekly schedules, and week-based off rules.') }}</p>
                </div>

                @can('store-office_shift')
                    <a href="{{ route('office-shifts.create') }}" class="btn btn-primary">
                        <i class="fa fa-plus mr-1"></i> {{ __('Add Office Shift') }}
                    </a>
                @endcan
            </div>

            {{-- Flash messages --}}
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            {{-- Shift listing table --}}
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('Shift Name') }}</th>
                                    <th>{{ __('Branch') }}</th>
                                    <th>{{ __('Default') }}</th>
                                    <th>{{ __('Weekdays Schedule') }}</th>
                                    <th>{{ __('Week Rules Summary') }}</th>
                                    <th class="text-center">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($officeShifts as $officeShift)
                                    <tr>
                                        <td class="font-weight-bold">{{ $officeShift->name }}</td>
                                        <td>{{ optional($officeShift->company)->company_name ?? __('N/A') }}</td>
                                        <td>
                                            @if ($officeShift->is_default)
                                                <span class="badge bg-success text-white">{{ __('Yes') }}</span>
                                            @else
                                                <span class="badge bg-secondary text-white">{{ __('No') }}</span>
                                            @endif
                                        </td>
                                        <td style="min-width: 260px;">
                                            @foreach ($officeShift->formattedWeekdays() as $schedule)
                                                <div class="small mb-1">
                                                    <strong>{{ __($schedule['label']) }}:</strong> {{ __($schedule['summary']) }}
                                                </div>
                                            @endforeach
                                        </td>
                                        <td style="min-width: 220px;">
                                            @forelse ($officeShift->formattedWeekRules() as $ruleSummary)
                                                <div class="small mb-1">{{ __($ruleSummary) }}</div>
                                            @empty
                                                <span class="text-muted">{{ __('No week-based off rules configured.') }}</span>
                                            @endforelse
                                        </td>
                                        <td class="text-center">
                                            @can('edit-office_shift')
                                                <a href="{{ route('office-shifts.edit', $officeShift->id) }}" class="btn btn-sm btn-outline-primary mb-1">
                                                    {{ __('Edit') }}
                                                </a>
                                            @endcan

                                            @can('delete-office_shift')
                                                <form action="{{ route('office-shifts.destroy', $officeShift->id) }}" method="POST" class="d-inline-block mb-1" onsubmit="return confirm('{{ __('Are you sure you want to delete this shift?') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Delete') }}</button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            {{ __('No office shifts found.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Pagination --}}
            @if ($officeShifts->hasPages())
                <div class="mt-4">
                    {{ $officeShifts->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </section>
@endsection
