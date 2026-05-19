@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid">
        <div class="card mb-0">
            <div class="card-body">
                <h3 class="card-title">{{ __('Salary Structure') }}</h3>
                <p class="text-muted">{{ __('Create CTC-based salary structures and map payroll components.') }}</p>
                <div class="card bg-light mb-3">
                    <div class="card-body py-2">
                        <strong>{{ __('Bulk import') }}</strong>
                        <p class="text-muted small mb-2">{{ __('One row per component. Same structure_name = one structure with multiple components.') }}</p>
                        <div class="d-flex flex-wrap align-items-center">
                            <a href="{{ route('salary_structures.template') }}" class="btn btn-outline-secondary btn-sm mr-2">{{ __('Download template') }}</a>
                            <form id="structure_import_form" class="form-inline" enctype="multipart/form-data">
                                @csrf
                                <input type="file" name="file" accept=".csv,.xlsx,.xls" class="form-control form-control-sm mr-2" required>
                                <button type="submit" class="btn btn-primary btn-sm">{{ __('Import') }}</button>
                            </form>
                        </div>
                        <span class="structure_import_result d-block mt-2"></span>
                    </div>
                </div>
                <form method="post" id="structure_form" class="form-horizontal">
                    @csrf
                    <div class="row px-3 mb-2">
                        <div class="col-md-3">
                            <x-company-dropdown name="company_id" id="structure_company_id" />
                        </div>
                        <div class="col-md-3">
                            <input type="text" name="name" class="form-control" placeholder="{{ __('Structure name') }}" required>
                        </div>
                        <div class="col-md-2">
                            <input type="number" step="0.01" min="0" name="min_ctc" class="form-control" placeholder="{{ __('Min CTC') }}">
                        </div>
                        <div class="col-md-2">
                            <input type="number" step="0.01" min="0" name="max_ctc" class="form-control" placeholder="{{ __('Max CTC') }}">
                        </div>
                        <div class="col-md-2">
                            <input type="date" name="effective_from" class="form-control">
                        </div>
                    </div>
                    <div class="row px-3 mb-2">
                        <div class="col-md-6">
                            <textarea name="description" class="form-control" rows="1" placeholder="{{ __('Description') }}"></textarea>
                        </div>
                        <div class="col-md-3">
                            <label><input type="checkbox" name="is_default" value="1"> {{ __('Default structure') }}</label>
                            <label class="ml-2"><input type="checkbox" name="is_active" value="1" checked> {{ __('Active') }}</label>
                        </div>
                        <div class="col-md-3 text-right">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="add_component_row">{{ __('Add component') }}</button>
                            <input type="submit" class="btn btn-success btn-sm" value="{{ trans('file.Save') }}">
                        </div>
                    </div>
                    <div class="table-responsive px-3">
                        <table class="table table-sm" id="structure_components_table">
                            <thead>
                                <tr>
                                    <th>{{ __('Component') }}</th>
                                    <th>{{ __('Override value') }}</th>
                                    <th>{{ __('Order') }}</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="structure_components_body"></tbody>
                        </table>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <span class="structure_result"></span>
    <div class="table-responsive">
        <table id="structure-table" class="table">
            <thead>
                <tr>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('CTC range') }}</th>
                    <th>{{ __('Components') }}</th>
                    <th>{{ trans('file.Branch') }}</th>
                    <th class="not-exported">{{ trans('file.action') }}</th>
                </tr>
            </thead>
        </table>
    </div>

    <div id="StructureEditModal" class="modal fade" role="dialog">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ trans('file.Edit') }} {{ __('Salary Structure') }}</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <span class="structure_result_edit"></span>
                <div class="modal-body">
                    <form id="structure_form_edit">
                        @csrf
                        <input type="hidden" name="hidden_id" id="structure_hidden_id">
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label>{{ trans('file.Company') }}</label>
                                <x-company-dropdown name="company_id" id="structure_company_id_edit" />
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{ __('Name') }}</label>
                                <input type="text" name="name" id="structure_name_edit" class="form-control">
                            </div>
                            <div class="col-md-2 form-group">
                                <label>{{ __('Min CTC') }}</label>
                                <input type="number" step="0.01" name="min_ctc" id="structure_min_ctc_edit" class="form-control">
                            </div>
                            <div class="col-md-2 form-group">
                                <label>{{ __('Max CTC') }}</label>
                                <input type="number" step="0.01" name="max_ctc" id="structure_max_ctc_edit" class="form-control">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label>{{ __('Effective from') }}</label>
                                <input type="date" name="effective_from" id="structure_effective_from_edit" class="form-control">
                            </div>
                            <div class="col-md-4 form-group">
                                <label><input type="checkbox" name="is_default" id="structure_is_default_edit" value="1"> {{ __('Default') }}</label>
                                <label class="ml-2"><input type="checkbox" name="is_active" id="structure_is_active_edit" value="1"> {{ __('Active') }}</label>
                            </div>
                            <div class="col-md-4 text-right">
                                <button type="button" class="btn btn-outline-primary btn-sm" id="add_component_row_edit">{{ __('Add component') }}</button>
                            </div>
                        </div>
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>{{ __('Component') }}</th>
                                    <th>{{ __('Override value') }}</th>
                                    <th>{{ __('Order') }}</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="structure_components_body_edit"></tbody>
                        </table>
                        <input type="submit" class="btn btn-success" value="{{ trans('file.Edit') }}">
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script type="text/javascript">
(function ($) {
    "use strict";

    var allComponents = @json($components);

    function componentOptions(selectedId) {
        var html = '<option value="">{{ __("Select component") }}</option>';
        allComponents.forEach(function (c) {
            var sel = (String(c.id) === String(selectedId)) ? ' selected' : '';
            html += '<option value="' + c.id + '"' + sel + '>' + c.name + ' (' + c.code + ')</option>';
        });
        return html;
    }

    function componentRow(container, row) {
        row = row || {};
        var tr = $('<tr></tr>');
        tr.append('<td><select name="salary_component_id[]" class="form-control component-select">' + componentOptions(row.salary_component_id) + '</select></td>');
        tr.append('<td><input type="number" step="0.01" name="override_value[]" class="form-control" value="' + (row.override_value || '') + '"></td>');
        tr.append('<td><input type="number" name="sort_order[]" class="form-control" value="' + (row.sort_order || 1) + '"></td>');
        tr.append('<td><button type="button" class="btn btn-danger btn-sm remove-row">&times;</button></td>');
        $(container).append(tr);
    }

    function collectComponents(container) {
        var items = [];
        $(container).find('tr').each(function (index) {
            var componentId = $(this).find('select').val();
            if (!componentId) return;
            items.push({
                salary_component_id: componentId,
                override_value: $(this).find('input[name="override_value[]"]').val() || null,
                sort_order: $(this).find('input[name="sort_order[]"]').val() || (index + 1)
            });
        });
        return items;
    }

    $('#add_component_row').on('click', function () { componentRow('#structure_components_body'); });
    $('#add_component_row_edit').on('click', function () { componentRow('#structure_components_body_edit'); });
    $(document).on('click', '.remove-row', function () { $(this).closest('tr').remove(); });

    componentRow('#structure_components_body');

    var table = $('#structure-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: "{{ route('salary_structures.index') }}" },
        columns: [
            { data: 'name', name: 'name' },
            { data: 'ctc_range', name: 'ctc_range' },
            { data: 'components_count', name: 'components_count' },
            { data: 'company', name: 'company' },
            { data: 'action', name: 'action', orderable: false }
        ],
        order: []
    });

    $('#structure_form').on('submit', function (e) {
        e.preventDefault();
        var payload = $(this).serializeArray();
        var components = collectComponents('#structure_components_body');
        payload.push({ name: 'components', value: JSON.stringify(components) });
        $.post("{{ route('salary_structures.store') }}", $.param(payload), function (response) {
            if (response.errors) {
                $('.structure_result').html('<div class="alert alert-danger">' + response.errors.join('<br>') + '</div>').slideDown(300).delay(5000).slideUp(300);
            }
            if (response.success) {
                $('#structure_form')[0].reset();
                $('#structure_components_body').empty();
                componentRow('#structure_components_body');
                table.ajax.reload();
                $('.structure_result').html('<div class="alert alert-success">' + response.success + '</div>').slideDown(300).delay(4000).slideUp(300);
            }
        });
    });

    $(document).on('click', '.structure_edit', function () {
        var id = $(this).attr('id');
        $.get("{{ route('salary_structures.index') }}/" + id + "/edit", function (response) {
            var d = response.data;
            $('#structure_hidden_id').val(d.id);
            $('#structure_company_id_edit').val(d.company_id);
            $('#structure_name_edit').val(d.name);
            $('#structure_min_ctc_edit').val(d.min_ctc);
            $('#structure_max_ctc_edit').val(d.max_ctc);
            $('#structure_effective_from_edit').val(d.effective_from ? d.effective_from.substring(0, 10) : '');
            $('#structure_is_default_edit').prop('checked', !!d.is_default);
            $('#structure_is_active_edit').prop('checked', !!d.is_active);
            $('#structure_components_body_edit').empty();
            (response.components || []).forEach(function (row) {
                componentRow('#structure_components_body_edit', row);
            });
            if (!response.components || !response.components.length) {
                componentRow('#structure_components_body_edit');
            }
            $('.selectpicker').selectpicker('refresh');
            $('#StructureEditModal').modal('show');
        });
    });

    $('#structure_form_edit').on('submit', function (e) {
        e.preventDefault();
        var payload = $(this).serializeArray();
        payload.push({ name: 'components', value: JSON.stringify(collectComponents('#structure_components_body_edit')) });
        $.post("{{ route('salary_structures.update') }}", $.param(payload), function (response) {
            if (response.errors) {
                $('.structure_result_edit').html('<div class="alert alert-danger">' + response.errors.join('<br>') + '</div>');
            }
            if (response.success) {
                $('#StructureEditModal').modal('hide');
                table.ajax.reload();
            }
        });
    });

    $(document).on('click', '.structure_delete', function () {
        if (!confirm('{{ __("Are You Sure you want to delete this data") }}')) return;
        var id = $(this).attr('id');
        $.get("{{ route('salary_structures.index') }}/" + id + "/delete", function (response) {
            table.ajax.reload();
            $('.structure_result').html('<div class="alert alert-success">' + response.success + '</div>').slideDown(300).delay(3000).slideUp(300);
        });
    });

    $('#structure_import_form').on('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(this);
        $.ajax({
            url: "{{ route('salary_structures.import') }}",
            method: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function (response) {
                var html = '';
                if (response.errors) {
                    html = '<div class="alert alert-danger">' + (Array.isArray(response.errors) ? response.errors.join('<br>') : response.errors) + '</div>';
                }
                if (response.success) {
                    html = '<div class="alert alert-success">' + response.success + '</div>';
                    $('#structure_import_form')[0].reset();
                    table.ajax.reload();
                }
                $('.structure_import_result').html(html);
            }
        });
    });
})(jQuery);
</script>
@endpush
