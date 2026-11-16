@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="row mb-3">
            <div class="col-md-3"><div class="hrms-stat"><div class="n">{{ $summary['total'] }}</div>{{ __('Total assets') }}</div></div>
            <div class="col-md-3"><div class="hrms-stat"><div class="n text-primary">{{ $summary['assigned'] }}</div>{{ __('Currently assigned') }}</div></div>
            <div class="col-md-3"><div class="hrms-stat"><div class="n text-warning">{{ $summary['overdue'] }}</div>{{ __('Return overdue') }}</div></div>
            <div class="col-md-3"><div class="hrms-stat"><div class="n text-danger">{{ $summary['lost'] }}</div>{{ __('Lost / damaged') }}</div></div>
        </div>
        <div class="hrms-card">
            <h4>{{ __('Assign Asset') }}</h4>
            <form method="POST" action="{{ route('hrms.asset_assignments.assign') }}">@csrf
                <div class="row">
                    <div class="col-md-3 form-group"><label>{{ __('Asset') }} *</label>
                        <select name="asset_id" class="form-control selectpicker" data-live-search="true" required>
                            @forelse($freeAssets as $a)<option value="{{ $a->id }}">{{ $a->asset_name }} {{ $a->asset_code ? '('.$a->asset_code.')' : '' }}</option>@empty<option value="">{{ __('No free assets') }}</option>@endforelse
                        </select>
                        @if(Route::has('assets.index'))<small><a href="{{ route('assets.index') }}">{{ __('Manage assets') }}</a></small>@endif</div>
                    <div class="col-md-3 form-group"><label>{{ __('Employee') }} *</label>
                        <select name="employee_id" class="form-control selectpicker" data-live-search="true" required>
                            @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->first_name }} {{ $e->last_name }} ({{ $e->staff_id }})</option>@endforeach</select></div>
                    <div class="col-md-2 form-group"><label>{{ __('Assigned on') }} *</label><input type="date" name="assigned_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                    <div class="col-md-2 form-group"><label>{{ __('Expected return') }}</label><input type="date" name="expected_return_date" class="form-control"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Condition') }}</label><select name="condition_on_assign" class="form-control"><option>New</option><option>Good</option><option>Fair</option><option>Used</option></select></div>
                    <div class="col-md-9 form-group"><input name="remarks" class="form-control" placeholder="{{ __('Remarks / accessories given') }}"></div>
                    <div class="col-md-3 form-group"><button class="btn btn-primary btn-block">{{ __('Assign') }}</button></div>
                </div>
            </form>
        </div>
        <div class="hrms-card">
            <h4>{{ __('Asset Assignment & Return Report') }}</h4>
            <form method="GET" class="form-inline mb-3">
                <select name="status" class="form-control mr-2"><option value="">{{ __('All statuses') }}</option>@foreach(['assigned','returned','lost','damaged'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
                <select name="employee_id" class="form-control mr-2"><option value="">{{ __('All employees') }}</option>@foreach($employees as $e)<option value="{{ $e->id }}" @selected(request('employee_id') == $e->id)>{{ $e->first_name }} {{ $e->last_name }}</option>@endforeach</select>
                <input type="date" name="from" class="form-control mr-2" value="{{ request('from') }}">
                <input type="date" name="to" class="form-control mr-2" value="{{ request('to') }}">
                <button class="btn btn-secondary mr-2">{{ __('Filter') }}</button>
                <button class="btn btn-success" name="export" value="csv"><i class="fa fa-file-excel-o"></i> {{ __('Export CSV') }}</button>
            </form>
            <div class="table-responsive"><table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Asset') }}</th><th>{{ __('Employee') }}</th><th>{{ __('Assigned') }}</th><th>{{ __('Expected return') }}</th><th>{{ __('Returned') }}</th><th>{{ __('Condition') }}</th><th>{{ __('Status') }}</th><th>{{ __('Return') }}</th></tr></thead>
                <tbody>
                @forelse($rows as $r)
                    @php $overdue = $r->status === 'assigned' && $r->expected_return_date && \Carbon\Carbon::parse($r->expected_return_date)->isPast(); @endphp
                    <tr><td>{{ $r->asset->asset_name ?? '#'.$r->asset_id }}<br><small class="text-muted">{{ $r->asset->asset_code ?? '' }} {{ $r->asset->serial_number ?? '' }}</small></td>
                        <td>{{ $r->employee->first_name ?? '' }} {{ $r->employee->last_name ?? '' }}</td>
                        <td>{{ $r->assigned_date }}</td>
                        <td class="{{ $overdue ? 'text-danger font-weight-bold' : '' }}">{{ $r->expected_return_date ?: '-' }}</td>
                        <td>{{ $r->returned_date ?: '-' }}</td>
                        <td>{{ $r->condition_on_assign }} @if($r->condition_on_return)&rarr; {{ $r->condition_on_return }}@endif</td>
                        <td>@include('hrms._status', ['s' => $r->status]) @if($r->remarks)<br><small>{{ $r->remarks }}</small>@endif</td>
                        <td style="min-width:260px">
                            @if($r->status === 'assigned')
                                <form method="POST" action="{{ route('hrms.asset_assignments.return', $r->id) }}" class="form-inline">@csrf
                                    <input type="date" name="returned_date" class="form-control form-control-sm mr-1" value="{{ now()->toDateString() }}" required>
                                    <select name="status" class="form-control form-control-sm mr-1"><option value="returned">{{ __('Returned') }}</option><option value="damaged">{{ __('Damaged') }}</option><option value="lost">{{ __('Lost') }}</option></select>
                                    <select name="condition_on_return" class="form-control form-control-sm mr-1"><option>Good</option><option>Fair</option><option>Poor</option></select>
                                    <button class="btn btn-sm btn-success">{{ __('Save') }}</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('hrms.asset_assignments.delete', $r->id) }}" class="hrms-inline" onsubmit="return confirm('{{ __('Delete this record?') }}')">@csrf<button class="btn btn-sm btn-light"><i class="fa fa-trash"></i></button></form>
                            @endif
                        </td></tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted">{{ __('No records') }}</td></tr>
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
