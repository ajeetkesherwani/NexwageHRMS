@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="hrms-card">
            <h4 class="mb-3">{{ __('My Probation & Confirmation Status') }}</h4>
            @if ($probations->isEmpty())
                <div class="alert alert-info mb-0">{{ __('No probation record has been assigned to your account yet.') }}</div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>{{ __('Start Date') }}</th>
                                <th>{{ __('End Date') }}</th>
                                <th>{{ __('Extended Until') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Decision Date') }}</th>
                                <th>{{ __('Remarks') }}</th>
                                <th>{{ __('Confirmation Letter') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($probations as $p)
                                <tr>
                                    <td>{{ $p->probation_start ? \Carbon\Carbon::parse($p->probation_start)->format('d-m-Y') : '-' }}</td>
                                    <td>{{ $p->probation_end ? \Carbon\Carbon::parse($p->probation_end)->format('d-m-Y') : '-' }}</td>
                                    <td>{{ $p->extended_till ? \Carbon\Carbon::parse($p->extended_till)->format('d-m-Y') : '-' }}</td>
                                    <td>
                                        @php
                                            $badge = match($p->status) {
                                                'confirmed' => 'success',
                                                'extended' => 'warning',
                                                'terminated' => 'danger',
                                                default => 'info',
                                            };
                                        @endphp
                                        <span class="badge badge-{{ $badge }}">{{ ucwords(str_replace('_', ' ', (string) $p->status)) }}</span>
                                    </td>
                                    <td>{{ $p->confirmation_date ? \Carbon\Carbon::parse($p->confirmation_date)->format('d-m-Y') : '-' }}</td>
                                    <td>{{ $p->review_notes ?? '-' }}</td>
                                    <td>
                                        @if ($p->letter_body)
                                            <a href="{{ route('hrms.my.probation.letter', $p->id) }}" class="btn btn-sm btn-primary">
                                                <i class="dripicons-download"></i> {{ __('Download PDF') }}
                                            </a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
