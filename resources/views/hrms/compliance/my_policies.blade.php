@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="hrms-card">
            <h4>{{ __('Company Policies & HR Handbook') }}</h4>
            @forelse($policies as $p)
                @php $latest = optional($files[$p->id] ?? null)->first(); @endphp
                <div class="border rounded p-3 mb-3">
                    <h5>{{ $p->title }}
                        @if(isset($acked[$p->id]))<span class="hrms-badge success">{{ __('Acknowledged') }} {{ \Carbon\Carbon::parse($acked[$p->id])->format('d M Y') }}</span>
                        @else<span class="hrms-badge warning">{{ __('Pending acknowledgement') }}</span>@endif</h5>
                    <div class="mb-2">{!! nl2br(e(html_entity_decode(strip_tags((string) $p->description)))) !!}</div>
                    @if($latest)<a href="{{ route('hrms.policies.file', $latest->id) }}" class="btn btn-sm btn-outline-primary"><i class="fa fa-download"></i> {{ __('Download handbook') }} (v{{ $latest->version }})</a>@endif
                    @unless(isset($acked[$p->id]))
                        <form method="POST" action="{{ route('hrms.my.policies.ack', $p->id) }}" class="hrms-inline">@csrf
                            <button class="btn btn-sm btn-success">{{ __('I have read and agree') }}</button></form>
                    @endunless
                </div>
            @empty
                <p class="text-muted">{{ __('No policies published') }}</p>
            @endforelse
        </div>
    </div>
</section>
@endsection
