@extends('layout.main')
@include('hrms._styles')
@push('css')
<style>
    .cal{width:100%;table-layout:fixed;border-collapse:collapse}.cal th{background:#f1f4f8;text-align:center;padding:6px;font-size:12px}
    .cal td{border:1px solid #e3e7ee;height:92px;vertical-align:top;padding:4px;font-size:11px}
    .cal td.off{background:#fafbfc;color:#bbb}.cal td.today{background:#fffbe6}
    .cal .d{font-weight:bold}.cal .ev{display:block;border-radius:3px;padding:1px 4px;margin-top:2px;color:#fff;background:#2f80d1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .cal .ev.done{background:#1e7b3a;text-decoration:line-through}.cal .ev.late{background:#d9534f}
</style>
@endpush
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="row mb-3">
            <div class="col-md-4"><div class="hrms-stat"><div class="n text-danger">{{ $overdue->count() }}</div>{{ __('Overdue') }}</div></div>
            <div class="col-md-4"><div class="hrms-stat"><div class="n text-warning">{{ $upcoming->count() }}</div>{{ __('Due in next 30 days') }}</div></div>
            <div class="col-md-4"><div class="hrms-stat"><div class="n text-success">{{ $events->where('status','completed')->count() }}</div>{{ __('Completed') }}</div></div>
        </div>
        <div class="row">
            <div class="col-md-8">
                <div class="hrms-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <a class="btn btn-sm btn-light" href="{{ route('hrms.compliance.index', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}">&laquo;</a>
                        <h4 class="mb-0">{{ __('Compliance Calendar') }} &mdash; {{ $month->format('F Y') }}</h4>
                        <a class="btn btn-sm btn-light" href="{{ route('hrms.compliance.index', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}">&raquo;</a>
                    </div>
                    @php
                        $start = $month->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
                        $end = $month->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SUNDAY);
                        $today = \Carbon\Carbon::today();
                    @endphp
                    <table class="cal">
                        <tr>@foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d)<th>{{ __($d) }}</th>@endforeach</tr>
                        @for($day = $start->copy(); $day->lte($end); $day->addWeek())
                            <tr>
                                @for($i = 0; $i < 7; $i++)
                                    @php $cur = $day->copy()->addDays($i); $in = $cur->isSameMonth($month); @endphp
                                    <td class="{{ $in ? '' : 'off' }} {{ $cur->isSameDay($today) ? 'today' : '' }}">
                                        <span class="d">{{ $cur->day }}</span>
                                        @if($in)
                                            @foreach($monthEvents[$cur->day] ?? [] as $e)
                                                @php $late = $e->status === 'pending' && $cur->lt($today); @endphp
                                                <a href="{{ route('hrms.compliance.index', ['month' => $month->format('Y-m'), 'edit' => $e->id]) }}" class="ev {{ $e->status === 'completed' ? 'done' : ($late ? 'late' : '') }}" title="{{ $e->title }}">[{{ $e->category }}] {{ $e->title }}</a>
                                            @endforeach
                                        @endif
                                    </td>
                                @endfor
                            </tr>
                        @endfor
                    </table>
                </div>
            </div>
            <div class="col-md-4">
                <div class="hrms-card">
                    <h5>{{ $edit ? __('Edit compliance item') : __('Add compliance item') }}</h5>
                    <form method="POST" action="{{ route('hrms.compliance.save') }}">@csrf
                        @if($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
                        <div class="form-group"><label>{{ __('Title') }} *</label><input name="title" class="form-control" required value="{{ old('title', $edit->title ?? '') }}"></div>
                        <div class="form-row">
                            <div class="col form-group"><label>{{ __('Category') }}</label><select name="category" class="form-control">@foreach($categories as $c)<option @selected(($edit->category ?? '') === $c)>{{ $c }}</option>@endforeach</select></div>
                            <div class="col form-group"><label>{{ __('Due date') }} *</label><input type="date" name="due_date" class="form-control" required value="{{ old('due_date', $edit->due_date ?? '') }}"></div>
                        </div>
                        <div class="form-row">
                            <div class="col form-group"><label>{{ __('Repeats') }}</label><select name="recurrence" class="form-control">@foreach($recurrence as $k => $v)<option value="{{ $k }}" @selected(($edit->recurrence ?? 'none') === $k)>{{ $v }}</option>@endforeach</select></div>
                            <div class="col form-group"><label>{{ __('Remind (days)') }}</label><input type="number" name="reminder_days" class="form-control" value="{{ $edit->reminder_days ?? 5 }}"></div>
                        </div>
                        <div class="form-group"><label>{{ __('Branch') }}</label><select name="company_id" class="form-control"><option value="">{{ __('All branches') }}</option>@foreach($companies as $c)<option value="{{ $c->id }}" @selected(($edit->company_id ?? null) == $c->id)>{{ $c->company_name }}</option>@endforeach</select></div>
                        <div class="form-group"><label>{{ __('Description') }}</label><textarea name="description" class="form-control" rows="2">{{ $edit->description ?? '' }}</textarea></div>
                        <button class="btn btn-primary">{{ __('Save') }}</button>
                        @if($edit)<a href="{{ route('hrms.compliance.index', ['month' => $month->format('Y-m')]) }}" class="btn btn-light">{{ __('New') }}</a>@endif
                    </form>
                    @if($edit)
                        <hr>
                        <p class="small mb-1">{{ __('Status') }}: @include('hrms._status', ['s' => $edit->status]) @if($edit->completed_at) {{ \Carbon\Carbon::parse($edit->completed_at)->format('d M Y') }}@endif</p>
                        <form method="POST" action="{{ route('hrms.compliance.complete', $edit->id) }}" class="hrms-inline">@csrf
                            <button class="btn btn-sm {{ $edit->status === 'completed' ? 'btn-light' : 'btn-success' }}">{{ $edit->status === 'completed' ? __('Mark pending') : __('Mark completed') }}</button></form>
                        <form method="POST" action="{{ route('hrms.compliance.delete', $edit->id) }}" class="hrms-inline" onsubmit="return confirm('{{ __('Delete?') }}')">@csrf<button class="btn btn-sm btn-outline-danger">{{ __('Delete') }}</button></form>
                    @endif
                </div>
            </div>
        </div>
        <div class="hrms-card">
            <h5>{{ __('Pending compliance') }}</h5>
            <div class="table-responsive"><table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Due') }}</th><th>{{ __('Category') }}</th><th>{{ __('Title') }}</th><th>{{ __('Repeats') }}</th><th>{{ __('Branch') }}</th><th></th></tr></thead>
                <tbody>
                @foreach($events->where('status', 'pending') as $e)
                    @php $late = \Carbon\Carbon::parse($e->due_date)->lt(\Carbon\Carbon::today()); @endphp
                    <tr class="{{ $late ? 'table-danger' : '' }}"><td>{{ \Carbon\Carbon::parse($e->due_date)->format('d M Y') }}</td><td><span class="hrms-badge">{{ $e->category }}</span></td>
                        <td>{{ $e->title }}<br><small class="text-muted">{{ $e->description }}</small></td><td>{{ $recurrence[$e->recurrence] ?? '' }}</td>
                        <td>{{ $e->company->company_name ?? __('All') }}</td>
                        <td class="text-nowrap"><form method="POST" action="{{ route('hrms.compliance.complete', $e->id) }}" class="hrms-inline">@csrf<button class="btn btn-sm btn-success">{{ __('Done') }}</button></form>
                            <a class="btn btn-sm btn-primary" href="{{ route('hrms.compliance.index', ['month' => \Carbon\Carbon::parse($e->due_date)->format('Y-m'), 'edit' => $e->id]) }}"><i class="fa fa-pencil"></i></a></td></tr>
                @endforeach
                </tbody>
            </table></div>
            <small class="text-muted">{{ __('Completing a recurring item automatically schedules its next due date.') }}</small>
        </div>
    </div>
</section>
@endsection
