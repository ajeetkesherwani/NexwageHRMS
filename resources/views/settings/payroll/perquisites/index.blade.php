@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid">
        <div class="card mb-0">
            <div class="card-body">
                <h3 class="card-title">{{ __('Perquisite Master') }}</h3>
                <p class="text-muted">{{ __('Company perquisite definitions (car, accommodation, meal, gift, etc.)') }}</p>
                <form id="perquisite_form" class="form-horizontal">
                    @csrf
                    <div class="row px-3 mb-2">
                        <div class="col-md-2"><x-company-dropdown name="company_id" id="perq_company_id" /></div>
                        <div class="col-md-2"><input type="text" name="name" class="form-control" placeholder="{{ __('Name') }}"></div>
                        <div class="col-md-2"><input type="text" name="code" class="form-control text-uppercase" placeholder="{{ __('Code') }}"></div>
                        <div class="col-md-2">
                            <select name="category" class="form-control">
                                <option value="vehicle">{{ __('Vehicle') }}</option>
                                <option value="accommodation">{{ __('Accommodation') }}</option>
                                <option value="food">{{ __('Food / Meal') }}</option>
                                <option value="gift">{{ __('Gift') }}</option>
                                <option value="utilities">{{ __('Utilities') }}</option>
                                <option value="loan">{{ __('Loan') }}</option>
                                <option value="other">{{ __('Other') }}</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="valuation_method" class="form-control">
                                <option value="fixed">{{ __('Fixed') }}</option>
                                <option value="percentage">{{ __('Percentage') }}</option>
                                <option value="per_unit">{{ __('Per unit') }}</option>
                            </select>
                        </div>
                        <div class="col-md-2 perq-field perq-fixed"><input type="number" step="0.01" name="fixed_amount" class="form-control" placeholder="{{ __('Fixed amount') }}"></div>
                    </div>
                    <div class="row px-3 mb-2 perq-field perq-pct" style="display:none;">
                        <div class="col-md-2"><input type="number" step="0.01" name="percentage_value" class="form-control" placeholder="{{ __('% value') }}"></div>
                        <div class="col-md-2">
                            <select name="percentage_base" class="form-control">
                                <option value="">{{ __('% base') }}</option>
                                <option value="basic">{{ __('Basic') }}</option>
                                <option value="gross">{{ __('Gross') }}</option>
                                <option value="ctc">{{ __('CTC') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="row px-3 mb-2">
                        <div class="col-md-2"><label><input type="checkbox" name="is_active" value="1" checked> {{ __('Active') }}</label></div>
                        <div class="col-md-2"><input type="submit" class="btn btn-success" value="{{ trans('file.Save') }}"></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <span class="perquisite_result"></span>
    <table id="perquisite-table" class="table">
        <thead>
            <tr>
                <th>{{ __('Name') }}</th>
                <th>{{ __('Code') }}</th>
                <th>{{ __('Category') }}</th>
                <th>{{ __('Method') }}</th>
                <th>{{ __('Status') }}</th>
                <th>{{ trans('file.Branch') }}</th>
                <th>{{ trans('file.action') }}</th>
            </tr>
        </thead>
    </table>
</section>
<div id="PerquisiteEditModal" class="modal fade">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-body">
                <form id="perquisite_form_edit">@csrf
                    <input type="hidden" name="hidden_id" id="perq_hidden_id">
                    <div class="row">
                        <div class="col-md-6"><x-company-dropdown name="company_id_edit" id="perq_company_edit" /></div>
                        <div class="col-md-6"><input type="text" name="name_edit" id="perq_name_edit" class="form-control"></div>
                        <div class="col-md-4"><input type="text" name="code_edit" id="perq_code_edit" class="form-control"></div>
                        <div class="col-md-4">
                            <select name="category_edit" id="perq_category_edit" class="form-control">
                                <option value="vehicle">Vehicle</option>
                                <option value="accommodation">Accommodation</option>
                                <option value="food">Food</option>
                                <option value="gift">Gift</option>
                                <option value="utilities">Utilities</option>
                                <option value="loan">Loan</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <select name="valuation_method_edit" id="perq_method_edit" class="form-control">
                                <option value="fixed">Fixed</option>
                                <option value="percentage">Percentage</option>
                                <option value="per_unit">Per unit</option>
                            </select>
                        </div>
                        <div class="col-md-4 perq-field perq-fixed"><input type="number" name="fixed_amount_edit" id="perq_fixed_edit" class="form-control"></div>
                        <div class="col-md-4 perq-field perq-pct" style="display:none;"><input type="number" name="percentage_value_edit" id="perq_pct_edit" class="form-control"></div>
                        <div class="col-md-4 perq-field perq-pct" style="display:none;">
                            <select name="percentage_base_edit" id="perq_pct_base_edit" class="form-control">
                                <option value="">{{ __('% base') }}</option>
                                <option value="basic">{{ __('Basic') }}</option>
                                <option value="gross">{{ __('Gross') }}</option>
                                <option value="ctc">{{ __('CTC') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4"><label><input type="checkbox" name="is_active_edit" id="perq_active_edit" value="1"> Active</label></div>
                    </div>
                    <input type="submit" class="btn btn-success mt-2" value="{{ trans('file.Edit') }}">
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
(function($){
    var table = $('#perquisite-table').DataTable({
        processing:true, serverSide:true,
        ajax:"{{ route('perquisite_definitions.index') }}",
        columns:[
            {data:'name'},{data:'code'},{data:'category'},{data:'valuation_method'},
            {data:'status', orderable:false},{data:'company'},{data:'action', orderable:false}
        ]
    });
    function togglePerqFields(form) {
        var method = form.find('select[name="valuation_method"], select[name="valuation_method_edit"]').val();
        if (method === 'percentage') {
            form.find('.perq-fixed').hide();
            form.find('.perq-pct').show();
        } else {
            form.find('.perq-fixed').show();
            form.find('.perq-pct').hide();
        }
    }

    togglePerqFields($('#perquisite_form'));
    togglePerqFields($('#perquisite_form_edit'));

    $('#perquisite_form select[name="valuation_method"]').on('change', function () {
        togglePerqFields($('#perquisite_form'));
    });
    $('#perquisite_form_edit select[name="valuation_method_edit"]').on('change', function () {
        togglePerqFields($('#perquisite_form_edit'));
    });

    $('#perquisite_form').on('submit',function(e){e.preventDefault();
        $.post("{{ route('perquisite_definitions.store') }}",$(this).serialize(),function(r){
            if(r.errors)$('.perquisite_result').html('<div class="alert alert-danger">'+r.errors.join('<br>')+'</div>');
            if(r.success){$('#perquisite_form')[0].reset();togglePerqFields($('#perquisite_form'));table.ajax.reload();$('.perquisite_result').html('<div class="alert alert-success">'+r.success+'</div>');}
        });
    });
    $(document).on('click','.perquisite_edit',function(){
        $.get("{{ route('perquisite_definitions.index') }}/"+$(this).attr('id')+"/edit",function(r){
            var d=r.data; $('#perq_hidden_id').val(d.id);
            $('#perq_company_edit').val(d.company_id); $('#perq_name_edit').val(d.name); $('#perq_code_edit').val(d.code);
            $('#perq_category_edit').val(d.category); $('#perq_method_edit').val(d.valuation_method);
            $('#perq_fixed_edit').val(d.fixed_amount); $('#perq_pct_edit').val(d.percentage_value);
            $('#perq_pct_base_edit').val(d.percentage_base || '');
            togglePerqFields($('#perquisite_form_edit'));
            $('#perq_active_edit').prop('checked',!!d.is_active); $('#PerquisiteEditModal').modal('show');
        });
    });
    $('#perquisite_form_edit').on('submit',function(e){e.preventDefault();
        $.post("{{ route('perquisite_definitions.update') }}",$(this).serialize(),function(r){
            if(r.success){$('#PerquisiteEditModal').modal('hide');table.ajax.reload();}
        });
    });
    $(document).on('click','.perquisite_delete',function(){
        if(confirm('{{ __("Are You Sure you want to delete this data") }}'))
            $.get("{{ route('perquisite_definitions.index') }}/"+$(this).attr('id')+"/delete",function(){table.ajax.reload();});
    });
    $(document).on('click','.perquisite_restore',function(){
        $.get("{{ route('perquisite_definitions.index') }}/"+$(this).attr('id')+"/restore",function(){table.ajax.reload();});
    });
})(jQuery);
</script>
@endpush
