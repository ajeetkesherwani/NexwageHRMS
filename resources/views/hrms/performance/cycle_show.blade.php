@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        @include('hrms.performance._nav')
        <div class="hrms-card">
            <h4>{{ $cycle->name }} @include('hrms._status', ['s' => $cycle->status])</h4>
            <p class="text-muted mb-1">{{ $cycle->start_date }} &rarr; {{ $cycle->end_date }} |
                {{ __('Self due') }}: {{ $cycle->self_review_due ?: '-' }} | {{ __('Peer due') }}: {{ $cycle->peer_review_due ?: '-' }} | {{ __('Manager due') }}: {{ $cycle->manager_review_due ?: '-' }}</p>
            <p class="small mb-0"><b>{{ __('Workflow') }}:</b> {{ implode(' → ', $stages) }}.
                {{ __('Stages advance automatically as reviews are submitted. Reviewers fill their forms under "My Reviews". Set cycle status to Active to open reviews.') }}</p>
        </div>

        <div class="hrms-card">
            <h5>{{ __('Add participants') }}</h5>
            <form method="POST" action="{{ route('hrms.performance.participants.add', $cycle->id) }}" class="form-row">@csrf
                <div class="col-md-9"><select name="employee_ids[]" class="form-control selectpicker" multiple data-live-search="true" data-actions-box="true" required>
                    @foreach($available as $e)<option value="{{ $e->id }}">{{ $e->first_name }} {{ $e->last_name }} ({{ $e->staff_id }})</option>@endforeach
                </select></div>
                <div class="col-md-3"><button class="btn btn-primary btn-block">{{ __('Add & create self/manager reviews') }}</button></div>
            </form>
        </div>

        <div class="hrms-card">
            <div class="table-responsive"><table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Employee') }}</th><th>{{ __('Stage') }}</th><th>{{ __('Reviews') }}</th><th>{{ __('Self') }}</th><th>{{ __('Peer') }}</th><th>{{ __('Manager') }}</th><th>{{ __('Final') }}</th><th>{{ __('Manage') }}</th></tr></thead>
                <tbody>
                @forelse($participants as $p)
                    <tr>
                        <td>{{ $p->employee->first_name ?? '' }} {{ $p->employee->last_name ?? '' }}<br><small class="text-muted">{{ $p->employee->designation->designation_name ?? '' }}</small></td>
                        <td>@include('hrms._status', ['s' => $p->stage])</td>
                        <td style="min-width:200px">
                            @foreach($p->reviews as $r)
                                <div class="small">
                                    <span class="hrms-badge">{{ ucfirst($r->review_type) }}</span>
                                    {{ $r->reviewer->first_name ?? ('#'.$r->reviewer_id) }}
                                    @if($r->status === 'submitted')<a href="{{ route('hrms.performance.review.show', $r->id) }}" class="text-success"><i class="fa fa-check"></i> {{ $r->overall_rating }}</a>
                                    @else<span class="text-warning">{{ __('pending') }}</span>@endif
                                </div>
                            @endforeach
                        </td>
                        <td>{{ $p->self_rating ?? '-' }}</td><td>{{ $p->peer_rating ?? '-' }}</td><td>{{ $p->manager_rating ?? '-' }}</td>
                        <td><b>{{ $p->final_rating ?? '-' }}</b></td>
                        <td style="min-width:300px">
                            <form method="POST" action="{{ route('hrms.performance.participant.update', $p->id) }}" class="mb-1">@csrf
                                <div class="form-row">
                                    <div class="col"><select name="manager_id" class="form-control form-control-sm" title="{{ __('Manager') }}"><option value="">{{ __('-- manager --') }}</option>
                                        @foreach($employees as $e)@if($e->id != $p->employee_id)<option value="{{ $e->id }}" @selected($p->manager_id == $e->id)>{{ $e->first_name }} {{ $e->last_name }}</option>@endif @endforeach</select></div>
                                    <div class="col"><select name="peer_ids[]" class="form-control form-control-sm selectpicker" multiple data-live-search="true" title="{{ __('Add peers') }}">
                                        @foreach($employees as $e)@if($e->id != $p->employee_id)<option value="{{ $e->id }}">{{ $e->first_name }} {{ $e->last_name }}</option>@endif @endforeach</select></div>
                                    <div class="col-auto"><button class="btn btn-sm btn-secondary">{{ __('Save') }}</button></div>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('hrms.performance.participant.finalize', $p->id) }}" class="form-inline">@csrf
                                <input type="number" name="final_rating" step="0.01" min="0" max="5" class="form-control form-control-sm mr-1" style="width:80px" placeholder="{{ __('Final') }}" value="{{ $p->final_rating ?? $p->manager_rating }}" required>
                                <input name="hr_comments" class="form-control form-control-sm mr-1" style="width:120px" placeholder="{{ __('HR comments') }}" value="{{ $p->hr_comments }}">
                                <button class="btn btn-sm btn-success">{{ __('Finalize') }}</button>
                            </form>
                            <a class="small" href="{{ route('hrms.performance.increments', ['employee_id' => $p->employee_id, 'cycle_id' => $cycle->id]) }}">{{ __('Recommend increment / promotion') }}</a> |
                            <form method="POST" action="{{ route('hrms.performance.participant.remove', $p->id) }}" class="hrms-inline" onsubmit="return confirm('{{ __('Remove participant and their reviews?') }}')">@csrf<button class="btn btn-link btn-sm text-danger p-0">{{ __('Remove') }}</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted">{{ __('No participants yet') }}</td></tr>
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
