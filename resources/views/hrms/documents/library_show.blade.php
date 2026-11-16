@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <a href="{{ route('hrms.library.index') }}" class="btn btn-light mb-3"><i class="fa fa-arrow-left"></i> {{ __('Document Library') }}</a>
        @if($doc->trashed())<div class="alert alert-warning">{{ __('This document is in trash.') }}</div>@endif
        <div class="row">
            <div class="col-md-5">
                <div class="hrms-card">
                    <h4>{{ $doc->title }} <span class="hrms-badge info">v{{ $doc->current_version }}</span></h4>
                    <form method="POST" action="{{ route('hrms.library.update', $doc->id) }}">@csrf
                        <div class="form-group"><label>{{ __('Title') }}</label><input name="title" class="form-control" value="{{ $doc->title }}" required></div>
                        <div class="form-group"><label>{{ __('Category') }}</label><input name="category" class="form-control" value="{{ $doc->category }}"></div>
                        <div class="form-row">
                            <div class="col form-group"><label>{{ __('Expiry date') }}</label><input type="date" name="expiry_date" class="form-control" value="{{ $doc->expiry_date }}"></div>
                            <div class="col form-group"><label>{{ __('Remind days before') }}</label><input type="number" name="reminder_days" class="form-control" value="{{ $doc->reminder_days }}"></div>
                        </div>
                        <div class="form-group"><label>{{ __('Description') }}</label><textarea name="description" class="form-control" rows="2">{{ $doc->description }}</textarea></div>
                        @unless($doc->trashed())<button class="btn btn-primary">{{ __('Save') }}</button>@endunless
                    </form>
                </div>
                @unless($doc->trashed())
                <div class="hrms-card">
                    <h5>{{ __('Upload new version') }}</h5>
                    <form method="POST" action="{{ route('hrms.library.version', $doc->id) }}" enctype="multipart/form-data">@csrf
                        <div class="form-group"><input type="file" name="file" class="form-control-file" required></div>
                        <div class="form-group"><input name="change_note" class="form-control" placeholder="{{ __('What changed?') }}"></div>
                        <button class="btn btn-success">{{ __('Upload v:v', ['v' => $doc->current_version + 1]) }}</button>
                    </form>
                    <form method="POST" action="{{ route('hrms.library.delete', $doc->id) }}" class="mt-3" onsubmit="return confirm('{{ __('Move to trash? Files are retained for audit.') }}')">@csrf
                        <button class="btn btn-outline-danger btn-sm">{{ __('Move to trash') }}</button></form>
                </div>
                @endunless
            </div>
            <div class="col-md-7">
                <div class="hrms-card">
                    <h5>{{ __('Version history') }}</h5>
                    <table class="table table-sm hrms-table">
                        <thead><tr><th>{{ __('Ver') }}</th><th>{{ __('Attachment') }}</th><th>{{ __('Note') }}</th><th>{{ __('By') }}</th><th>{{ __('Date') }}</th><th></th></tr></thead>
                        <tbody>
                        @foreach($doc->versions as $v)
                            <tr><td>v{{ $v->version }} @if($v->version == $doc->current_version)<span class="hrms-badge success">{{ __('current') }}</span>@endif</td>
                                <td>{{ \Illuminate\Support\Str::limit($v->original_name, 28) }}<br><small class="text-muted">{{ number_format($v->file_size / 1024, 1) }} KB</small></td>
                                <td>{{ $v->change_note }}</td><td>{{ $v->uploader->first_name ?? '' }}</td><td>{{ $v->created_at->format('d M Y H:i') }}</td>
                                <td class="text-nowrap"><a href="{{ route('hrms.library.download', [$doc->id, $v->id]) }}" class="btn btn-sm btn-success"><i class="fa fa-download"></i></a>
                                    @if($v->version != $doc->current_version && !$doc->trashed())
                                        <form method="POST" action="{{ route('hrms.library.restore_version', [$doc->id, $v->id]) }}" class="hrms-inline" onsubmit="return confirm('{{ __('Restore this version as the latest?') }}')">@csrf<button class="btn btn-sm btn-outline-primary">{{ __('Restore') }}</button></form>
                                    @endif</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="hrms-card">
                    <h5>{{ __('Audit trail') }}</h5>
                    <table class="table table-sm hrms-table">
                        <thead><tr><th>{{ __('When') }}</th><th>{{ __('User') }}</th><th>{{ __('Action') }}</th><th>{{ __('Ver') }}</th><th>{{ __('Details') }}</th><th>IP</th></tr></thead>
                        <tbody>
                        @foreach($doc->trails as $t)
                            <tr><td>{{ $t->created_at->format('d M Y H:i') }}</td><td>{{ $t->user->first_name ?? '-' }}</td>
                                <td><span class="hrms-badge">{{ str_replace('_', ' ', $t->action) }}</span></td><td>{{ $t->version ? 'v'.$t->version : '' }}</td>
                                <td>{{ $t->details }}</td><td><small>{{ $t->ip_address }}</small></td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
