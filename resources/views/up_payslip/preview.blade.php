@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0">{{ __('Payslip Preview') }}</h4>
            <div>
                <a href="{{ route('up_payslip.preview', [$entry->id, 'signature' => $signatureBlock ? 0 : 1]) }}" class="btn btn-sm btn-outline-secondary">
                    {{ $signatureBlock ? __('Hide Signature Block') : __('Show Signature Block') }}
                </a>
                <a href="{{ route('up_payslip.pdf', [$entry->id, 'signature' => $signatureBlock ? 1 : 0]) }}" class="btn btn-sm btn-primary">
                    <i class="dripicons-download"></i> {{ __('Download PDF') }}
                </a>
                <a href="{{ route('up_payslip.index', ['wage_period' => $entry->wage_period]) }}" class="btn btn-sm btn-light">{{ __('Back') }}</a>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                @include('up_payslip.pdf')
            </div>
        </div>
    </div>
</section>
@endsection
