@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        @php
            $today = \Carbon\Carbon::today();
            $active = $rows->whereIn('status', ['on_probation','extended']);
            $dueSoon = $active->filter(fn($r) => \Carbon\Carbon::parse($r->effectiveEnd())->lte($today->copy()->addDays(30)));
        @endphp
        <div class="row mb-3">
            <div class="col-md-3"><div class="hrms-stat"><div class="n">{{ $active->count() }}</div>{{ __('On probation') }}</div></div>
            <div class="col-md-3"><div class="hrms-stat"><div class="n text-warning">{{ $dueSoon->count() }}</div>{{ __('Confirmation due in 30 days') }}</div></div>
            <div class="col-md-3"><div class="hrms-stat"><div class="n text-success">{{ $rows->where('status','confirmed')->count() }}</div>{{ __('Confirmed') }}</div></div>
            <div class="col-md-3"><div class="hrms-stat"><div class="n text-danger">{{ $rows->where('status','terminated')->count() }}</div>{{ __('Not confirmed') }}</div></div>
        </div>

        <div class="hrms-card">
            <h4>{{ __('Place employees on probation') }}</h4>
            <form method="POST" action="{{ route('hrms.probation.store') }}">@csrf
                <div class="row">
                    <div class="col-md-6 form-group"><label>{{ __('Employees') }} *</label>
                        <select name="employee_ids[]" class="form-control selectpicker" multiple data-live-search="true" data-actions-box="true" required>
                            @foreach($untracked as $e)<option value="{{ $e->id }}">{{ $e->first_name }} {{ $e->last_name }} ({{ $e->staff_id }}) - {{ __('joined') }} {{ $e->joining_date }}</option>@endforeach
                        </select></div>
                    <div class="col-md-2 form-group"><label>{{ __('Months') }} *</label><input type="number" name="months" class="form-control" value="6" min="1" max="36" required></div>
                    <div class="col-md-2 form-group"><label>{{ __('Start date') }}</label><input type="date" name="probation_start" class="form-control"><small class="text-muted">{{ __('Blank = joining date') }}</small></div>
                    <div class="col-md-2 form-group pt-4"><button class="btn btn-primary btn-block">{{ __('Add') }}</button></div>
                </div>
            </form>
        </div>

        <div class="hrms-card">
            <h4>{{ __('Probation & Confirmation Management') }}</h4>
            <div class="table-responsive"><table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Employee') }}</th><th>{{ __('Start') }}</th><th>{{ __('End') }}</th><th>{{ __('Days left') }}</th><th>{{ __('Status') }}</th><th>{{ __('Decision') }}</th></tr></thead>
                <tbody>
                @forelse($rows as $r)
                    @php $end = \Carbon\Carbon::parse($r->effectiveEnd()); $left = $today->diffInDays($end, false); @endphp
                    <tr>
                        <td>{{ $r->employee->first_name ?? '' }} {{ $r->employee->last_name ?? '' }}<br><small class="text-muted">{{ $r->employee->designation->designation_name ?? '' }}</small></td>
                        <td>{{ $r->probation_start }}</td>
                        <td>{{ $end->toDateString() }} @if($r->extended_till)<br><small class="text-warning">{{ __('extended') }}</small>@endif</td>
                        <td>@if(in_array($r->status, ['on_probation','extended']))<span class="{{ $left < 0 ? 'text-danger' : ($left <= 30 ? 'text-warning' : '') }}">{{ $left < 0 ? __('Overdue by :d', ['d' => abs($left)]) : $left }}</span>@else - @endif</td>
                        <td>@include('hrms._status', ['s' => $r->status])
                            @if($r->confirmation_date)<br><small>{{ __('Confirmed on') }} {{ $r->confirmation_date }}</small>@endif</td>
                        <td>
                            @if(in_array($r->status, ['on_probation','extended']))
                                <form method="POST" action="{{ route('hrms.probation.decide', $r->id) }}" class="form-inline">@csrf
                                    <select name="action" class="form-control form-control-sm mr-1" onchange="this.form.querySelector('.ext').style.display = this.value==='extend' ? 'inline-block':'none'">
                                        <option value="confirm">{{ __('Confirm') }}</option><option value="extend">{{ __('Extend') }}</option><option value="terminate">{{ __('Not confirmed') }}</option></select>
                                    <input type="date" name="extended_till" class="form-control form-control-sm mr-1 ext" style="display:none">
                                    <input type="date" name="confirmation_date" class="form-control form-control-sm mr-1" title="{{ __('Confirmation date') }}" value="{{ $end->copy()->addDay()->toDateString() }}">
                                    @if($templates->count() > 1)<select name="template_id" class="form-control form-control-sm mr-1">@foreach($templates as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>@endif
                                    <input name="review_notes" class="form-control form-control-sm mr-1" placeholder="{{ __('Notes') }}">
                                    <button class="btn btn-sm btn-primary">{{ __('Apply') }}</button>
                                </form>
                            @else
                                @if($r->letter_body)<a class="btn btn-sm btn-success" href="{{ route('hrms.probation.letter', $r->id) }}"><i class="fa fa-download"></i> {{ __('Confirmation letter') }}</a>@endif
                                <form method="POST" action="{{ route('hrms.probation.decide', $r->id) }}" class="hrms-inline">@csrf<input type="hidden" name="action" value="reopen"><button class="btn btn-sm btn-light">{{ __('Reopen') }}</button></form>
                            @endif
                            <form method="POST" action="{{ route('hrms.probation.delete', $r->id) }}" class="hrms-inline" onsubmit="return confirm('{{ __('Delete?') }}')">@csrf<button class="btn btn-sm btn-light"><i class="fa fa-trash"></i></button></form>
                            @if($r->review_notes)<div class="small text-muted">{{ $r->review_notes }}</div>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">{{ __('No probation records') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</section>
@endsection
@push('scripts')
<script>$(function(){ if ($.fn.selectpicker) { $('.selectpicker').selectpicker('refresh'); } });</script>
@endpush
