@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-8">
                <div class="hrms-card">
                    <h4>{{ $edit ? __('Edit Template') : __('New Document Template') }}</h4>
                    <form method="POST" action="{{ route('hrms.templates.save') }}">@csrf
                        @if($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
                        <div class="row">
                            <div class="col-md-4 form-group"><label>{{ __('Name') }} *</label><input name="name" class="form-control" required value="{{ old('name', $edit->name ?? '') }}"></div>
                            <div class="col-md-4 form-group"><label>{{ __('Category') }}</label>
                                <select name="category" class="form-control">@foreach($categories as $k => $v)<option value="{{ $k }}" @selected(old('category', $edit->category ?? '') === $k)>{{ $v }}</option>@endforeach</select></div>
                            <div class="col-md-4 form-group"><label>{{ __('Branch') }}</label>
                                <select name="company_id" class="form-control"><option value="">{{ __('All branches') }}</option>
                                    @foreach($companies as $c)<option value="{{ $c->id }}" @selected(($edit->company_id ?? null) == $c->id)>{{ $c->company_name }}</option>@endforeach</select></div>
                            <div class="col-md-8 form-group"><label>{{ __('Subject / Title') }}</label><input name="subject" class="form-control" value="{{ old('subject', $edit->subject ?? '') }}"></div>
                            <div class="col-md-4 form-group pt-4"><label><input type="checkbox" name="is_active" value="1" @checked($edit->is_active ?? true)> {{ __('Active') }}</label></div>
                            <div class="col-md-12 form-group"><label>{{ __('Body (HTML allowed)') }} *</label>
                                <textarea name="body" id="tplBody" rows="14" class="form-control" style="font-family:monospace" required>{{ old('body', $edit->body ?? '') }}</textarea></div>
                        </div>
                        <button class="btn btn-primary">{{ __('Save') }}</button>
                        @if($edit)<a href="{{ route('hrms.templates.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>@endif
                    </form>
                </div>
            </div>
            <div class="col-md-4">
                <div class="hrms-card">
                    <h5>{{ __('Placeholders') }}</h5>
                    <p class="small text-muted">{{ __('Click to insert') }}</p>
                    @foreach($placeholders as $p)<button type="button" class="btn btn-sm btn-outline-secondary mb-1 ph">{{ $p }}</button>@endforeach
                </div>
                <div class="hrms-card">
                    <h5>{{ __('Generate for employee') }}</h5>
                    <form method="POST" action="{{ route('hrms.templates.generate') }}">@csrf
                        <div class="form-group"><select name="template_id" class="form-control" required>@foreach($templates as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></div>
                        <div class="form-group"><select name="employee_id" class="form-control selectpicker" data-live-search="true" required>
                            @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->first_name }} {{ $e->last_name }} ({{ $e->staff_id }})</option>@endforeach</select></div>
                        @can('manage-document-library')<label class="small"><input type="checkbox" name="save_to_library" value="1"> {{ __('Also save to Document Library (versioned)') }}</label>@endcan
                        <button class="btn btn-success btn-block"><i class="fa fa-file-pdf-o"></i> {{ __('Generate PDF') }}</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="hrms-card">
            <table class="table table-sm hrms-table">
                <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Category') }}</th><th>{{ __('Branch') }}</th><th>{{ __('Active') }}</th><th></th></tr></thead>
                <tbody>
                @foreach($templates as $t)
                    <tr><td>{{ $t->name }}</td><td>{{ $categories[$t->category] ?? $t->category }}</td><td>{{ $t->company_id ? (optional($companies->firstWhere('id', $t->company_id))->company_name) : __('All') }}</td>
                        <td>{{ $t->is_active ? __('Yes') : __('No') }}</td>
                        <td class="text-nowrap"><a href="{{ route('hrms.templates.index', ['edit' => $t->id]) }}" class="btn btn-sm btn-primary"><i class="fa fa-pencil"></i></a>
                            <form method="POST" action="{{ route('hrms.templates.delete', $t->id) }}" class="hrms-inline" onsubmit="return confirm('{{ __('Delete?') }}')">@csrf<button class="btn btn-sm btn-danger"><i class="fa fa-trash"></i></button></form></td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
@push('scripts')
<script>
    $(function () {
        if ($.fn.selectpicker) { $('.selectpicker').selectpicker('refresh'); }
        $('.ph').on('click', function () {
            var ta = document.getElementById('tplBody'), t = $(this).text(), s = ta.selectionStart || ta.value.length;
            ta.value = ta.value.slice(0, s) + t + ta.value.slice(ta.selectionEnd || s);
            ta.focus();
        });
    });
</script>
@endpush
