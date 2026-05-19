@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid">
        <div class="card mb-3">
            <div class="card-body">
                <h3 class="card-title">{{ __('Assign Employee Salary') }}</h3>
                <p class="text-muted">{{ __('Amounts pre-fill from designation defaults. You may assign equal or lower — not higher.') }}</p>
            </div>
        </div>
        <div class="row">
            <div class="col-md-7">
                <div class="card">
                    <div class="card-header">{{ __('Single employee') }}</div>
                    <div class="card-body">
                        <div class="row mb-2">
                            <div class="col-md-6"><x-company-dropdown name="company_id" id="emp_company_id" /></div>
                            <div class="col-md-6">
                                <select id="employee_id" class="form-control selectpicker" data-live-search="true">
                                    <option value="">{{ __('Select employee') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-md-6">
                                <select name="salary_structure_id" id="salary_structure_id" class="form-control">
                                    <option value="">{{ __('Salary structure (optional)') }}</option>
                                    @foreach($structures as $s)
                                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <input type="date" id="effective_from" class="form-control" value="{{ date('Y-m-d') }}">
                            </div>
                        </div>
                        <button type="button" id="load_employee_salary" class="btn btn-primary btn-sm">{{ __('Load') }}</button>
                        <form id="assign_form" class="mt-3" style="display:none;">
                            @csrf
                            <input type="hidden" name="employee_id" id="assign_employee_id">
                            <input type="hidden" name="salary_structure_id" id="assign_structure_id">
                            <input type="hidden" name="effective_from" id="assign_effective_from">
                            <p id="employee_info" class="text-muted small"></p>
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>{{ __('Component') }}</th>
                                        <th>{{ __('Max (designation)') }}</th>
                                        <th>{{ __('Amount') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="assign_body"></tbody>
                            </table>
                            <button type="submit" class="btn btn-success">{{ trans('file.Save') }}</button>
                        </form>
                        <span class="assign_result"></span>
                    </div>
                </div>
            </div>
            <div class="col-md-5">
                <div class="card">
                    <div class="card-header">{{ __('Bulk import') }}</div>
                    <div class="card-body">
                        <p class="small text-muted">{{ __('CSV columns: staff_id, component_code, amount, effective_from, structure_name') }}</p>
                        <a href="{{ route('employee_salary_assign.template') }}" class="btn btn-outline-secondary btn-sm mb-2">{{ __('Download template') }}</a>
                        <form id="bulk_import_form" enctype="multipart/form-data">
                            @csrf
                            <input type="file" name="file" class="form-control form-control-sm mb-2" accept=".csv,.xlsx,.xls" required>
                            <button type="submit" class="btn btn-primary btn-sm">{{ __('Import') }}</button>
                        </form>
                        <span class="import_result d-block mt-2"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
@push('scripts')
<script>
(function($){
    $('#emp_company_id').on('change', function(){
        $.post("{{ route('dynamic_employee') }}", {
            value: $(this).val(), first_name: 'first_name', last_name: 'last_name', _token: '{{ csrf_token() }}'
        }, function(html){
            $('#employee_id').html('<option value="">{{ __("Select employee") }}</option>'+html).selectpicker('refresh');
        });
    });
    $('#load_employee_salary').on('click', function(){
        var eid = $('#employee_id').val();
        if(!eid) return;
        $.post("{{ route('employee_salary_assign.preview') }}", { employee_id: eid, _token: '{{ csrf_token() }}' }, function(r){
            $('#assign_employee_id').val(eid);
            $('#assign_structure_id').val($('#salary_structure_id').val());
            $('#assign_effective_from').val($('#effective_from').val());
            $('#employee_info').text(r.employee.name + ' — ' + (r.employee.designation || ''));
            var tbody = $('#assign_body').empty();
            r.rows.forEach(function(row, i){
                var maxAttr = row.designation_max != null ? 'max="'+row.designation_max+'"' : '';
                var hint = row.designation_max != null ? row.designation_max : '—';
                tbody.append('<tr><td>'+row.name+' ('+row.code+')</td><td>'+hint+'</td>'+
                    '<td><input type="hidden" name="components['+i+'][salary_component_id]" value="'+row.salary_component_id+'">'+
                    '<input type="number" step="0.01" min="0" '+maxAttr+' class="form-control form-control-sm" name="components['+i+'][amount]" value="'+(row.amount||'')+'"></td></tr>');
            });
            $('#assign_form').show();
        });
    });
    $('#assign_form').on('submit', function(e){
        e.preventDefault();
        $.post("{{ route('employee_salary_assign.store') }}", $(this).serialize(), function(r){
            if(r.errors) $('.assign_result').html('<div class="alert alert-danger">'+r.errors.join('<br>')+'</div>');
            if(r.success) $('.assign_result').html('<div class="alert alert-success">'+r.success+'</div>');
        });
    });
    $('#bulk_import_form').on('submit', function(e){
        e.preventDefault();
        var fd = new FormData(this);
        $.ajax({ url:"{{ route('employee_salary_assign.import') }}", method:'POST', data:fd, processData:false, contentType:false,
            success:function(r){
                if(r.errors) $('.import_result').html('<div class="alert alert-danger">'+(Array.isArray(r.errors)?r.errors.join('<br>'):r.errors)+'</div>');
                if(r.success) $('.import_result').html('<div class="alert alert-success">'+r.success+'</div>');
            }
        });
    });
})(jQuery);
</script>
@endpush
