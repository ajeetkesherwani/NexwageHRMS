@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="hrms-card">
            <h4>{{ $edit ? __('Edit Approval Workflow') : __('Design Approval Workflow') }}</h4>
            <form method="POST" action="{{ route('hrms.workflows.save') }}">@csrf
                @if($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
                <div class="row">
                    <div class="col-md-3 form-group"><label>{{ __('Workflow name') }} *</label><input name="name" class="form-control" required value="{{ old('name', $edit->name ?? '') }}"></div>
                    <div class="col-md-3 form-group"><label>{{ __('Applies to') }} *</label>
                        <select name="module" class="form-control">@foreach($modules as $k => $v)<option value="{{ $k }}" @selected(($edit->module ?? '') === $k)>{{ $v }}</option>@endforeach</select></div>
                    <div class="col-md-3 form-group"><label>{{ __('Branch') }}</label>
                        <select name="company_id" class="form-control"><option value="">{{ __('All branches') }}</option>@foreach($companies as $c)<option value="{{ $c->id }}" @selected(($edit->company_id ?? null) == $c->id)>{{ $c->company_name }}</option>@endforeach</select></div>
                    <div class="col-md-3 form-group pt-4"><label><input type="checkbox" name="is_active" value="1" @checked($edit->is_active ?? true)> {{ __('Active') }}</label></div>
                    <div class="col-md-12 form-group"><label>{{ __('Description') }}</label><input name="description" class="form-control" value="{{ $edit->description ?? '' }}"></div>
                </div>
                <h5>{{ __('Approval levels') }}</h5>
                <div id="steps"></div>
                <button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="addStep"><i class="fa fa-plus"></i> {{ __('Add level') }}</button><br>
                <button class="btn btn-primary">{{ __('Save workflow') }}</button>
                @if($edit)<a href="{{ route('hrms.workflows.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>@endif
            </form>
        </div>
        <div class="hrms-card">
            <h4>{{ __('Workflows') }}</h4>
            @forelse($workflows as $w)
                <div class="border rounded p-2 mb-2">
                    <div class="d-flex justify-content-between">
                        <div><b>{{ $w->name }}</b> <span class="hrms-badge info">{{ $modules[$w->module] ?? $w->module }}</span> @unless($w->is_active)<span class="hrms-badge">{{ __('inactive') }}</span>@endunless
                            <small class="text-muted">{{ $w->company_id ? optional($companies->firstWhere('id', $w->company_id))->company_name : __('All branches') }}</small></div>
                        <div><a href="{{ route('hrms.workflows.index', ['edit' => $w->id]) }}" class="btn btn-sm btn-primary"><i class="fa fa-pencil"></i></a>
                            <form method="POST" action="{{ route('hrms.workflows.delete', $w->id) }}" class="hrms-inline" onsubmit="return confirm('{{ __('Delete?') }}')">@csrf<button class="btn btn-sm btn-danger"><i class="fa fa-trash"></i></button></form></div>
                    </div>
                    <div class="mt-2">
                        <span class="hrms-badge">{{ __('Request') }}</span>
                        @foreach($w->steps as $s)
                            &rarr; <span class="hrms-badge warning">{{ $s->step_order }}. {{ $s->name ?: $approverTypes[$s->approver_type] }}
                                @if($s->approver_type === 'role') ({{ optional($roles->firstWhere('id', $s->approver_role_id))->name }})@endif
                                @if($s->approver_type === 'specific_user') ({{ optional($users->firstWhere('id', $s->approver_user_id))->first_name }})@endif
                                @if($s->escalate_after_days) &middot; {{ __('escalate after :d d', ['d' => $s->escalate_after_days]) }}@endif</span>
                        @endforeach
                        &rarr; <span class="hrms-badge success">{{ __('Approved') }}</span>
                    </div>
                </div>
            @empty
                <p class="text-muted">{{ __('No workflows designed yet') }}</p>
            @endforelse
        </div>
    </div>
</section>
<template id="stepTpl">
    <div class="form-row align-items-end step border rounded p-2 mb-2 bg-light">
        <div class="col-md-1"><label class="small">{{ __('Level') }}</label><div class="lvl font-weight-bold"></div></div>
        <div class="col-md-3"><label class="small">{{ __('Step name') }}</label><input class="form-control form-control-sm" data-n="name" placeholder="{{ __('e.g. Manager approval') }}"></div>
        <div class="col-md-2"><label class="small">{{ __('Approver') }}</label><select class="form-control form-control-sm atype" data-n="approver_type">@foreach($approverTypes as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
        <div class="col-md-2 role-box"><label class="small">{{ __('Role') }}</label><select class="form-control form-control-sm" data-n="approver_role_id"><option value="">--</option>@foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
        <div class="col-md-2 user-box"><label class="small">{{ __('User') }}</label><select class="form-control form-control-sm" data-n="approver_user_id"><option value="">--</option>@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->first_name }} {{ $u->last_name }}</option>@endforeach</select></div>
        <div class="col-md-1"><label class="small">{{ __('Escalate (days)') }}</label><input type="number" min="1" class="form-control form-control-sm" data-n="escalate_after_days"></div>
        <div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger rm"><i class="fa fa-times"></i></button></div>
    </div>
</template>
@endsection
@push('scripts')
<script>
    (function () {
        var box = document.getElementById('steps'), tpl = document.getElementById('stepTpl');
        function renumber() {
            box.querySelectorAll('.step').forEach(function (row, i) {
                row.querySelector('.lvl').textContent = i + 1;
                row.querySelectorAll('[data-n]').forEach(function (el) { el.name = 'steps[' + i + '][' + el.dataset.n + ']'; });
            });
        }
        function toggle(row) {
            var t = row.querySelector('.atype').value;
            row.querySelector('.role-box').style.visibility = t === 'role' ? 'visible' : 'hidden';
            row.querySelector('.user-box').style.visibility = t === 'specific_user' ? 'visible' : 'hidden';
        }
        function add(data) {
            var node = tpl.content.firstElementChild.cloneNode(true);
            data = data || {};
            node.querySelectorAll('[data-n]').forEach(function (el) { if (data[el.dataset.n] != null) el.value = data[el.dataset.n]; });
            node.querySelector('.atype').addEventListener('change', function () { toggle(node); });
            node.querySelector('.rm').addEventListener('click', function () { if (box.children.length > 1) { node.remove(); renumber(); } });
            box.appendChild(node); toggle(node); renumber();
        }
        document.getElementById('addStep').addEventListener('click', function () { add(); });
        @php
            $existingSteps = $edit
                ? $edit->steps->map(fn ($s) => $s->only(['name', 'approver_type', 'approver_role_id', 'approver_user_id', 'escalate_after_days']))->values()
                : collect();
        @endphp
        var existing = {!! $existingSteps->toJson() !!};
        if (existing.length) { existing.forEach(add); } else { add({approver_type: 'reporting_manager', name: 'Reporting Manager'}); }
    })();
</script>
@endpush
