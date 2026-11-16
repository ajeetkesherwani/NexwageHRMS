@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <a href="{{ route('hrms.onboarding.index') }}" class="btn btn-light mb-3"><i class="fa fa-arrow-left"></i> {{ __('Back') }}</a>
        <div class="row">
            <div class="col-md-4">
                <div class="hrms-card">
                    <h4>{{ $onboarding->candidate_name }}</h4>
                    <p class="mb-1"><i class="fa fa-envelope"></i> {{ $onboarding->email ?: '-' }}</p>
                    <p class="mb-1"><i class="fa fa-phone"></i> {{ $onboarding->phone ?: '-' }}</p>
                    <p class="mb-1"><i class="fa fa-building"></i> {{ $onboarding->company->company_name ?? '' }}</p>
                    @if($onboarding->offerLetter)<p class="mb-1"><a href="{{ route('hrms.offers.show', $onboarding->offer_letter_id) }}">{{ __('Offer letter') }} {{ $onboarding->offerLetter->reference_no }}</a></p>@endif
                    @php $pct = $onboarding->progress(); @endphp
                    <div class="progress my-2"><div class="progress-bar bg-success" style="width: {{ $pct }}%">{{ $pct }}%</div></div>
                    <hr>
                    <form method="POST" action="{{ route('hrms.onboarding.update', $onboarding->id) }}">@csrf
                        <div class="form-group"><label>{{ __('Status') }}</label>
                            <select name="status" class="form-control">@foreach(['pre_boarding','in_progress','completed','cancelled'] as $s)<option value="{{ $s }}" @selected($onboarding->status === $s)>{{ ucwords(str_replace('_',' ',$s)) }}</option>@endforeach</select></div>
                        <div class="form-group"><label>{{ __('Linked employee record') }}</label>
                            <select name="employee_id" class="form-control"><option value="">--</option>
                                @foreach($employees as $e)<option value="{{ $e->id }}" @selected($onboarding->employee_id == $e->id)>{{ $e->first_name }} {{ $e->last_name }} ({{ $e->staff_id }})</option>@endforeach</select>
                            <small class="text-muted">{{ __('Create the employee from Employees > Employee Lists, then link here.') }}</small></div>
                        <div class="form-group"><label>{{ __('Joining Date') }}</label><input type="date" name="joining_date" class="form-control" value="{{ $onboarding->joining_date }}"></div>
                        <div class="form-group"><label>{{ __('Notes') }}</label><textarea name="notes" class="form-control" rows="2">{{ $onboarding->notes }}</textarea></div>
                        <button class="btn btn-primary btn-block">{{ __('Update') }}</button>
                    </form>
                    <form method="POST" action="{{ route('hrms.onboarding.delete', $onboarding->id) }}" class="mt-2" onsubmit="return confirm('{{ __('Delete this onboarding?') }}')">@csrf
                        <button class="btn btn-outline-danger btn-block btn-sm">{{ __('Delete') }}</button></form>
                </div>
                <div class="hrms-card">
                    <h5>{{ __('Candidate document upload link') }}</h5>
                    <p class="small text-muted">{{ __('Share this secure link with the candidate to upload joining documents before Day 1.') }}</p>
                    <div class="input-group"><input class="form-control form-control-sm" id="portalUrl" value="{{ $portalUrl }}" readonly>
                        <div class="input-group-append"><button class="btn btn-sm btn-secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('portalUrl').value);this.innerText='{{ __('Copied') }}'">{{ __('Copy') }}</button></div></div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="hrms-card">
                    <h4>{{ __('Digital Document Collection') }}</h4>
                    <table class="table table-sm hrms-table">
                        <thead><tr><th>{{ __('Document') }}</th><th>{{ __('Status') }}</th><th>{{ __('Attachment') }}</th><th>{{ __('Action') }}</th></tr></thead>
                        <tbody>
                        @forelse($onboarding->documents as $d)
                            <tr>
                                <td>{{ $d->document_name }} @if($d->is_mandatory)<span class="text-danger">*</span>@endif
                                    @if($d->remarks)<br><small class="text-muted">{{ $d->remarks }}</small>@endif</td>
                                <td>@include('hrms._status', ['s' => $d->status])</td>
                                <td>@if($d->file_path)<a href="{{ route('hrms.onboarding.doc.download', $d->id) }}"><i class="fa fa-paperclip"></i> {{ \Illuminate\Support\Str::limit($d->original_name, 25) }}</a>@else - @endif</td>
                                <td class="text-nowrap">
                                    <form method="POST" enctype="multipart/form-data" action="{{ route('hrms.onboarding.doc.upload', $d->id) }}" class="hrms-inline">@csrf
                                        <label class="btn btn-sm btn-outline-secondary mb-0"><i class="fa fa-upload"></i><input type="file" name="file" hidden onchange="this.form.submit()"></label></form>
                                    @if($d->file_path)
                                        <form method="POST" action="{{ route('hrms.onboarding.doc.verify', $d->id) }}" class="hrms-inline">@csrf<input type="hidden" name="status" value="verified">
                                            <button class="btn btn-sm btn-success" title="{{ __('Verify') }}"><i class="fa fa-check"></i></button></form>
                                        <form method="POST" action="{{ route('hrms.onboarding.doc.verify', $d->id) }}" class="hrms-inline" onsubmit="var r=prompt('{{ __('Reason for rejection') }}');if(r===null)return false;this.remarks.value=r;">@csrf
                                            <input type="hidden" name="status" value="rejected"><input type="hidden" name="remarks">
                                            <button class="btn btn-sm btn-warning" title="{{ __('Reject') }}"><i class="fa fa-times"></i></button></form>
                                    @endif
                                    <form method="POST" action="{{ route('hrms.onboarding.doc.delete', $d->id) }}" class="hrms-inline" onsubmit="return confirm('{{ __('Remove?') }}')">@csrf
                                        <button class="btn btn-sm btn-light"><i class="fa fa-trash"></i></button></form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center">{{ __('No documents requested') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="hrms-card">
                    <h4>{{ __('Pre-boarding Checklist') }}</h4>
                    <ul class="list-group">
                        @forelse($onboarding->tasks as $t)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <form method="POST" action="{{ route('hrms.onboarding.task.toggle', $t->id) }}" class="hrms-inline">@csrf
                                    <label class="mb-0" style="cursor:pointer"><input type="checkbox" onchange="this.form.submit()" @checked($t->is_completed)>
                                        <span style="{{ $t->is_completed ? 'text-decoration:line-through;color:#888' : '' }}">{{ $t->title }}</span>
                                        @if($t->is_mandatory)<span class="text-danger">*</span>@endif</label>
                                    <span class="hrms-badge ml-2">{{ strtoupper($t->category) }}</span>
                                    @if($t->completed_at)<small class="text-muted ml-2">{{ \Carbon\Carbon::parse($t->completed_at)->format('d M Y') }}</small>@endif
                                </form>
                                <form method="POST" action="{{ route('hrms.onboarding.task.delete', $t->id) }}" class="hrms-inline">@csrf<button class="btn btn-sm btn-light"><i class="fa fa-trash"></i></button></form>
                            </li>
                        @empty
                            <li class="list-group-item text-muted">{{ __('No tasks') }}</li>
                        @endforelse
                    </ul>
                    <form method="POST" action="{{ route('hrms.onboarding.item', $onboarding->id) }}" class="form-inline mt-3">@csrf
                        <input name="title" class="form-control form-control-sm mr-2" placeholder="{{ __('Add task or document') }}" required>
                        <select name="type" class="form-control form-control-sm mr-2"><option value="task">{{ __('Task') }}</option><option value="document">{{ __('Document') }}</option></select>
                        <select name="category" class="form-control form-control-sm mr-2">@foreach(['general','hr','it','admin','finance'] as $c)<option>{{ $c }}</option>@endforeach</select>
                        <label class="mr-2"><input type="checkbox" name="is_mandatory" value="1" checked> {{ __('Mandatory') }}</label>
                        <button class="btn btn-sm btn-primary">{{ __('Add') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
