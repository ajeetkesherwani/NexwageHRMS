<script type="text/javascript">
(function ($) {
    "use strict";

    var isAllowance = {{ $isAllowance ? 'true' : 'false' }};
    var restoreRouteBase = "{{ $restoreRoute ?? str_replace('/delete', '/restore', $destroyRoute ?? '') }}";

    function alertHtml(type, message) {
        var tag = 'div';
        return '<' + tag + ' class="alert alert-' + type + '">' + message + '</' + tag + '>';
    }

    function toggleCalcBaseFields($scope) {
        ($scope || $(document)).find('.js-calc-type').each(function () {
            var isPercentage = $(this).val() === 'percentage';
            var $container = $(this).closest('form, .modal-body, .card-body, section');
            var $baseFields = $container.find('.calc-base-field');
            $baseFields.toggle(isPercentage);
            if (!isPercentage) {
                $baseFields.find('input[name="calculation_base"], input[name="calculation_base_edit"]').val('');
            }
        });
    }

    function updateDefaultValueHint($select) {
        var isPercentage = $select.val() === 'percentage';
        var $container = $select.closest('form, .modal-body, .card-body');
        var $defaultInput = $container.find('input[name="default_value"], input[name="default_value_edit"]').first();
        if ($defaultInput.length) {
            $defaultInput.attr('placeholder', isPercentage ? '{{ __("Percentage e.g. 40") }}' : '{{ __("Amount in rupees") }}');
        }
    }

    $(document).on('change', '.js-calc-type', function () {
        toggleCalcBaseFields($(this).closest('form, .modal-body, .card-body, section'));
        updateDefaultValueHint($(this));
    });

    toggleCalcBaseFields($('#{{ $formId }}').closest('section'));
    toggleCalcBaseFields($('#ComponentEditModal'));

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
            { data: 'calculation_type', name: 'calculation_type' },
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
                    toggleCalcBaseFields($('#{{ $formId }}').closest('section'));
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
                $('#component_company_id_edit').val(d.company_id);
                $('#component_name_edit').val(d.name);
                $('#component_code_edit').val(d.code);
                $('#component_type_edit').val(d.type);
                $('#component_category_edit').val(d.category);
                $('#component_calculation_type_edit').val(d.calculation_type);
                $('#component_calculation_base_edit').val(d.calculation_base);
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
                toggleCalcBaseFields($('#ComponentEditModal'));
                updateDefaultValueHint($('#component_calculation_type_edit'));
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
        toggleCalcBaseFields($('#ComponentEditModal'));
    });
})(jQuery);
</script>
