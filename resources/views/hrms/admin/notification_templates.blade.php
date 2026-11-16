@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="hrms-card">
            <h4>{{ $edit ? __('Edit Notification Template') : __('New Notification Template') }}</h4>
            <form method="POST" action="{{ route('hrms.notification_templates.save') }}">@csrf
                @if($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
                <div class="row">
                    <div class="col-md-3 form-group"><label>{{ __('Name') }} *</label><input name="name" class="form-control" required value="{{ old('name', $edit->name ?? '') }}"></div>
                    <div class="col-md-3 form-group"><label>{{ __('Event') }} *</label>
                        <select name="event_key" class="form-control">@foreach($events as $e)<option value="{{ $e }}" @selected(old('event_key', $edit->event_key ?? '') === $e)>{{ ucwords(str_replace('_', ' ', $e)) }}</option>@endforeach</select></div>
                    <div class="col-md-2 form-group"><label>{{ __('Channel') }} *</label>
                        <select name="channel" class="form-control" id="chan">@foreach(['email' => 'Email', 'sms' => 'SMS', 'in_app' => 'In-app'] as $k => $v)<option value="{{ $k }}" @selected(old('channel', $edit->channel ?? 'email') === $k)>{{ $v }}</option>@endforeach</select></div>
                    <div class="col-md-3 form-group"><label>{{ __('Branch') }}</label>
                        <select name="company_id" class="form-control"><option value="">{{ __('All branches') }}</option>@foreach($companies as $c)<option value="{{ $c->id }}" @selected(($edit->company_id ?? null) == $c->id)>{{ $c->company_name }}</option>@endforeach</select></div>
                    <div class="col-md-1 form-group pt-4"><label><input type="checkbox" name="is_active" value="1" @checked($edit->is_active ?? true)> {{ __('Active') }}</label></div>
                    <div class="col-md-12 form-group" id="subjBox"><label>{{ __('Email subject') }}</label><input name="subject" class="form-control" value="{{ old('subject', $edit->subject ?? '') }}"></div>
                    <div class="col-md-12 form-group"><label>{{ __('Message') }} * <small class="text-muted" id="cnt"></small></label>
                        <textarea name="body" id="body" rows="5" class="form-control" required>{{ old('body', $edit->body ?? '') }}</textarea>
                        <small class="text-muted">{{ __('Variables') }}: {employee_name} {company_name} {from_date} {to_date} {month} {date} {document} {title} {candidate_name} {link}</small></div>
                </div>
                <button class="btn btn-primary">{{ __('Save') }}</button>
                @if($edit)<a href="{{ route('hrms.notification_templates.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>@endif
            </form>
        </div>
        <div class="hrms-card">
            <table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Event') }}</th><th>{{ __('Channel') }}</th><th>{{ __('Name') }}</th><th>{{ __('Message') }}</th><th>{{ __('Active') }}</th><th></th></tr></thead>
                <tbody>
                @foreach($templates as $t)
                    <tr><td>{{ ucwords(str_replace('_', ' ', $t->event_key)) }}</td>
                        <td><span class="hrms-badge {{ $t->channel === 'email' ? 'info' : ($t->channel === 'sms' ? 'warning' : 'success') }}">{{ strtoupper(str_replace('_', '-', $t->channel)) }}</span></td>
                        <td>{{ $t->name }}</td><td><small>{{ $t->subject ? $t->subject . ' — ' : '' }}{{ \Illuminate\Support\Str::limit($t->body, 90) }}</small></td>
                        <td>{{ $t->is_active ? __('Yes') : __('No') }}</td>
                        <td class="text-nowrap"><a href="{{ route('hrms.notification_templates.index', ['edit' => $t->id]) }}" class="btn btn-sm btn-primary"><i class="fa fa-pencil"></i></a>
                            <form method="POST" action="{{ route('hrms.notification_templates.delete', $t->id) }}" class="hrms-inline" onsubmit="return confirm('{{ __('Delete?') }}')">@csrf<button class="btn btn-sm btn-danger"><i class="fa fa-trash"></i></button></form></td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
@push('scripts')
<script>
    (function () {
        var chan = document.getElementById('chan'), body = document.getElementById('body');
        function upd() {
            document.getElementById('subjBox').style.display = chan.value === 'email' ? '' : 'none';
            document.getElementById('cnt').textContent = chan.value === 'sms' ? '(' + body.value.length + ' / 160 per SMS)' : '';
        }
        chan.addEventListener('change', upd); body.addEventListener('input', upd); upd();
    })();
</script>
@endpush
