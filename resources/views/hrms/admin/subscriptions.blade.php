@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-5">
                <div class="hrms-card">
                    <h4>{{ $edit ? __('Edit Plan') : __('Subscription Plans') }}</h4>
                    <form method="POST" action="{{ route('hrms.subscriptions.plan.save') }}">@csrf
                        @if($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
                        <div class="form-row">
                            <div class="col form-group"><label>{{ __('Plan name') }} *</label><input name="name" class="form-control" required value="{{ $edit->name ?? '' }}"></div>
                            <div class="col form-group"><label>{{ __('Price') }} *</label><input type="number" step="0.01" name="price" class="form-control" required value="{{ $edit->price ?? '' }}"></div>
                            <div class="col form-group"><label>{{ __('Billing') }}</label><select name="interval" class="form-control">@foreach(['monthly','quarterly','yearly'] as $i)<option @selected(($edit->interval ?? '') === $i)>{{ $i }}</option>@endforeach</select></div>
                        </div>
                        <div class="form-group"><label>{{ __('Features (one per line)') }}</label><textarea name="features_text" rows="3" class="form-control">{{ $edit ? implode("\n", (array) $edit->features) : '' }}</textarea></div>
                        <button class="btn btn-primary">{{ __('Save plan') }}</button>
                        @if($edit)<a href="{{ route('hrms.subscriptions.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>@endif
                    </form>
                    <hr>
                    @foreach($plans as $p)
                        <div class="border rounded p-2 mb-2 d-flex justify-content-between">
                            <div><b>{{ $p->name }}</b> &mdash; {{ number_format($p->price, 2) }} / {{ $p->interval }}
                                <div class="small text-muted">{{ implode(' · ', (array) $p->features) }}</div></div>
                            <div class="text-nowrap"><a href="{{ route('hrms.subscriptions.index', ['edit' => $p->id]) }}" class="btn btn-sm btn-primary"><i class="fa fa-pencil"></i></a>
                                <form method="POST" action="{{ route('hrms.subscriptions.plan.delete', $p->id) }}" class="hrms-inline" onsubmit="return confirm('{{ __('Delete?') }}')">@csrf<button class="btn btn-sm btn-danger"><i class="fa fa-trash"></i></button></form></div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="col-md-7">
                <div class="hrms-card">
                    <h4>{{ __('Activate / Renew Subscription') }}</h4>
                    <form method="POST" action="{{ route('hrms.subscriptions.subscribe') }}" class="form-row" onsubmit="return confirm('{{ __('Activate this plan for the branch?') }}')">@csrf
                        <div class="col-md-4 form-group"><label>{{ __('Branch / Company') }}</label><select name="company_id" class="form-control">@foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->company_name }}</option>@endforeach</select></div>
                        <div class="col-md-3 form-group"><label>{{ __('Plan') }}</label><select name="plan_id" class="form-control" required>@foreach($plans as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
                        <div class="col-md-2 form-group"><label>{{ __('Start') }}</label><input type="date" name="starts_at" class="form-control" value="{{ now()->toDateString() }}"></div>
                        <div class="col-md-1 form-group"><label>{{ __('Periods') }}</label><input type="number" name="periods" class="form-control" value="1" min="1" max="36"></div>
                        <div class="col-md-2 form-group pt-4"><button class="btn btn-success btn-block">{{ __('Activate') }}</button></div>
                    </form>
                    <table class="table table-sm hrms-table">
                        <thead><tr><th>{{ __('Company') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Expiry') }}</th><th>{{ __('Payroll') }}</th></tr></thead>
                        <tbody>
                        @foreach($companies as $c)
                            @php $exp = $c->subscription_expiry ? \Carbon\Carbon::parse($c->subscription_expiry) : null; @endphp
                            <tr><td>{{ $c->company_name }}</td><td>{{ optional($plans->firstWhere('id', $c->plan_id))->name ?? '-' }}</td>
                                <td>@if($exp)<span class="{{ $exp->isPast() ? 'text-danger' : ($exp->diffInDays(now()) < 15 ? 'text-warning' : '') }}">{{ $exp->format('d M Y') }}</span>@else - @endif</td>
                                <td>{{ $c->payroll_enabled ? __('Enabled') : __('Disabled') }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="hrms-card">
                    <h5>{{ __('Billing history') }}</h5>
                    <table class="table table-sm hrms-table">
                        <thead><tr><th>#</th><th>{{ __('Company') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Period') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse($history as $h)
                            <tr><td>{{ $h->id }}</td><td>{{ optional($companies->firstWhere('id', $h->company_id))->company_name }}</td><td>{{ optional($plans->firstWhere('id', $h->plan_id))->name }}</td>
                                <td>{{ $h->starts_at }} &rarr; {{ $h->ends_at }}</td><td>{{ $h->status }}</td>
                                <td><a target="_blank" href="{{ route('hrms.subscriptions.invoice', $h->id) }}" class="btn btn-sm btn-light"><i class="fa fa-file-text-o"></i> {{ __('Invoice') }}</a></td></tr>
                        @empty
                            <tr><td colspan="6" class="text-muted text-center">{{ __('No billing records') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
