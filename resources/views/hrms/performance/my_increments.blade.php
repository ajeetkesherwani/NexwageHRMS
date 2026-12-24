@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="hrms-card">
            <h4 class="mb-3">{{ __('My Promotions & Increments') }}</h4>
            @if ($rows->isEmpty())
                <div class="alert alert-info mb-0">{{ __('No promotion or increment records found for your account yet.') }}</div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>{{ __('Cycle') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th>{{ __('Current CTC') }}</th>
                                <th>{{ __('%') }}</th>
                                <th>{{ __('Recommended CTC') }}</th>
                                <th>{{ __('Designation') }}</th>
                                <th>{{ __('Effective Date') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Remarks') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td>{{ $row->cycle->name ?? '-' }}</td>
                                    <td>{{ ucfirst((string) $row->recommendation_type) }}</td>
                                    <td>{{ number_format((float) $row->current_ctc, 2) }}</td>
                                    <td>{{ number_format((float) $row->increment_percent, 2) }}%</td>
                                    <td><strong>{{ number_format((float) $row->recommended_ctc, 2) }}</strong></td>
                                    <td>
                                        {{ $row->currentDesignation->designation_name ?? '-' }}
                                        @if ($row->recommendedDesignation)
                                            → <strong>{{ $row->recommendedDesignation->designation_name }}</strong>
                                        @endif
                                    </td>
                                    <td>{{ $row->effective_date ? \Carbon\Carbon::parse($row->effective_date)->format('d-m-Y') : '-' }}</td>
                                    <td>
                                        @php
                                            $badge = match($row->status) {
                                                'approved' => 'success',
                                                'rejected' => 'danger',
                                                default => 'warning',
                                            };
                                        @endphp
                                        <span class="badge badge-{{ $badge }}">{{ ucfirst((string) $row->status) }}</span>
                                    </td>
                                    <td>{{ $row->remarks ?: ($row->justification ?: '-') }}</td>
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
