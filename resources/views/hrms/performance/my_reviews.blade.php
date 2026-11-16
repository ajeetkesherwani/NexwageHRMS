@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        @include('hrms.performance._nav')
        <div class="hrms-card">
            <h4>{{ __('Reviews assigned to me') }}</h4>
            <table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Cycle') }}</th><th>{{ __('Type') }}</th><th>{{ __('Employee') }}</th><th>{{ __('Due') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @forelse($reviews as $r)
                    @php $due = $r->review_type === 'self' ? $r->cycle->self_review_due : ($r->review_type === 'peer' ? $r->cycle->peer_review_due : $r->cycle->manager_review_due); @endphp
                    <tr><td>{{ $r->cycle->name }}</td>
                        <td><span class="hrms-badge info">{{ $r->review_type === 'self' ? __('Self-assessment') : ucfirst($r->review_type) . ' ' . __('review') }}</span></td>
                        <td>{{ $r->employee->first_name ?? '' }} {{ $r->employee->last_name ?? '' }}</td>
                        <td>{{ $due ?: '-' }}</td>
                        <td>@include('hrms._status', ['s' => $r->status])</td>
                        <td><a href="{{ route('hrms.performance.review.form', $r->id) }}" class="btn btn-sm {{ $r->status === 'pending' ? 'btn-primary' : 'btn-light' }}">{{ $r->status === 'pending' ? __('Fill review') : __('View') }}</a></td></tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">{{ __('No reviews pending') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($mine->count())
        <div class="hrms-card">
            <h4>{{ __('My appraisal status') }}</h4>
            <table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Cycle') }}</th><th>{{ __('Stage') }}</th><th>{{ __('Final rating') }}</th><th>{{ __('HR comments') }}</th></tr></thead>
                <tbody>
                @foreach($mine as $m)
                    <tr><td>{{ $m->cycle->name }}</td><td>@include('hrms._status', ['s' => $m->stage])</td>
                        <td>{{ $m->stage === 'completed' ? $m->final_rating : '-' }}</td><td>{{ $m->stage === 'completed' ? $m->hr_comments : '' }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</section>
@endsection
