@extends('layout.main')
@include('hrms._styles')
@section('content')
<section>
    @include('hrms._flash')
    <div class="container-fluid">
        <a href="{{ route('hrms.onboarding.index') }}" class="btn btn-light mb-3"><i class="fa fa-arrow-left"></i> {{ __('Onboarding') }}</a>
        <div class="hrms-card">
            <h4>{{ $edit ? __('Edit checklist item') : __('Add pre-boarding checklist item') }}</h4>
            <p class="small text-muted">{{ __('These items are copied into every new onboarding. "Document" items appear on the candidate upload portal.') }}</p>
            <form method="POST" action="{{ route('hrms.checklist.save') }}">@csrf
                @if($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
                <div class="row">
                    <div class="col-md-4 form-group"><label>{{ __('Title') }} *</label><input name="title" class="form-control" required value="{{ old('title', $edit->title ?? '') }}"></div>
                    <div class="col-md-2 form-group"><label>{{ __('Category') }}</label>
                        <select name="category" class="form-control">@foreach(['document','hr','it','admin','finance','general'] as $c)<option @selected(($edit->category ?? '') === $c)>{{ $c }}</option>@endforeach</select></div>
                    <div class="col-md-3 form-group"><label>{{ __('Branch') }}</label>
                        <select name="company_id" class="form-control"><option value="">{{ __('All branches') }}</option>
                            @foreach($companies as $c)<option value="{{ $c->id }}" @selected(($edit->company_id ?? null) == $c->id)>{{ $c->company_name }}</option>@endforeach</select></div>
                    <div class="col-md-1 form-group"><label>{{ __('Order') }}</label><input type="number" name="sort_order" class="form-control" value="{{ $edit->sort_order ?? 0 }}"></div>
                    <div class="col-md-2 form-group pt-4">
                        <label class="d-block mb-0"><input type="checkbox" name="is_document" value="1" @checked($edit->is_document ?? false)> {{ __('Document upload') }}</label>
                        <label class="d-block mb-0"><input type="checkbox" name="is_mandatory" value="1" @checked($edit->is_mandatory ?? true)> {{ __('Mandatory') }}</label>
                        <label class="d-block mb-0"><input type="checkbox" name="is_active" value="1" @checked($edit->is_active ?? true)> {{ __('Active') }}</label>
                    </div>
                </div>
                <button class="btn btn-primary">{{ __('Save') }}</button>
                @if($edit)<a href="{{ route('hrms.checklist.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>@endif
            </form>
        </div>
        <div class="hrms-card">
            <table class="table table-sm hrms-table">
                <thead><tr><th>#</th><th>{{ __('Item') }}</th><th>{{ __('Type') }}</th><th>{{ __('Category') }}</th><th>{{ __('Mandatory') }}</th><th>{{ __('Active') }}</th><th></th></tr></thead>
                <tbody>
                @foreach($items as $i)
                    <tr>
                        <td>{{ $i->sort_order }}</td><td>{{ $i->title }}</td>
                        <td>{{ $i->is_document ? __('Document') : __('Task') }}</td><td>{{ $i->category }}</td>
                        <td>{{ $i->is_mandatory ? __('Yes') : __('No') }}</td><td>{{ $i->is_active ? __('Yes') : __('No') }}</td>
                        <td class="text-nowrap"><a href="{{ route('hrms.checklist.index', ['edit' => $i->id]) }}" class="btn btn-sm btn-primary"><i class="fa fa-pencil"></i></a>
                            <form method="POST" action="{{ route('hrms.checklist.delete', $i->id) }}" class="hrms-inline" onsubmit="return confirm('{{ __('Delete?') }}')">@csrf<button class="btn btn-sm btn-danger"><i class="fa fa-trash"></i></button></form></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
