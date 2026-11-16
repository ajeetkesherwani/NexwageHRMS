@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        @include('hrms.performance._nav')
        <div class="hrms-card">
            <h4>{{ $edit ? __('Edit Appraisal Cycle') : __('New Appraisal Cycle') }}</h4>
            <form method="POST" action="{{ route('hrms.performance.cycle.save') }}">@csrf
                @if($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
                <div class="row">
                    <div class="col-md-3 form-group"><label>{{ __('Branch') }} *</label>
                        <select name="company_id" class="form-control">@foreach($companies as $c)<option value="{{ $c->id }}" @selected(($edit->company_id ?? null) == $c->id)>{{ $c->company_name }}</option>@endforeach</select></div>
                    <div class="col-md-3 form-group"><label>{{ __('Cycle name') }} *</label><input name="name" class="form-control" required placeholder="FY 2026-27 Annual" value="{{ old('name', $edit->name ?? '') }}"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Period start') }} *</label><input type="date" name="start_date" class="form-control" required value="{{ old('start_date', $edit->start_date ?? '') }}"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Period end') }} *</label><input type="date" name="end_date" class="form-control" required value="{{ old('end_date', $edit->end_date ?? '') }}"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Status') }}</label>
                        <select name="status" class="form-control">@foreach(['draft','active','closed'] as $s)<option value="{{ $s }}" @selected(($edit->status ?? 'draft') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
                    <div class="col-md-2 form-group"><label>{{ __('Self review due') }}</label><input type="date" name="self_review_due" class="form-control" value="{{ $edit->self_review_due ?? '' }}"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Peer review due') }}</label><input type="date" name="peer_review_due" class="form-control" value="{{ $edit->peer_review_due ?? '' }}"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Manager review due') }}</label><input type="date" name="manager_review_due" class="form-control" value="{{ $edit->manager_review_due ?? '' }}"></div>
                    <div class="col-md-6 form-group"><label>{{ __('Rating criteria / KPIs (one per line, rated 1-5)') }}</label>
                        <textarea name="criteria_text" class="form-control" rows="3" placeholder="Job Knowledge&#10;Quality of Work&#10;Productivity">{{ $edit ? implode("\n", $edit->criteriaList()) : '' }}</textarea>
                        <small class="text-muted">{{ __('Leave blank for default criteria.') }}</small></div>
                </div>
                <button class="btn btn-primary">{{ __('Save') }}</button>
                @if($edit)<a href="{{ route('hrms.performance.cycles') }}" class="btn btn-light">{{ __('Cancel') }}</a>@endif
            </form>
        </div>
        <div class="hrms-card">
            <table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Cycle') }}</th><th>{{ __('Branch') }}</th><th>{{ __('Period') }}</th><th>{{ __('Participants') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @forelse($cycles as $c)
                    <tr><td>{{ $c->name }}</td><td>{{ $c->company->company_name ?? '' }}</td><td>{{ $c->start_date }} &rarr; {{ $c->end_date }}</td><td>{{ $c->participants_count }}</td>
                        <td>@include('hrms._status', ['s' => $c->status])</td>
                        <td class="text-nowrap"><a href="{{ route('hrms.performance.cycle', $c->id) }}" class="btn btn-sm btn-info">{{ __('Manage') }}</a>
                            <a href="{{ route('hrms.performance.cycles', ['edit' => $c->id]) }}" class="btn btn-sm btn-primary"><i class="fa fa-pencil"></i></a>
                            <form method="POST" action="{{ route('hrms.performance.cycle.delete', $c->id) }}" class="hrms-inline" onsubmit="return confirm('{{ __('Delete cycle and all its reviews?') }}')">@csrf<button class="btn btn-sm btn-danger"><i class="fa fa-trash"></i></button></form></td></tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">{{ __('No appraisal cycles yet') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
