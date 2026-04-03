const leaveTypeDefaults = {
    applicable_gender: 'all',
    is_accrual_based: false,
    carry_forward_allowed: false,
    is_paid: true,
    allow_exceed: false,
    requires_approval: true,
    allow_half_day: true,
    is_system_generated: false,
    year_type: 'financial',
    financial_year_start_month: 4
};

function leaveTypeToBoolean(value) {
    return value === true || value === 1 || value === '1';
}

function leaveTypeValueOrEmpty(value) {
    return value === null || typeof value === 'undefined' ? '' : value;
}

function leaveTypeToggleDependentFields(mode) {
    const suffix = mode === 'edit' ? '_edit' : '';
    const accrualVisible = $('#is_accrual_based' + suffix).is(':checked');
    const carryForwardVisible = $('#carry_forward_allowed' + suffix).is(':checked');

    $('#accrual_per_month_wrapper' + suffix).toggle(accrualVisible);
    $('#max_carry_forward_wrapper' + suffix).toggle(carryForwardVisible);
}
 
function leaveTypeToggleYearTypeFields(mode) {
    const suffix = mode === 'edit' ? '_edit' : '';
    const yearType = $('#year_type' + suffix).val();
    const wrapper = $('#financial_year_start_month_wrapper' + suffix);
    const input = $('#financial_year_start_month' + suffix);
    if (yearType === 'financial') {
        wrapper.show();
        // input.attr('required', 'required'); // selectpicker handle required slightly differently sometimes but let's keep it consistent
    } else {
        wrapper.hide();
        // input.removeAttr('required');
    }
}

function leaveTypeToggleFrequencyFields(mode) {
    const suffix = mode === 'edit' ? '_edit' : '';
    const freq = $('#allocation_frequency' + suffix).val();

    $('#allocation_day_wrapper' + suffix).hide();
    $('#allocation_month_wrapper' + suffix).hide();
    $('#allocation_offset_wrapper' + suffix).hide();

    $('#allocation_day' + suffix).removeAttr('required');
    $('#allocation_month' + suffix).removeAttr('required');
    $('#allocation_offset_days' + suffix).removeAttr('required');

    if (freq === 'monthly') {
        $('#allocation_day_wrapper' + suffix).show();
        $('#allocation_day' + suffix).attr('required', 'required');
    } else if (freq === 'quarterly') {
        $('#allocation_offset_wrapper' + suffix).show();
        $('#allocation_offset_days' + suffix).attr('required', 'required');
    } else if (freq === 'yearly') {
        $('#allocation_day_wrapper' + suffix).show();
        $('#allocation_month_wrapper' + suffix).show();
        $('#allocation_day' + suffix).attr('required', 'required');
        $('#allocation_month' + suffix).attr('required', 'required');
    }
}

function leaveTypeApplyDefaults(mode) {
    const suffix = mode === 'edit' ? '_edit' : '';
    const form = mode === 'edit' ? $('#leave_type_form_edit') : $('#leave_type_form');

    form[0].reset();

    $('#applicable_gender' + suffix).val(leaveTypeDefaults.applicable_gender);
    $('#is_accrual_based' + suffix).prop('checked', leaveTypeDefaults.is_accrual_based);
    $('#carry_forward_allowed' + suffix).prop('checked', leaveTypeDefaults.carry_forward_allowed);
    $('#is_paid' + suffix).prop('checked', leaveTypeDefaults.is_paid);
    $('#allow_exceed' + suffix).prop('checked', leaveTypeDefaults.allow_exceed);
    $('#requires_approval' + suffix).prop('checked', leaveTypeDefaults.requires_approval);
    $('#allow_half_day' + suffix).prop('checked', leaveTypeDefaults.allow_half_day);
    $('#is_system_generated' + suffix).prop('checked', leaveTypeDefaults.is_system_generated);

    $('#allocation_frequency' + suffix).val('yearly');
    $('#allocation_value' + suffix).val(0);
    $('#allocation_day' + suffix).val('');
    $('#allocation_month' + suffix).val('');
    $('#allocation_offset_days' + suffix).val(0);
    $('#pro_rata_applicable' + suffix).val(0);
    $('#year_type' + suffix).val(leaveTypeDefaults.year_type);
    $('#financial_year_start_month' + suffix).val(leaveTypeDefaults.financial_year_start_month);

    if (mode === 'edit') {
        $('#hidden_leave_id').val('');
    }

    $('#leave_company_id' + suffix).val('');
    $('.selectpicker').selectpicker('refresh');
    leaveTypeToggleDependentFields(mode);
    leaveTypeToggleFrequencyFields(mode);
    leaveTypeToggleYearTypeFields(mode);
}

function leaveTypePopulateEditForm(data) {
    $('#leave_type_edit').val(leaveTypeValueOrEmpty(data.leave_type));
    $('#leave_code_edit').val(leaveTypeValueOrEmpty(data.leave_code));
    $('#allocated_day_edit').val(leaveTypeValueOrEmpty(data.allocated_day));
    $('#max_per_month_edit').val(leaveTypeValueOrEmpty(data.max_per_month));
    $('#accrual_per_month_edit').val(leaveTypeValueOrEmpty(data.accrual_per_month));
    $('#max_carry_forward_edit').val(leaveTypeValueOrEmpty(data.max_carry_forward));
    $('#max_consecutive_days_edit').val(leaveTypeValueOrEmpty(data.max_consecutive_days));
    $('#applicable_gender_edit').val(data.applicable_gender || leaveTypeDefaults.applicable_gender);
    $('#leave_company_id_edit').val(data.company_id || '');
    $('#allocation_frequency_edit').val(data.allocation_frequency || 'yearly');
    $('#allocation_value_edit').val(data.allocation_value !== null ? data.allocation_value : 0);
    $('#allocation_day_edit').val(leaveTypeValueOrEmpty(data.allocation_day));
    $('#allocation_month_edit').val(leaveTypeValueOrEmpty(data.allocation_month));
    $('#allocation_offset_days_edit').val(data.allocation_offset_days !== null ? data.allocation_offset_days : 0);
    $('#pro_rata_applicable_edit').val(data.pro_rata_applicable ? '1' : '0');
    
    $('#is_accrual_based_edit').prop('checked', leaveTypeToBoolean(data.is_accrual_based));
    $('#carry_forward_allowed_edit').prop('checked', leaveTypeToBoolean(data.carry_forward_allowed));
    $('#is_paid_edit').prop('checked', leaveTypeToBoolean(data.is_paid));
    $('#allow_exceed_edit').prop('checked', leaveTypeToBoolean(data.allow_exceed));
    $('#requires_approval_edit').prop('checked', leaveTypeToBoolean(data.requires_approval));
    $('#allow_half_day_edit').prop('checked', leaveTypeToBoolean(data.allow_half_day));
    $('#is_system_generated_edit').prop('checked', leaveTypeToBoolean(data.is_system_generated));
    $('#hidden_leave_id').val(data.id);

    $('#year_type_edit').val(data.year_type || leaveTypeDefaults.year_type);
    $('#financial_year_start_month_edit').val(data.financial_year_start_month || leaveTypeDefaults.financial_year_start_month);

    $('.selectpicker').selectpicker('refresh');
    leaveTypeToggleDependentFields('edit');
    leaveTypeToggleFrequencyFields('edit');
    leaveTypeToggleYearTypeFields('edit');
}

function leaveTypeRenderMessage(target, type, message) {
    $(target).html('<div class="alert alert-' + type + '">' + message + '</div>').slideDown(300).delay(3000).slideUp(300);
}

function leaveTypeRenderErrors(target, errors) {
    let html = '<div class="alert alert-danger">';

    $.each(errors, function (_, error) {
        html += '<p>' + error + '</p>';
    });

    html += '</div>';

    $(target).html(html).slideDown(300).delay(5000).slideUp(300);
}

function leaveTypeHandleAjaxError(xhr, target) {
    if (xhr.responseJSON && xhr.responseJSON.errors) {
        leaveTypeRenderErrors(target, xhr.responseJSON.errors);
        return;
    }

    if (xhr.responseJSON && xhr.responseJSON.error) {
        leaveTypeRenderMessage(target, 'danger', xhr.responseJSON.error);
        return;
    }

    leaveTypeRenderMessage(target, 'danger', '{{ __("Something went wrong. Please try again.") }}');
}

$('#leave_type-table').DataTable().clear().destroy();

var table_table = $('#leave_type-table').DataTable({
    initComplete: function () {
        this.api().columns([6]).every(function () {
            var column = this;
            var select = $('<select><option value=""></option></select>')
                .appendTo($(column.footer()).empty())
                .on('change', function () {
                    var val = $.fn.dataTable.util.escapeRegex($(this).val());

                    column
                        .search(val ? '^' + val + '$' : '', true, false)
                        .draw();
                });

            column.data().unique().sort().each(function (d) {
                select.append('<option value="' + d + '">' + d + '</option>');
                $('select').selectpicker('refresh');
            });
        });
    },
    responsive: true,
    fixedHeader: {
        header: true,
        footer: true
    },
    processing: true,
    serverSide: true,
    ajax: {
        url: "{{ route('leave_type.index') }}"
    },
    columns: [
        {
            data: 'leave_name',
            name: 'leave_type'
        },
        {
            data: 'leave_code',
            name: 'leave_code'
        },
        {
            data: 'leave_per_year',
            name: 'allocated_day'
        },
        {
            data: 'max_per_month',
            name: 'max_per_month'
        },
        {
            data: 'is_paid_badge',
            name: 'is_paid',
            orderable: false,
            searchable: false
        },
        {
            data: 'allow_exceed_badge',
            name: 'allow_exceed',
            orderable: false,
            searchable: false
        },
        {
            data: 'company',
            name: 'company'
        },
        {
            data: 'action',
            name: 'action',
            orderable: false,
            searchable: false
        }
    ],
    order: [],
    language: {
        lengthMenu: '_MENU_ {{ __("records per page") }}',
        info: '{{ trans("file.Showing") }} _START_ - _END_ (_TOTAL_)',
        search: '{{ trans("file.Search") }}',
        paginate: {
            previous: '{{ trans("file.Previous") }}',
            next: '{{ trans("file.Next") }}'
        }
    },
    columnDefs: [
        {
            orderable: false,
            targets: [4, 5, 7]
        }
    ],
    select: { style: 'multi', selector: 'td:first-child' },
    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']]
});

new $.fn.dataTable.FixedHeader(table_table);

leaveTypeToggleDependentFields('create');
leaveTypeToggleDependentFields('edit');

leaveTypeToggleFrequencyFields('edit');
 
leaveTypeToggleYearTypeFields('create');
leaveTypeToggleYearTypeFields('edit');

$(document).on('change', '#is_accrual_based, #carry_forward_allowed', function () {
    leaveTypeToggleDependentFields('create');
});

$(document).on('change', '#is_accrual_based_edit, #carry_forward_allowed_edit', function () {
    leaveTypeToggleDependentFields('edit');
});

$(document).on('change', '#allocation_frequency', function () {
    leaveTypeToggleFrequencyFields('create');
});

$(document).on('change', '#allocation_frequency_edit', function () {
    leaveTypeToggleFrequencyFields('edit');
});
 
$(document).on('change', '#year_type', function () {
    leaveTypeToggleYearTypeFields('create');
});
 
$(document).on('change', '#year_type_edit', function () {
    leaveTypeToggleYearTypeFields('edit');
});

$('#leave_type_form').on('submit', function (event) {
    event.preventDefault();

    $.ajax({
        url: "{{ route('leave_type.store') }}",
        method: 'POST',
        data: $(this).serialize(),
        success: function (data) {
            if (data.success) {
                leaveTypeRenderMessage('.leave_result', 'success', data.success);
                leaveTypeApplyDefaults('create');
                $('#leave_type-table').DataTable().ajax.reload();
            }
        },
        error: function (xhr) {
            leaveTypeHandleAjaxError(xhr, '.leave_result');
        }
    });
});

$(document).on('click', '.leave_edit', function () {
    var id = $(this).attr('id');
    $('.leave_result').html('');

    $.ajax({
        url: "{{ route('leave_type.index') }}/" + id + '/edit',
        dataType: 'json',
        success: function (response) {
            leaveTypeApplyDefaults('edit');
            leaveTypePopulateEditForm(response.data);
            $('#LeaveEditModal').modal('show');
        }
    });
});

$('#leave_type_form_edit').on('submit', function (event) {
    event.preventDefault();

    let id = $('#hidden_leave_id').val();
    let target = "{{ route('leave_type.index') }}/" + id;

    // We must send _method=PUT natively, but serialize() will do it if we include a hidden _method input
    // If there isn't one, we can inject it or change method to PUT.
    var formData = $(this).serialize();
    if (formData.indexOf('_method') === -1) {
        formData += '&_method=PUT';
    }

    $.ajax({
        url: target,
        method: 'POST',
        data: formData,
        success: function (data) {
            if (data.success) {
                leaveTypeRenderMessage('.leave_result_edit', 'success', data.success);
                $('#leave_type-table').DataTable().ajax.reload();

                setTimeout(function () {
                    $('#LeaveEditModal').modal('hide');
                }, 1200);
            }
        },
        error: function (xhr) {
            leaveTypeHandleAjaxError(xhr, '.leave_result_edit');
        }
    });
});

$(document).on('click', '.leave_delete', function () {
    let delete_id = $(this).attr('id');
    let target = "{{ route('leave_type.index') }}/" + delete_id;

    if (confirm('{{ __("Are You Sure you want to delete this data") }}')) {
        $.ajax({
            url: target,
            method: 'DELETE',
            data: {
                "_token": $('meta[name="csrf-token"]').attr('content')
            },
            success: function (data) {
                if (data.success) {
                    leaveTypeRenderMessage('.leave_result', 'success', data.success);
                    setTimeout(function () {
                        $('#leave_type-table').DataTable().ajax.reload();
                    }, 500);
                    return;
                }

                if (data.error) {
                    leaveTypeRenderMessage('.leave_result', 'danger', data.error);
                }
            },
            error: function (xhr) {
                leaveTypeHandleAjaxError(xhr, '.leave_result');
            }
        });
    }
});

$('#LeaveEditModal').on('hidden.bs.modal', function () {
    leaveTypeApplyDefaults('edit');
    $('.leave_result_edit').html('');
});

$('#leave_close').on('click', function () {
    leaveTypeApplyDefaults('edit');
});
