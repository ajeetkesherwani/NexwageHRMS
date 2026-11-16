@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        @if($newToken)
            <div class="alert alert-warning"><b>{{ __('Your new API token (copy now, it will not be shown again):') }}</b>
                <div class="input-group mt-2"><input class="form-control" id="tok" value="{{ $newToken }}" readonly>
                    <div class="input-group-append"><button class="btn btn-secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('tok').value);this.innerText='{{ __('Copied') }}'">{{ __('Copy') }}</button></div></div></div>
        @endif
        <div class="row">
            <div class="col-md-5">
                <div class="hrms-card">
                    <h4>{{ __('API Access Tokens') }}</h4>
                    <p class="small text-muted">{{ __('Use as') }} <code>Authorization: Bearer &lt;token&gt;</code> {{ __('against') }} <code>{{ url('/api') }}</code>. {{ __('Tokens act with your user permissions.') }}</p>
                    <form method="POST" action="{{ route('hrms.api.token.create') }}">@csrf
                        <div class="form-group"><input name="name" class="form-control" placeholder="{{ __('Token name e.g. Tally sync') }}" required></div>
                        <div class="form-group small">
                            @foreach(['read' => __('Read'), 'write' => __('Write'), 'attendance' => __('Attendance'), 'payroll' => __('Payroll'), 'employees' => __('Employees')] as $k => $v)
                                <label class="mr-2"><input type="checkbox" name="abilities[]" value="{{ $k }}"> {{ $v }}</label>
                            @endforeach
                            <div class="text-muted">{{ __('None selected = full access') }}</div>
                        </div>
                        <button class="btn btn-primary">{{ __('Generate token') }}</button>
                    </form>
                    <table class="table table-sm hrms-table mt-3">
                        <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Abilities') }}</th><th>{{ __('Last used') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse($tokens as $t)
                            <tr><td>{{ $t->name }}<br><small class="text-muted">{{ $t->created_at->format('d M Y') }}</small></td><td><small>{{ implode(', ', (array) $t->abilities) }}</small></td>
                                <td><small>{{ $t->last_used_at ? \Carbon\Carbon::parse($t->last_used_at)->diffForHumans() : __('never') }}</small></td>
                                <td><form method="POST" action="{{ route('hrms.api.token.revoke', $t->id) }}" onsubmit="return confirm('{{ __('Revoke token?') }}')">@csrf<button class="btn btn-sm btn-outline-danger">{{ __('Revoke') }}</button></form></td></tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center">{{ __('No tokens') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-md-7">
                <div class="hrms-card">
                    <h4>{{ $edit ? __('Edit Integration') : __('Integrations') }}</h4>
                    <form method="POST" action="{{ route('hrms.api.integration.save') }}">@csrf
                        @if($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
                        <div class="form-row">
                            <div class="col-md-4 form-group"><label>{{ __('Name') }} *</label><input name="name" class="form-control" required value="{{ $edit->name ?? '' }}"></div>
                            <div class="col-md-4 form-group"><label>{{ __('Type') }}</label><select name="type" class="form-control">
                                @foreach(['webhook' => 'Webhook', 'biometric' => 'Biometric device', 'accounting' => 'Accounting (Tally/Zoho)', 'sms_gateway' => 'SMS gateway', 'email' => 'Email service', 'other' => 'Other'] as $k => $v)<option value="{{ $k }}" @selected(($edit->type ?? '') === $k)>{{ $v }}</option>@endforeach</select></div>
                            <div class="col-md-4 form-group"><label>{{ __('Branch') }}</label><select name="company_id" class="form-control"><option value="">{{ __('All') }}</option>@foreach($companies as $c)<option value="{{ $c->id }}" @selected(($edit->company_id ?? null) == $c->id)>{{ $c->company_name }}</option>@endforeach</select></div>
                            <div class="col-md-8 form-group"><label>{{ __('Endpoint URL') }}</label><input type="url" name="endpoint_url" class="form-control" value="{{ $edit->endpoint_url ?? '' }}" placeholder="https://"></div>
                            <div class="col-md-4 form-group"><label>{{ __('API key / secret') }}</label><input type="password" name="api_key" class="form-control" autocomplete="new-password" placeholder="{{ $edit && $edit->api_key ? __('(saved — leave blank to keep)') : '' }}"></div>
                            <div class="col-md-6 form-group"><label>{{ __('Events (webhooks)') }}</label>
                                <select name="events[]" class="form-control selectpicker" multiple data-actions-box="true">@foreach($events as $e)<option value="{{ $e }}" @selected(in_array($e, (array) ($edit->events ?? [])))>{{ $e }}</option>@endforeach</select></div>
                            <div class="col-md-6 form-group"><label>{{ __('Settings (key=value per line)') }}</label>
                                <textarea name="settings_text" rows="2" class="form-control">@if($edit){{ collect((array) $edit->settings)->map(fn($v, $k) => "$k=$v")->implode("\n") }}@endif</textarea></div>
                            <div class="col-md-12 form-group"><label><input type="checkbox" name="is_active" value="1" @checked($edit->is_active ?? true)> {{ __('Active') }}</label></div>
                        </div>
                        <button class="btn btn-primary">{{ __('Save') }}</button>
                        @if($edit)<a href="{{ route('hrms.api.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>@endif
                    </form>
                    <table class="table table-sm hrms-table mt-3">
                        <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Type') }}</th><th>{{ __('Endpoint') }}</th><th>{{ __('Last test') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse($integrations as $i)
                            <tr><td>{{ $i->name }} @unless($i->is_active)<span class="hrms-badge">{{ __('off') }}</span>@endunless</td><td>{{ $i->type }}</td>
                                <td><small>{{ \Illuminate\Support\Str::limit($i->endpoint_url, 40) }}</small></td>
                                <td><small>{{ $i->last_triggered_at ? $i->last_triggered_at->diffForHumans() : '-' }}</small></td>
                                <td class="text-nowrap"><a href="{{ route('hrms.api.index', ['edit' => $i->id]) }}" class="btn btn-sm btn-primary"><i class="fa fa-pencil"></i></a>
                                    @if($i->endpoint_url)<form method="POST" action="{{ route('hrms.api.integration.test', $i->id) }}" class="hrms-inline">@csrf<button class="btn btn-sm btn-info">{{ __('Test') }}</button></form>@endif
                                    <form method="POST" action="{{ route('hrms.api.integration.delete', $i->id) }}" class="hrms-inline" onsubmit="return confirm('{{ __('Delete?') }}')">@csrf<button class="btn btn-sm btn-danger"><i class="fa fa-trash"></i></button></form></td></tr>
                        @empty
                            <tr><td colspan="5" class="text-muted text-center">{{ __('No integrations configured') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
@push('scripts')
<script>$(function(){ if ($.fn.selectpicker) { $('.selectpicker').selectpicker('refresh'); } });</script>
@endpush
