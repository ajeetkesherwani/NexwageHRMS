@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="hrms-card">
            <h4>{{ __('Upload Document') }}</h4>
            <form method="POST" action="{{ route('hrms.library.store') }}" enctype="multipart/form-data">@csrf
                <div class="row">
                    <div class="col-md-3 form-group"><label>{{ __('Branch') }} *</label>
                        <select name="company_id" class="form-control">@foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->company_name }}</option>@endforeach</select></div>
                    <div class="col-md-3 form-group"><label>{{ __('Employee (optional)') }}</label>
                        <select name="employee_id" class="form-control selectpicker" data-live-search="true"><option value="">{{ __('Company document') }}</option>
                            @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->first_name }} {{ $e->last_name }} ({{ $e->staff_id }})</option>@endforeach</select></div>
                    <div class="col-md-3 form-group"><label>{{ __('Title') }} *</label><input name="title" class="form-control" required></div>
                    <div class="col-md-3 form-group"><label>{{ __('Category') }}</label><input name="category" class="form-control" list="docCats" placeholder="NDA, Contract, License...">
                        <datalist id="docCats"><option>NDA</option><option>Contract</option><option>Offer Letter</option><option>License</option><option>Certificate</option><option>Agreement</option><option>Policy</option></datalist></div>
                    <div class="col-md-3 form-group"><label>{{ __('Expiry date') }}</label><input type="date" name="expiry_date" class="form-control"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Remind days before') }}</label><input type="number" name="reminder_days" class="form-control" value="30"></div>
                    <div class="col-md-4 form-group"><label>{{ __('Attachment') }} * (max 20MB)</label><input type="file" name="file" class="form-control-file" required></div>
                    <div class="col-md-3 form-group pt-4"><button class="btn btn-primary btn-block">{{ __('Upload') }}</button></div>
                </div>
            </form>
        </div>
        <div class="hrms-card">
            <form method="GET" class="form-inline mb-3">
                <input name="q" class="form-control mr-2" placeholder="{{ __('Search title') }}" value="{{ request('q') }}">
                <select name="employee_id" class="form-control mr-2"><option value="">{{ __('All') }}</option>@foreach($employees as $e)<option value="{{ $e->id }}" @selected(request('employee_id') == $e->id)>{{ $e->first_name }} {{ $e->last_name }}</option>@endforeach</select>
                <label class="mr-2"><input type="checkbox" name="trashed" value="1" @checked($trashed)> {{ __('Show trash') }}</label>
                <button class="btn btn-secondary">{{ __('Filter') }}</button>
            </form>
            <div class="table-responsive"><table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Title') }}</th><th>{{ __('Category') }}</th><th>{{ __('Employee') }}</th><th>{{ __('Version') }}</th><th>{{ __('Expiry') }}</th><th>{{ __('Updated') }}</th><th></th></tr></thead>
                <tbody>
                @forelse($docs as $d)
                    <tr><td>{{ $d->title }}</td><td>{{ $d->category }}</td><td>{{ $d->employee ? $d->employee->first_name . ' ' . $d->employee->last_name : __('Company') }}</td>
                        <td><span class="hrms-badge info">v{{ $d->current_version }}</span></td>
                        <td>@if($d->expiry_date)<span class="{{ \Carbon\Carbon::parse($d->expiry_date)->isPast() ? 'text-danger' : '' }}">{{ $d->expiry_date }}</span>@else - @endif</td>
                        <td>{{ $d->updated_at->format('d M Y') }}</td>
                        <td class="text-nowrap">
                            @if($trashed)
                                <form method="POST" action="{{ route('hrms.library.undelete', $d->id) }}" class="hrms-inline">@csrf<button class="btn btn-sm btn-success">{{ __('Restore') }}</button></form>
                            @else
                                <a href="{{ route('hrms.library.download', $d->id) }}" class="btn btn-sm btn-success"><i class="fa fa-download"></i></a>
                                <a href="{{ route('hrms.library.show', $d->id) }}" class="btn btn-sm btn-info">{{ __('Versions & audit') }}</a>
                            @endif
                        </td></tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted">{{ __('No documents') }}</td></tr>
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
