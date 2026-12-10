@extends('layout.main')
@section('content')
    <section>
        <div class="container-fluid">
            <div class="card mb-0">
                <div class="card-body">
                    <h3 class="card-title">{{ __('Perquisite Master') }}</h3>
                    <p class="text-muted">
                        {{ __('Branch-wise perquisites (car, meal, accommodation, etc.) with payment frequency and per-meal/day valuation.') }}
                    </p>
                    <form id="perquisite_form" class="form-horizontal">
                        @csrf
                        <div class="row px-3 mb-2">
                            <div class="col-md-2">
                                <x-company-dropdown />
                            </div>
                            <div class="col-md-2">
                                <select name="name" class="form-control js-perq-type">
                                    <option value="vehicle">{{ __('Vehicle') }}</option>
                                    <option value="accommodation">{{ __('Accommodation') }}</option>
                                    <option value="food">{{ __('Food / Meal') }}</option>
                                    <option value="gift">{{ __('Gift') }}</option>
                                    <option value="utilities">{{ __('Utilities') }}</option>
                                    <option value="loan">{{ __('Loan') }}</option>
                                    <option value="other">{{ __('Other') }}</option>
                                </select>
                                <input type="hidden" name="category" value="vehicle">
                            </div>
                            <div class="col-md-2">
                                <input type="text" name="code" class="form-control text-uppercase js-uppercase-code"
                                    placeholder="{{ __('Code') }}">
                            </div>
                            <div class="col-md-2">
                                <select name="valuation_method" class="form-control">
                                    <option value="fixed">{{ __('Fixed') }}</option>
                                    <option value="percentage">{{ __('Percentage') }}</option>
                                    <option value="per_unit">{{ __('Per unit') }}</option>
                                    <option value="rule_based">{{ __('As per IT rule chart') }}</option>
                                </select>
                                <small class="text-muted d-block perq-rule-hint"
                                    style="display:none;">{{ __('Only for Accommodation / Vehicle') }}</small>
                            </div>
                            <div class="col-md-2">
                                <select name="payment_frequency" class="form-control">
                                    <option value="monthly">{{ __('Monthly') }}</option>
                                    <option value="quarterly">{{ __('Quarterly') }}</option>
                                    <option value="half_yearly">{{ __('Half yearly') }}</option>
                                    <option value="annual">{{ __('Annual') }}</option>
                                    <option value="one_time">{{ __('One time') }}</option>
                                </select>
                                <small class="text-muted d-block">{{ __('Frequency') }}</small>
                            </div>
                            <div class="col-md-2 perq-field perq-fixed"><input type="number" step="0.01"
                                    name="fixed_amount" class="form-control" placeholder="{{ __('Fixed amount') }}"></div>
                        </div>
                        <div class="row px-3 mb-2 perq-field perq-pct" style="display:none;">
                            <div class="col-md-3">
                                <input type="number" step="0.01" min="0" max="100" name="percentage_value"
                                    class="form-control" placeholder="{{ __('e.g. 8 for 8%') }}">

                            </div>
                            <input type="hidden" name="percentage_base" value="basic">
                        </div>
                        <div class="row px-3 mb-2 perq-field perq-unit" style="display:none;">
                            <div class="col-md-2">
                                <select name="unit_type" class="form-control">
                                    <option value="per_meal">{{ __('Per meal') }}</option>
                                    <option value="per_day">{{ __('Per day') }}</option>
                                    <option value="per_km">{{ __('Per KM') }}</option>
                                    <option value="per_unit">{{ __('Per unit') }}</option>
                                </select>
                            </div>
                            <div class="col-md-2"><input type="number" step="0.01" min="0" name="unit_rate"
                                    class="form-control" placeholder="{{ __('Rate per unit') }}"></div>
                            <div class="col-md-2"><input type="number" step="0.01" min="0"
                                    name="units_per_period" class="form-control" placeholder="{{ __('Units / month') }}">
                            </div>
                            <div class="col-md-2"><input type="number" step="0.01" min="0" name="exempt_limit"
                                    class="form-control" placeholder="{{ __('Exempt limit') }}"></div>
                        </div>
                        @include('settings.payroll.perquisites._rule_fields', [
                            'field' => 'meta',
                            'idPrefix' => 'perq_rule_',
                        ])
                        <div class="row px-3 mb-2">
                            <div class="col-md-3">
                                <label class="d-block"><input type="checkbox" name="taxable" value="1" checked>
                                    {{ __('Taxable') }}</label>
                                <label class="d-block"><input type="checkbox" name="is_active" value="1" checked>
                                    {{ __('Active') }}</label>
                            </div>
                            <div class="col-md-2"><input type="submit" class="btn btn-success"
                                    value="{{ trans('file.Save') }}"></div>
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
                    <th>{{ __('Frequency') }}</th>
                    <th>{{ __('Basis') }}</th>
                    <th>{{ __('Default') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Company') }}</th>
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
                            <div class="col-md-6">
                                @include('settings.payroll.partials.payroll_company_field', [
                                    'fieldName' => 'company_id_edit',
                                ])
                            </div>
                            <div class="col-md-4">
                                <select name="name_edit" id="perq_name_edit" class="form-control js-perq-type">
                                    <option value="vehicle">Vehicle</option>
                                    <option value="accommodation">Accommodation</option>
                                    <option value="food">Food</option>
                                    <option value="gift">Gift</option>
                                    <option value="utilities">Utilities</option>
                                    <option value="loan">Loan</option>
                                    <option value="other">Other</option>
                                </select>
                                <input type="hidden" name="category_edit" id="perq_category_edit" value="vehicle">
                            </div>
                            <div class="col-md-4">
                                <input type="text" name="code_edit" id="perq_code_edit"
                                    class="form-control text-uppercase js-uppercase-code">
                            </div>
                            <div class="col-md-4">
                                <select name="valuation_method_edit" id="perq_method_edit" class="form-control">
                                    <option value="fixed">Fixed</option>
                                    <option value="percentage">Percentage</option>
                                    <option value="per_unit">Per unit</option>
                                    <option value="rule_based">{{ __('As per IT rule chart') }}</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <select name="payment_frequency_edit" id="perq_freq_edit" class="form-control">
                                    <option value="monthly">{{ __('Monthly') }}</option>
                                    <option value="quarterly">{{ __('Quarterly') }}</option>
                                    <option value="half_yearly">{{ __('Half yearly') }}</option>
                                    <option value="annual">{{ __('Annual') }}</option>
                                    <option value="one_time">{{ __('One time') }}</option>
                                </select>
                            </div>
                            <div class="col-md-4 perq-field perq-fixed"><input type="number" name="fixed_amount_edit"
                                    id="perq_fixed_edit" class="form-control"></div>
                            <div class="col-md-4 perq-field perq-pct" style="display:none;">
                                <input type="number" step="0.01" min="0" max="100"
                                    name="percentage_value_edit" id="perq_pct_edit" class="form-control"
                                    placeholder="{{ __('e.g. 8 for 8%') }}">
                                <small class="text-muted d-block">{{ __('% of employee basic') }}</small>
                            </div>
                            <input type="hidden" name="percentage_base_edit" id="perq_pct_base_edit" value="basic">
                            <div class="col-md-4 perq-field perq-unit" style="display:none;">
                                <select name="unit_type_edit" id="perq_unit_type_edit" class="form-control">
                                    <option value="per_meal">{{ __('Per meal') }}</option>
                                    <option value="per_day">{{ __('Per day') }}</option>
                                    <option value="per_km">{{ __('Per KM') }}</option>
                                    <option value="per_unit">{{ __('Per unit') }}</option>
                                </select>
                            </div>
                            <div class="col-md-4 perq-field perq-unit" style="display:none;"><input type="number"
                                    name="unit_rate_edit" id="perq_unit_rate_edit" class="form-control"
                                    placeholder="{{ __('Rate') }}"></div>
                            <div class="col-md-4 perq-field perq-unit" style="display:none;"><input type="number"
                                    name="units_per_period_edit" id="perq_units_edit" class="form-control"
                                    placeholder="{{ __('Units/month') }}"></div>
                            <div class="col-md-4">
                                <label class="d-block"><input type="checkbox" name="taxable_edit" id="perq_taxable_edit"
                                        value="1"> {{ __('Taxable') }}</label>
                                <label class="d-block"><input type="checkbox" name="is_active_edit"
                                        id="perq_active_edit" value="1"> {{ __('Active') }}</label>
                            </div>
                        </div>
                        @include('settings.payroll.perquisites._rule_fields', [
                            'field' => 'meta_edit',
                            'idPrefix' => 'perq_rule_edit_',
                        ])
                        <div class="perquisite_result_edit"></div>
                        <input type="submit" class="btn btn-success mt-2" value="{{ trans('file.Edit') }}">
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <script>
        (function($) {
            var table = $('#perquisite-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('perquisite_definitions.index') }}",
                columns: [{
                        data: 'name'
                    }, {
                        data: 'code'
                    }, {
                        data: 'category'
                    },
                    {
                        data: 'payment_frequency',
                        orderable: false
                    },
                    {
                        data: 'basis',
                        orderable: false
                    },
                    {
                        data: 'default_amount',
                        orderable: false
                    },
                    {
                        data: 'status',
                        orderable: false
                    }, {
                        data: 'company'
                    }, {
                        data: 'action',
                        orderable: false
                    }
                ]
            });

            function togglePerqFields(form) {
                var method = form.find('select[name="valuation_method"], select[name="valuation_method_edit"]').val();
                var category = form.find('input[name="category"], input[name="category_edit"]').val();
                var isRule = method === 'rule_based';
                var ruleOk = isRule && (category === 'accommodation' || category === 'vehicle');
                form.find('.perq-pct').toggle(method === 'percentage');
                form.find('.perq-unit').toggle(method === 'per_unit');
                form.find('.perq-fixed').toggle(method === 'fixed');
                form.find('.perq-rule').hide();
                if (ruleOk) {
                    form.find('.perq-rule-' + category).show();
                }
                form.find('.perq-rule-hint').toggle(isRule && !ruleOk);
            }

            togglePerqFields($('#perquisite_form'));
            togglePerqFields($('#perquisite_form_edit'));

            function syncPerqType(select) {
                var form = select.closest('form');
                var value = select.val();
                form.find('input[name="category"], input[name="category_edit"]').val(value);
            }

            $('.js-perq-type').each(function() {
                syncPerqType($(this));
            });
            $(document).on('change', '.js-perq-type', function() {
                syncPerqType($(this));
                togglePerqFields($(this).closest('form'));
            });
            $(document).on('input', '.js-uppercase-code', function() {
                this.value = this.value.toUpperCase();
            });

            $('#perquisite_form select[name="valuation_method"]').on('change', function() {
                togglePerqFields($('#perquisite_form'));
            });
            $('#perquisite_form_edit select[name="valuation_method_edit"]').on('change', function() {
                togglePerqFields($('#perquisite_form_edit'));
            });

            $('#perquisite_form').on('submit', function(e) {
                e.preventDefault();
                $.post("{{ route('perquisite_definitions.store') }}", $(this).serialize(), function(r) {
                    if (r.errors) $('.perquisite_result').html('<div class="alert alert-danger">' + r
                        .errors.join('<br>') + '</div>');
                    if (r.success) {
                        $('#perquisite_form')[0].reset();
                        togglePerqFields($('#perquisite_form'));
                        table.ajax.reload();
                        $('.perquisite_result').html('<div class="alert alert-success">' + r.success +
                            '</div>');
                    }
                });
            });
            $(document).on('click', '.perquisite_edit', function() {
                $.get("{{ route('perquisite_definitions.index') }}/" + $(this).attr('id') + "/edit", function(
                    r) {
                    var d = r.data;
                    $('#perq_hidden_id').val(d.id);
                    $('input[name="company_id_edit"]').val(d.company_id);
                    $('#perq_name_edit').val(d.category || d.name || 'other');
                    $('#perq_code_edit').val(d.code);
                    $('#perq_category_edit').val(d.category || 'other');
                    $('#perq_method_edit').val(d.valuation_method);
                    $('#perq_freq_edit').val(d.payment_frequency || 'monthly');
                    $('#perq_fixed_edit').val(d.fixed_amount);
                    $('#perq_pct_edit').val(d.percentage_value);
                    $('#perq_pct_base_edit').val('basic');
                    $('#perq_unit_type_edit').val(d.unit_type || 'per_meal');
                    $('#perq_unit_rate_edit').val(d.unit_rate);
                    $('#perq_units_edit').val(d.units_per_period);
                    $('#perquisite_form_edit .perq-rule select').each(function() {
                        this.selectedIndex = 0;
                    });
                    if (d.meta && typeof d.meta === 'object') {
                        $.each(d.meta, function(key, value) {
                            $('#perq_rule_edit_' + key).val(String(value));
                        });
                    }
                    $('.perquisite_result_edit').empty();
                    togglePerqFields($('#perquisite_form_edit'));
                    $('#perq_taxable_edit').prop('checked', !!(d.taxable_new_regime || d
                        .taxable_old_regime));
                    $('#perq_active_edit').prop('checked', !!d.is_active);
                    $('#PerquisiteEditModal').modal('show');
                });
            });
            $('#perquisite_form_edit').on('submit', function(e) {
                e.preventDefault();
                $.post("{{ route('perquisite_definitions.update') }}", $(this).serialize(), function(r) {
                    if (r.errors) $('.perquisite_result_edit').html(
                        '<div class="alert alert-danger mt-2">' + r.errors.join('<br>') + '</div>');
                    if (r.success) {
                        $('#PerquisiteEditModal').modal('hide');
                        table.ajax.reload();
                    }
                });
            });
            $(document).on('click', '.perquisite_delete', function() {
                if (confirm('{{ __('Are You Sure you want to delete this data') }}'))
                    $.get("{{ route('perquisite_definitions.index') }}/" + $(this).attr('id') + "/delete",
                        function() {
                            table.ajax.reload();
                        });
            });
            $(document).on('click', '.perquisite_restore', function() {
                $.get("{{ route('perquisite_definitions.index') }}/" + $(this).attr('id') + "/restore",
                    function() {
                        table.ajax.reload();
                    });
            });
        })(jQuery);
    </script>
@endpush
