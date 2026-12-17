@extends('layout.main')
@include('hrms._styles')
@section('content')
    <section>
        @include('hrms._flash')
        <div class="container-fluid">
            <div class="mb-3">
                <a href="{{ route('hrms.offers.index') }}" class="btn btn-light"><i class="fa fa-arrow-left"></i>
                    {{ __('Back') }}</a>
                <a href="{{ route('hrms.offers.pdf', $offer->id) }}" class="btn btn-success"><i class="fa fa-download"></i>
                    {{ __('Download PDF') }}</a>
                {{-- <button class="btn btn-secondary" type="button" data-toggle="collapse" data-target="#editBody"><i class="fa fa-pencil"></i> {{ __('Edit letter text') }}</button> --}}
            </div>
            <div class="collapse hrms-card" id="editBody">
                <form method="POST" action="{{ route('hrms.offers.body', $offer->id) }}">@csrf
                    <textarea name="body" rows="16" class="form-control" style="font-family:monospace">{{ $offer->body }}</textarea>
                    <small class="text-muted">{{ __('HTML formatting is supported.') }}</small><br>
                    <button class="btn btn-primary mt-2">{{ __('Save') }}</button>
                </form>
            </div>
            <div class="hrms-card" style="max-width:850px">
                <h5>{{ $offer->company->company_name ?? '' }}</h5>
                <hr>
                {!! \App\Services\Hrms\TemplateRenderer::clean($offer->body) !!}
            </div>
        </div>
    </section>
@endsection
