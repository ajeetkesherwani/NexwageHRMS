<script type="text/javascript">
(function ($) {
    "use strict";

    var isAllowance = {{ $isAllowance ? 'true' : 'false' }};
    var restoreRouteBase = "{{ $restoreRoute ?? str_replace('/delete', '/restore', $destroyRoute ?? '') }}";

    function alertHtml(type, message) {
        var tag = 'div';
        return '<' + tag + ' class="alert alert-' + type + '">' + message + '</' + tag + '>';
    }

    function togglePayrollCalcFields($scope) {
        ($scope || $(document)).find('.js-calc-type').each(function () {
            var calcType = $(this).val();
            var $container = $(this).closest('form, .modal-body, .card-body, section');
            var isPercentage = calcType === 'percentage';
            var isPerUnit = calcType === 'per_unit';
            var $baseFields = $container.find('.calc-base-field');
            var $unitFields = $container.find('.calc-unit-field');
            var $fixedFields = $container.find('.calc-fixed-field');

            $baseFields.toggle(isPercentage);
            $unitFields.toggle(isPerUnit);
            $fixedFields.toggle(!isPerUnit);

            if (!isPercentage) {
                $baseFields.find('input[name="calculation_base"], input[name="calculation_base_edit"]').val('');
            }
            if (!isPerUnit) {
                $unitFields.find('select[name="unit_type"], select[name="unit_type_edit"]').val('none');
            }

            var $hint = $container.find('.js-default-hint').first();
            if ($hint.length) {
                if (isPercentage) {
                    $hint.text('{{ __("Percentage e.g. 40") }}');
                } else if (isPerUnit) {
                    $hint.text('{{ __("Auto from rate × units if blank") }}');
                } else {
                    $hint.text('{{ __("Amount in ₹") }}');
                }
            }
        });
    }

    function updateDefaultValueHint($select) {
        togglePayrollCalcFields($select.closest('form, .modal-body, .card-body, section'));
    }

    $(document).on('change', '.js-calc-type', function () {
        togglePayrollCalcFields($(this).closest('form, .modal-body, .card-body, section'));
    });

    $(document).on('input', 'input.text-uppercase', function () {
        this.value = this.value.toUpperCase();
    });

    togglePayrollCalcFields($('#{{ $formId }}').closest('section'));
    togglePayrollCalcFields($('#ComponentEditModal'));

    if ($.fn.DataTable.isDataTable('#{{ $tableId }}')) {
        $('#{{ $tableId }}').DataTable().clear().destroy();
    }

    var statusColumn = { data: 'status', name: 'status', orderable: false };

    var table = $('#{{ $tableId }}').DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: "{{ $indexRoute }}" },
        columns: isAllowance ? [
            { data: 'name', name: 'name' },
            { data: 'code', name: 'code' },
            { data: 'payment_frequency', name: 'payment_frequency', orderable: false },
            { data: 'basis', name: 'basis', orderable: false },
            { data: 'default_value', name: 'default_value' },
            statusColumn,
            { data: 'company', name: 'company' },
            { data: 'action', name: 'action', orderable: false }
        ] : [
            { data: 'name', name: 'name' },
            { data: 'code', name: 'code' },
            { data: 'type', name: 'type' },
            { data: 'category', name: 'category' },
            { data: 'calculation_type', name: 'calculation_type' },
            { data: 'default_value', name: 'default_value' },
            statusColumn,
            { data: 'company', name: 'company' },
            { data: 'action', name: 'action', orderable: false }
        ],
        order: [],
        language: {
            lengthMenu: '_MENU_ {{ __("records per page") }}',
            search: '{{ trans("file.Search") }}',
            paginate: { previous: '{{ trans("file.Previous") }}', next: '{{ trans("file.Next") }}' }
        }
    });

    $('#{{ $formId }}').on('submit', function (e) {
        e.preventDefault();
        var data = $(this).serializeArray();
        if (isAllowance) {
            data.push({ name: 'is_allowance_form', value: 1 });
        }
        $.ajax({
            url: "{{ $storeRoute }}",
            method: 'POST',
            data: $.param(data),
            success: function (response) {
                var html = '';
                if (response.errors) {
                    html = alertHtml('danger', response.errors.join('<br>'));
                }
                if (response.success) {
                    html = alertHtml('success', response.success);
                    $('#{{ $formId }}')[0].reset();
                    togglePayrollCalcFields($('#{{ $formId }}').closest('section'));
                    table.ajax.reload();
                }
                $('.{{ $resultClass }}').html(html).slideDown(300).delay(5000).slideUp(300);
            }
        });
    });

    $(document).on('click', '.{{ $editClass }}', function () {
        var id = $(this).attr('id');
        $.ajax({
            url: "{{ $indexRoute }}/" + id + "/edit",
            dataType: 'json',
            success: function (response) {
                var d = response.data;
                $('#component_hidden_id').val(d.id);
                $('input[name="company_id_edit"]').val(d.company_id);
                $('#component_name_edit').val(d.name);
                $('#component_code_edit').val(d.code);
                $('#component_type_edit').val(d.type);
                $('#component_category_edit').val(d.category);
                $('#component_payment_frequency_edit').val(d.payment_frequency || 'monthly');
                $('#component_calculation_type_edit').val(d.calculation_type);
                $('#component_calculation_base_edit').val(d.calculation_base);
                $('#component_unit_type_edit').val(d.unit_type || 'none');
                $('#component_unit_rate_edit').val(d.unit_rate);
                $('#component_units_per_period_edit').val(d.units_per_period);
                $('#component_exempt_limit_edit').val(d.exempt_limit);
                $('#component_default_value_edit').val(d.default_value);
                $('#component_is_taxable_edit').prop('checked', !!d.is_taxable);
                $('#component_is_active_edit').prop('checked', !!d.is_active);
                $('#component_is_allowance_form').val(isAllowance ? 1 : 0);
                if (isAllowance) {
                    $('.component-type-field, .component-category-field').hide();
                } else {
                    $('.component-type-field, .component-category-field').show();
                }
                $('.selectpicker').selectpicker('refresh');
                togglePayrollCalcFields($('#ComponentEditModal'));
                $('#ComponentEditModal').modal('show');
            }
        });
    });

    $('#component_form_edit').on('submit', function (e) {
        e.preventDefault();
        $.ajax({
            url: "{{ $updateRoute }}",
            method: 'POST',
            data: $(this).serialize(),
            success: function (response) {
                var html = '';
                if (response.errors) {
                    html = alertHtml('danger', response.errors.join('<br>'));
                }
                if (response.success) {
                    html = alertHtml('success', response.success);
                    $('#ComponentEditModal').modal('hide');
                    table.ajax.reload();
                }
                $('.component_result_edit').html(html).slideDown(300).delay(4000).slideUp(300);
            }
        });
    });

    $(document).on('click', '.{{ $deleteClass }}', function () {
        if (!confirm('{{ __("Are You Sure you want to delete this data") }}')) {
            return;
        }
        var id = $(this).attr('id');
        $.ajax({
            url: "{{ $destroyRoute }}/" + id + "/delete",
            success: function (response) {
                $('.{{ $resultClass }}').html(alertHtml('success', response.success)).slideDown(300).delay(3000).slideUp(300);
                table.ajax.reload();
            }
        });
    });

    var restoreClass = isAllowance ? 'allowance_restore' : 'component_restore';
    $(document).on('click', '.' + restoreClass, function () {
        var id = $(this).attr('id');
        $.ajax({
            url: restoreRouteBase + "/" + id + "/restore",
            success: function (response) {
                $('.{{ $resultClass }}').html(alertHtml('success', response.success)).slideDown(300).delay(3000).slideUp(300);
                table.ajax.reload();
            }
        });
    });

    $('.component-modal-close').on('click', function () {
        $('#component_form_edit')[0].reset();
        togglePayrollCalcFields($('#ComponentEditModal'));
    });
})(jQuery);
</script>
