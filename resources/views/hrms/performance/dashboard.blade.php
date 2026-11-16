@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        @include('hrms.performance._nav')
        <div class="hrms-card">
            <form method="GET" class="form-inline">
                <h4 class="mb-0 mr-3">{{ __('Performance Rating Dashboard') }}</h4>
                <select name="cycle_id" class="form-control" onchange="this.form.submit()">
                    @forelse($cycles as $c)<option value="{{ $c->id }}" @selected($cycle && $cycle->id === $c->id)>{{ $c->name }}</option>@empty<option>{{ __('No cycles') }}</option>@endforelse
                </select>
            </form>
        </div>
        @if($cycle)
        <div class="row">
            <div class="col-md-3"><div class="hrms-stat"><div class="n">{{ $participants->count() }}</div>{{ __('Participants') }}</div></div>
            <div class="col-md-3"><div class="hrms-stat"><div class="n text-primary">{{ $avg ?? '-' }}</div>{{ __('Average rating (out of 5)') }}</div></div>
            <div class="col-md-3"><div class="hrms-stat"><div class="n text-success">{{ $stageCounts['completed'] ?? 0 }}</div>{{ __('Completed') }}</div></div>
            <div class="col-md-3"><div class="hrms-stat"><div class="n text-warning">{{ $participants->count() - ($stageCounts['completed'] ?? 0) }}</div>{{ __('In progress') }}</div></div>
        </div>
        <div class="row mt-3">
            <div class="col-md-4"><div class="hrms-card"><h5>{{ __('Rating distribution') }}</h5><canvas id="distChart" height="220"></canvas></div></div>
            <div class="col-md-4"><div class="hrms-card"><h5>{{ __('Average by department') }}</h5><canvas id="deptChart" height="220"></canvas></div></div>
            <div class="col-md-4"><div class="hrms-card"><h5>{{ __('Workflow stage') }}</h5><canvas id="stageChart" height="220"></canvas></div></div>
        </div>
        <div class="hrms-card">
            <h5>{{ __('Employee ratings') }}</h5>
            <div class="table-responsive"><table class="table table-sm hrms-table">
                <thead><tr><th>#</th><th>{{ __('Employee') }}</th><th>{{ __('Department') }}</th><th>{{ __('Self') }}</th><th>{{ __('Peer') }}</th><th>{{ __('Manager') }}</th><th>{{ __('Final / Current') }}</th><th>{{ __('Stage') }}</th><th></th></tr></thead>
                <tbody>
                @foreach($participants as $i => $p)
                    @php $s = $score($p); @endphp
                    <tr><td>{{ $i + 1 }}</td><td>{{ $p->employee->first_name ?? '' }} {{ $p->employee->last_name ?? '' }}</td>
                        <td>{{ $p->employee->department->department_name ?? '-' }}</td>
                        <td>{{ $p->self_rating ?? '-' }}</td><td>{{ $p->peer_rating ?? '-' }}</td><td>{{ $p->manager_rating ?? '-' }}</td>
                        <td><b>{{ $s ?? '-' }}</b>
                            @if($s !== null)<div class="progress" style="height:5px"><div class="progress-bar {{ $s >= 3.5 ? 'bg-success' : ($s >= 2.5 ? 'bg-info' : 'bg-danger') }}" style="width:{{ $s * 20 }}%"></div></div>@endif</td>
                        <td>@include('hrms._status', ['s' => $p->stage])</td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route('hrms.performance.increments', ['employee_id' => $p->employee_id, 'cycle_id' => $cycle->id]) }}">{{ __('Recommend') }}</a></td></tr>
                @endforeach
                </tbody>
            </table></div>
        </div>
        @endif
    </div>
</section>
@endsection
@if($cycle)
@push('scripts')
<script>
    (function () {
        if (!window.Chart) return;
        var opts = {responsive: true, legend: {display: false}, scales: {yAxes: [{ticks: {beginAtZero: true, precision: 0}}]}};
        new Chart(document.getElementById('distChart'), {type: 'bar', data: {labels: @json(array_keys($buckets)), datasets: [{data: @json(array_values($buckets)), backgroundColor: ['#1e7b3a','#4caf50','#2f80d1','#f0a020','#d9534f']}]}, options: opts});
        new Chart(document.getElementById('deptChart'), {type: 'horizontalBar', data: {labels: @json($byDept->keys()), datasets: [{data: @json($byDept->values()), backgroundColor: '#2f80d1'}]}, options: {responsive: true, legend: {display: false}, scales: {xAxes: [{ticks: {min: 0, max: 5}}]}}});
        new Chart(document.getElementById('stageChart'), {type: 'doughnut', data: {labels: @json(array_values($stages)), datasets: [{data: @json(array_values($stageCounts->all())), backgroundColor: ['#9fb8d6','#6fa8dc','#2f80d1','#f0a020','#1e7b3a']}]}, options: {responsive: true}});
    })();
</script>
@endpush
@endif
