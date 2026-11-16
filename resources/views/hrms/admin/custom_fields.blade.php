@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="mb-3"><a href="{{ route('hrms.custom_fields.employee') }}" class="btn btn-outline-primary">{{ __('Fill custom fields for an employee') }}</a></div>
        <div class="hrms-card">
            <h4>{{ $edit ? __('Edit Custom Field') : __('Create Custom Field') }}</h4>
            <form method="POST" action="{{ route('hrms.custom_fields.save') }}">@csrf
                @if($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
                <input type="hidden" name="module" value="employee">
                <div class="row">
                    <div class="col-md-3 form-group"><label>{{ __('Label') }} *</label><input name="label" class="form-control" required value="{{ old('label', $edit->label ?? '') }}" placeholder="T-shirt size, Vehicle no..."></div>
                    <div class="col-md-2 form-group"><label>{{ __('Type') }}</label>
                        <select name="field_type" class="form-control" id="ftype">@foreach($types as $k => $v)<option value="{{ $k }}" @selected(($edit->field_type ?? 'text') === $k)>{{ $v }}</option>@endforeach</select></div>
                    <div class="col-md-3 form-group"><label>{{ __('Options (comma separated, for dropdown)') }}</label><input name="options" class="form-control" value="{{ old('options', $edit->options ?? '') }}"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Branch') }}</label>
                        <select name="company_id" class="form-control"><option value="">{{ __('All branches') }}</option>@foreach($companies as $c)<option value="{{ $c->id }}" @selected(($edit->company_id ?? null) == $c->id)>{{ $c->company_name }}</option>@endforeach</select></div>
                    <div class="col-md-1 form-group"><label>{{ __('Order') }}</label><input type="number" name="sort_order" class="form-control" value="{{ $edit->sort_order ?? 0 }}"></div>
                    <div class="col-md-1 form-group pt-3">
                        <label class="d-block mb-0 small"><input type="checkbox" name="is_required" value="1" @checked($edit->is_required ?? false)> {{ __('Required') }}</label>
                        <label class="d-block mb-0 small"><input type="checkbox" name="is_active" value="1" @checked($edit->is_active ?? true)> {{ __('Active') }}</label></div>
                </div>
                <button class="btn btn-primary">{{ __('Save') }}</button>
                @if($edit)<a href="{{ route('hrms.custom_fields.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>@endif
            </form>
        </div>
        <div class="hrms-card">
            <table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Label') }}</th><th>{{ __('Key') }}</th><th>{{ __('Type') }}</th><th>{{ __('Options') }}</th><th>{{ __('Required') }}</th><th>{{ __('Active') }}</th><th></th></tr></thead>
                <tbody>
                @forelse($fields as $f)
                    <tr><td>{{ $f->label }}</td><td><code>{{ $f->field_key }}</code></td><td>{{ $types[$f->field_type] ?? $f->field_type }}</td><td>{{ $f->options }}</td>
                        <td>{{ $f->is_required ? __('Yes') : __('No') }}</td><td>{{ $f->is_active ? __('Yes') : __('No') }}</td>
                        <td class="text-nowrap"><a href="{{ route('hrms.custom_fields.index', ['edit' => $f->id]) }}" class="btn btn-sm btn-primary"><i class="fa fa-pencil"></i></a>
                            <form method="POST" action="{{ route('hrms.custom_fields.delete', $f->id) }}" class="hrms-inline" onsubmit="return confirm('{{ __('Delete field and all its values?') }}')">@csrf<button class="btn btn-sm btn-danger"><i class="fa fa-trash"></i></button></form></td></tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted">{{ __('No custom fields yet') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
