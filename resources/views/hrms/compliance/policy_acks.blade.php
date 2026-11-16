@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <a href="{{ route('hrms.policies.index') }}" class="btn btn-light mb-3"><i class="fa fa-arrow-left"></i> {{ __('Back') }}</a>
        <div class="hrms-card">
            <h4>{{ $policy->title }} &mdash; {{ __('Acknowledgements') }} ({{ $acks->count() }} / {{ $employees->count() }})</h4>
            <table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Employee') }}</th><th>{{ __('Emp ID') }}</th><th>{{ __('Status') }}</th><th>{{ __('Acknowledged at') }}</th></tr></thead>
                <tbody>
                @foreach($employees as $e)
                    @php $a = $acks[$e->id] ?? null; @endphp
                    <tr><td>{{ $e->first_name }} {{ $e->last_name }}</td><td>{{ $e->staff_id }}</td>
                        <td>@if($a)<span class="hrms-badge success">{{ __('Acknowledged') }}</span>@else<span class="hrms-badge warning">{{ __('Pending') }}</span>@endif</td>
                        <td>{{ $a ? \Carbon\Carbon::parse($a->acknowledged_at)->format('d M Y H:i') : '-' }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
