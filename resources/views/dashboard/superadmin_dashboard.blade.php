@extends('layout.main')
@section('content')
<section class="py-3">
    <div class="container-fluid">
        <div class="row mb-4">
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card shadow-sm border-left-primary h-100">
                    <div class="card-body">
                        <div class="text-muted small text-uppercase font-weight-bold">{{ __('Total Companies') }}</div>
                        <h2 class="mb-0 mt-1 font-weight-bold text-primary">{{ $totalCompanies }}</h2>
                        <small class="text-muted">{{ __('Active') }}: {{ $activeCompanies }}</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card shadow-sm border-left-success h-100">
                    <div class="card-body">
                        <div class="text-muted small text-uppercase font-weight-bold">{{ __('Active Subscriptions') }}</div>
                        <h2 class="mb-0 mt-1 font-weight-bold text-success">{{ $totalSubscriptions }}</h2>
                        <small class="text-muted">{{ __('Subscribed Companies') }}</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card shadow-sm border-left-warning h-100">
                    <div class="card-body">
                        <div class="text-muted small text-uppercase font-weight-bold">{{ __('Expiring Soon (<=15 Days)') }}</div>
                        <h2 class="mb-0 mt-1 font-weight-bold text-warning">{{ $expiringSoonCount }}</h2>
                        <small class="text-muted">{{ __('Needs Renewal') }}</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card shadow-sm border-left-danger h-100">
                    <div class="card-body">
                        <div class="text-muted small text-uppercase font-weight-bold">{{ __('Expired Plans') }}</div>
                        <h2 class="mb-0 mt-1 font-weight-bold text-danger">{{ $expiredCount }}</h2>
                        <small class="text-muted">{{ __('Portal Blocked') }}</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center bg-white">
                <h5 class="mb-0">{{ __('Companies & Subscription Status') }}</h5>
                <div>
                    <a href="{{ route('hrms.companies.index') }}" class="btn btn-sm btn-outline-primary mr-1">{{ __('Manage Companies') }}</a>
                    <a href="{{ route('hrms.subscriptions.index') }}" class="btn btn-sm btn-primary">{{ __('Subscription & Billing') }}</a>
                </div>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-hover table-sm mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Company') }}</th>
                            <th>{{ __('Username') }}</th>
                            <th>{{ __('Plan') }}</th>
                            <th>{{ __('Employees / Limit') }}</th>
                            <th>{{ __('Expiry Date') }}</th>
                            <th>{{ __('Subscription Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($companies as $c)
                            @php
                                $plan = $plans->get($c->plan_id);
                                $sub = $activeSubs->get($c->id);
                                $limit = $sub?->custom_employee_limit ?? $plan?->employee_limit;
                                $used = $empCounts->get($c->id, 0);
                                $exp = $c->subscription_expiry ? \Carbon\Carbon::parse($c->subscription_expiry) : null;
                                $isExpired = $exp && $exp->copy()->endOfDay()->isPast();
                                $isSoon = $exp && !$isExpired && $exp->diffInDays(\Carbon\Carbon::today()) <= 15;
                            @endphp
                            <tr>
                                <td class="font-weight-bold">{{ $c->company_name }}</td>
                                <td>{{ $c->username }}</td>
                                <td>{{ $plan?->name ?? '-' }}</td>
                                <td>{{ $used }} / {{ $limit ?? __('Unlimited') }}</td>
                                <td>{{ $exp ? $exp->format('d M Y') : '-' }}</td>
                                <td>
                                    @if(!$exp)
                                        <span class="badge badge-secondary">{{ __('No Plan') }}</span>
                                    @elseif($isExpired)
                                        <span class="badge badge-danger">{{ __('Expired') }}</span>
                                    @elseif($isSoon)
                                        <span class="badge badge-warning">{{ __('Expiring Soon') }}</span>
                                    @else
                                        <span class="badge badge-success">{{ __('Active') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-3">{{ __('No companies found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection
