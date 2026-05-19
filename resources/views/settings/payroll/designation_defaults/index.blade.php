@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <h3 class="card-title">{{ __('Designation Salary Defaults') }}</h3>
                <p class="text-muted">{{ __('Set default allowance amounts per designation. Employee salary cannot exceed these defaults (can be lower).') }}</p>
                <div class="row mb-3">
                    <div class="col-md-4"><x-company-dropdown name="company_id" id="def_company_id" /></div>
                    <div class="col-md-4">
                        <select id="def_department_id" class="form-control selectpicker" data-live-search="true">
                            <option value="">{{ __('Select department') }}</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <select id="def_designation_id" class="form-control selectpicker" data-live-search="true">
                            <option value="">{{ __('Select designation') }}</option>
                        </select>
                    </div>
                </div>
                <button type="button" id="load_defaults" class="btn btn-primary btn-sm mb-2">{{ __('Load components') }}</button>
                <span class="defaults_result"></span>
                <form id="defaults_form">
                    @csrf
                    <input type="hidden" name="company_id" id="defaults_company_id">
                    <input type="hidden" name="designation_id" id="defaults_designation_id">
                    <div class="table-responsive">
                        <table class="table table-sm" id="defaults_table" style="display:none;">
                            <thead>
                                <tr>
                                    <th>{{ __('Component') }}</th>
                                    <th>{{ __('Code') }}</th>
                                    <th>{{ __('Master default') }}</th>
                                    <th>{{ __('Designation default (max for employee)') }}</th>
                                </tr>
                            </thead>
                            <tbody id="defaults_body"></tbody>
                        </table>
                    </div>
                    <button type="submit" id="save_defaults" class="btn btn-success mt-2" style="display:none;">{{ trans('file.Save') }}</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
@push('scripts')
<script>
(function($){
    $('#def_company_id').on('change', function(){
        var cid = $(this).val();
        $('#defaults_company_id').val(cid);
        $.post("{{ route('dynamic_department') }}", { value: cid, department_name: 'department_name' }, function(html){
            $('#def_department_id').html('<option value="">{{ __("Select department") }}</option>'+html).selectpicker('refresh');
        });
    });
    $('#def_department_id').on('change', function(){
        $.post("{{ route('dynamic_designation_department') }}", {
            value: $(this).val(), designation_name: 'designation_name'
        }, function(html){
            $('#def_designation_id').html('<option value="">{{ __("Select designation") }}</option>'+html).selectpicker('refresh');
        });
    });
    $('#load_defaults').on('click', function(){
        var cid = $('#def_company_id').val(), did = $('#def_designation_id').val();
        if(!cid || !did){ alert('{{ __("Select company and designation") }}'); return; }
        $('#defaults_company_id').val(cid);
        $('#defaults_designation_id').val(did);
        $.post("{{ route('designation_salary_defaults.load') }}", { company_id: cid, designation_id: did, _token: '{{ csrf_token() }}' }, function(r){
            var tbody = $('#defaults_body').empty();
            r.components.forEach(function(c, i){
                tbody.append('<tr><td>'+c.name+'</td><td>'+c.code+'</td><td>'+(c.component_default||'-')+'</td>'+
                    '<td><input type="hidden" name="defaults['+i+'][salary_component_id]" value="'+c.id+'">'+
                    '<input type="number" step="0.01" min="0" class="form-control form-control-sm" name="defaults['+i+'][default_amount]" value="'+(c.designation_default||'')+'"></td></tr>');
            });
            $('#defaults_table,#save_defaults').show();
        });
    });
    $('#defaults_form').on('submit', function(e){
        e.preventDefault();
        $.post("{{ route('designation_salary_defaults.store') }}", $(this).serialize(), function(r){
            if(r.errors) $('.defaults_result').html('<div class="alert alert-danger">'+r.errors.join('<br>')+'</div>');
            if(r.success) $('.defaults_result').html('<div class="alert alert-success">'+r.success+'</div>');
        });
    });
})(jQuery);
</script>
@endpush
