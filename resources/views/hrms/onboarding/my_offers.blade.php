@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="hrms-card">
            <h4 class="mb-3">{{ __('My Offer Letters') }}</h4>
            @if ($offers->isEmpty())
                <div class="alert alert-info mb-0">{{ __('No offer letter has been assigned to your account yet.') }}</div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>{{ __('Offer Code') }}</th>
                                <th>{{ __('Branch') }}</th>
                                <th>{{ __('Designation') }}</th>
                                <th>{{ __('Department') }}</th>
                                <th>{{ __('Joining Date') }}</th>
                                <th>{{ __('Offered CTC') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($offers as $offer)
                                <tr>
                                    <td>{{ $offer->offer_code ?? ('OL-' . $offer->id) }}</td>
                                    <td>{{ $offer->company->company_name ?? '-' }}</td>
                                    <td>{{ $offer->designation->designation_name ?? '-' }}</td>
                                    <td>{{ $offer->department->department_name ?? '-' }}</td>
                                    <td>{{ $offer->joining_date ?? '-' }}</td>
                                    <td>{{ $offer->offered_ctc ? number_format((float) $offer->offered_ctc, 2) : '-' }}</td>
                                    <td><span class="badge badge-info">{{ ucfirst((string) ($offer->status ?? 'draft')) }}</span></td>
                                    <td>
                                        <a href="{{ route('hrms.my.offers.pdf', $offer->id) }}" class="btn btn-sm btn-primary">
                                            <i class="dripicons-download"></i> {{ __('Download PDF') }}
                                        </a>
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
