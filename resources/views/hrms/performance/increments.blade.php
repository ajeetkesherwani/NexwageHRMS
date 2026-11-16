@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        @include('hrms.performance._nav')
        @can('manage-performance-reviews')
        <div class="hrms-card">
            <h4>{{ __('Recommend Promotion / Increment') }}</h4>
            <form method="POST" action="{{ route('hrms.performance.increment.store') }}">@csrf
                <div class="row">
                    <div class="col-md-3 form-group"><label>{{ __('Employee') }} *</label>
                        <select name="employee_id" class="form-control selectpicker" data-live-search="true" required>
                            <option value="">--</option>
                            @foreach($employees as $e)<option value="{{ $e->id }}" @selected(($prefill['employee_id'] ?? null) == $e->id)>{{ $e->first_name }} {{ $e->last_name }} ({{ $e->staff_id }})</option>@endforeach</select></div>
                    <div class="col-md-3 form-group"><label>{{ __('Appraisal cycle') }}</label>
                        <select name="cycle_id" class="form-control"><option value="">--</option>@foreach($cycles as $c)<option value="{{ $c->id }}" @selected(($prefill['cycle_id'] ?? null) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                    <div class="col-md-2 form-group"><label>{{ __('Type') }}</label>
                        <select name="recommendation_type" class="form-control"><option value="increment">{{ __('Increment') }}</option><option value="promotion">{{ __('Promotion') }}</option><option value="both">{{ __('Promotion + Increment') }}</option></select></div>
                    <div class="col-md-2 form-group"><label>{{ __('Current annual CTC') }}</label><input type="number" step="0.01" name="current_ctc" class="form-control" placeholder="{{ __('auto: basic x 12') }}"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Increment %') }}</label><input type="number" step="0.01" min="0" name="increment_percent" class="form-control" value="0"></div>
                    <div class="col-md-3 form-group"><label>{{ __('New designation') }}</label>
                        <select name="recommended_designation_id" class="form-control"><option value="">--</option>@foreach($designations as $d)<option value="{{ $d->id }}">{{ $d->designation_name }}</option>@endforeach</select></div>
                    <div class="col-md-2 form-group"><label>{{ __('Effective date') }}</label><input type="date" name="effective_date" class="form-control"></div>
                    <div class="col-md-7 form-group"><label>{{ __('Justification') }}</label><input name="justification" class="form-control"></div>
                </div>
                <button class="btn btn-primary">{{ __('Submit for approval') }}</button>
            </form>
        </div>
        @endcan
        <div class="hrms-card">
            <h4>{{ __('Recommendations') }}</h4>
            <div class="table-responsive"><table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Employee') }}</th><th>{{ __('Type') }}</th><th>{{ __('Current CTC') }}</th><th>%</th><th>{{ __('Recommended CTC') }}</th><th>{{ __('Designation') }}</th><th>{{ __('Effective') }}</th><th>{{ __('Status') }}</th><th>{{ __('Action') }}</th></tr></thead>
                <tbody>
                @forelse($rows as $r)
                    <tr>
                        <td>{{ $r->employee->first_name ?? '' }} {{ $r->employee->last_name ?? '' }}<br><small class="text-muted">{{ $r->cycle->name ?? '' }}</small></td>
                        <td>{{ ucfirst($r->recommendation_type) }}</td>
                        <td>{{ number_format($r->current_ctc, 2) }}</td><td>{{ $r->increment_percent }}</td><td><b>{{ number_format($r->recommended_ctc, 2) }}</b></td>
                        <td>{{ $r->currentDesignation->designation_name ?? '-' }} @if($r->recommendedDesignation)&rarr; <b>{{ $r->recommendedDesignation->designation_name }}</b>@endif</td>
                        <td>{{ $r->effective_date ?: '-' }}</td>
                        <td>@include('hrms._status', ['s' => $r->status]) @if($r->remarks)<br><small>{{ $r->remarks }}</small>@endif</td>
                        <td style="min-width:220px">
                            @if($r->status === 'pending')
                                @can('approve-increments')
                                <form method="POST" action="{{ route('hrms.performance.increment.decide', $r->id) }}">@csrf
                                    <input name="remarks" class="form-control form-control-sm mb-1" placeholder="{{ __('Remarks') }}">
                                    @if($r->recommended_designation_id)<label class="small d-block"><input type="checkbox" name="apply_designation" value="1"> {{ __('Update employee designation on approval') }}</label>@endif
                                    <button name="decision" value="approved" class="btn btn-sm btn-success">{{ __('Approve') }}</button>
                                    <button name="decision" value="rejected" class="btn btn-sm btn-danger">{{ __('Reject') }}</button>
                                </form>
                                @endcan
                                @can('manage-performance-reviews')
                                <form method="POST" action="{{ route('hrms.performance.increment.delete', $r->id) }}" class="hrms-inline" onsubmit="return confirm('{{ __('Delete?') }}')">@csrf<button class="btn btn-link btn-sm text-danger p-0">{{ __('Delete') }}</button></form>
                                @endcan
                            @elseif($r->promotion_id)
                                <small class="text-success">{{ __('Promotion record created') }}</small>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted">{{ __('No recommendations yet') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
            <small class="text-muted">{{ __('Approved increments are recorded here for the payroll team; revise the salary structure from the employee profile when effective.') }}</small>
        </div>
    </div>
</section>
@endsection
@push('scripts')
<script>$(function(){ if ($.fn.selectpicker) { $('.selectpicker').selectpicker('refresh'); } });</script>
@endpush
