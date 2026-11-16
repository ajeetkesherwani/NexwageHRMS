@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="hrms-card">
            <form method="GET" class="form-inline">
                <h4 class="mb-0 mr-3">{{ __('Expiry & Renewal Reminders') }}</h4>
                <label class="mr-2">{{ __('Show items expiring within') }}</label>
                <select name="days" class="form-control" onchange="this.form.submit()">@foreach([15, 30, 60, 90, 180, 365] as $d)<option value="{{ $d }}" @selected($days == $d)>{{ $d }} {{ __('days') }}</option>@endforeach</select>
            </form>
            <p class="small text-muted mt-2 mb-0">{{ __('Covers employee documents, passports/visas, official documents, document library, asset warranties, probation end dates and compliance due dates. Daily in-app reminders are sent automatically to HR.') }}</p>
        </div>
        @php $expired = $items->where('days_left', '<', 0); $soon = $items->where('days_left', '>=', 0); @endphp
        <div class="row mb-3">
            <div class="col-md-4"><div class="hrms-stat"><div class="n text-danger">{{ $expired->count() }}</div>{{ __('Expired / overdue') }}</div></div>
            <div class="col-md-4"><div class="hrms-stat"><div class="n text-warning">{{ $soon->where('days_left', '<=', 7)->count() }}</div>{{ __('Within 7 days') }}</div></div>
            <div class="col-md-4"><div class="hrms-stat"><div class="n">{{ $soon->count() }}</div>{{ __('Upcoming') }}</div></div>
        </div>
        <div class="hrms-card">
            <div class="table-responsive"><table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Type') }}</th><th>{{ __('Item') }}</th><th>{{ __('Owner') }}</th><th>{{ __('Date') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @forelse($items as $i)
                    <tr><td>{{ $i['type'] }}</td>
                        <td>@if(!empty($i['link']))<a href="{{ $i['link'] }}">{{ $i['title'] }}</a>@else{{ $i['title'] }}@endif</td>
                        <td>{{ $i['owner'] }}</td><td>{{ \Carbon\Carbon::parse($i['date'])->format('d M Y') }}</td>
                        <td>@if($i['days_left'] < 0)<span class="hrms-badge danger">{{ __('Expired :d days ago', ['d' => abs($i['days_left'])]) }}</span>
                            @elseif($i['days_left'] <= 7)<span class="hrms-badge warning">{{ __('In :d days', ['d' => $i['days_left']]) }}</span>
                            @else<span class="hrms-badge info">{{ __('In :d days', ['d' => $i['days_left']]) }}</span>@endif</td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">{{ __('Nothing expiring in this period') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</section>
@endsection
