
$('#employee_payslip-table').DataTable().clear().destroy();

$('#employee_payslip_month_year').datepicker({
    format: "MM-yyyy",
    startView: "months",
    minViewMode: 1,
    autoclose: true,
}).datepicker("setDate", new Date());


var table_table = $('#employee_payslip-table').DataTable({
    initComplete: function () {
        this.api().columns([0]).every(function () {
            var column = this;
            var select = $('<select><option value=""></option></select>')
                .appendTo($(column.footer()).empty())
                .on('change', function () {
                    var val = $.fn.dataTable.util.escapeRegex(
                        $(this).val()
                    );

                    column
                        .search(val ? '^' + val + '$' : '', true, false)
                        .draw();
                });

            column.data().unique().sort().each(function (d, j) {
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
        url: "{{ route('employee_payslip.index',$employee->id) }}",
    },

    columns: [
        {
            data: 'net_salary',
            name: 'net_salary',
render: function (data) {
if ('{{config('variable.currency_format') =='suffix'}}') {
return data + ' {{config('variable.currency')}}';
} else {
return '{{config('variable.currency')}} ' + data;

}
}
        },
        {
            data: 'month_year',
            name: 'month_year',
        },
        {
            data: 'created_at',
            name: 'created_at',

        },
        {
            data: 'status',
            name: 'status',
render: function (data) {
if (data == 1) {
return "<td><div class = 'badge badge-success'>{{trans('file.Paid')}}</div>"
    } else {
    return "<td><div class = 'badge badge-danger'>{{trans('file.Unpaid')}}</div>"
    }
    }
    },  {
            data: 'action',
            name: 'action',
            orderable: false
        }
    ],


    "order": [],
    'language': {
        'lengthMenu': '_MENU_ {{__("records per page")}}',
        "info": '{{trans("file.Showing")}} _START_ - _END_ (_TOTAL_)',
        "search": '{{trans("file.Search")}}',
        'paginate': {
            'previous': '{{trans("file.Previous")}}',
            'next': '{{trans("file.Next")}}'
        }
    },
    'columnDefs': [
        {
            "orderable": false,
            'targets': [0, 4],
        },
    ],


    'select': {style: 'multi', selector: 'td:first-child'},
    'lengthMenu': [[10, 25, 50, -1], [10, 25, 50, "All"]],
    dom: '<"row"lfB>rtip',
    buttons: [
        {
            extend: 'pdf',
            text: '<i title="export to pdf" class="fa fa-file-pdf-o"></i>',
            exportOptions: {
                columns: ':visible:Not(.not-exported)',
                rows: ':visible'
            },
        },
        {
            extend: 'csv',
            text: '<i title="export to csv" class="fa fa-file-text-o"></i>',
            exportOptions: {
                columns: ':visible:Not(.not-exported)',
                rows: ':visible'
            },
        },
        {
            extend: 'print',
            text: '<i title="print" class="fa fa-print"></i>',
            exportOptions: {
                columns: ':visible:Not(.not-exported)',
                rows: ':visible'
            },
        },
        {
            extend: 'colvis',
            text: '<i title="column visibility" class="fa fa-eye"></i>',
            columns: ':gt(0)'
        },
    ],
});
new $.fn.dataTable.FixedHeader(table_table);

$('#employee_payslip_generate').off('click').on('click', function () {
    var monthYear = $('#employee_payslip_month_year').val();
    var employeeId = "{{ $employee->id }}";
    var button = $(this);
    var resultBox = $('#employee_payslip_generate_result');

    if (!monthYear) {
        resultBox.html('<div class="alert alert-danger mb-0 py-2">{{ __("Select Month") }}</div>');
        return;
    }

    button.prop('disabled', true).text('{{ __("Generating...") }}');
    resultBox.html('');

    $.ajax({
        url: "{{ route('paySlip.generate') }}",
        type: "GET",
        data: { id: employeeId, filter_month_year: monthYear },
        dataType: "json",
        success: function (preview) {
            if (preview.error) {
                resultBox.html('<div class="alert alert-danger mb-0 py-2">' + preview.error + '</div>');
                button.prop('disabled', false).html('<i class="fa fa-check-square-o"></i> {{ __("Generate Payslip") }}');
                return;
            }

            if (!preview.data) {
                resultBox.html('<div class="alert alert-danger mb-0 py-2">{{ __("Unable to calculate payslip.") }}</div>');
                button.prop('disabled', false).html('<i class="fa fa-check-square-o"></i> {{ __("Generate Payslip") }}');
                return;
            }

            var data = preview.data;
            $.ajax({
                url: "{{ route('paySlip.index') }}/pay/" + employeeId,
                method: "POST",
                dataType: "json",
                data: {
                    _token: "{{ csrf_token() }}",
                    payslip_type: data.payslip_type,
                    basic_salary: data.basic_salary,
                    month_year: monthYear,
                    employee_id: employeeId,
                    worked_hours: data.total_hours || '',
                    total_allowance: data.total_allowance || 0,
                    total_commission: data.total_commission || 0,
                    total_overtime: data.total_overtime || 0,
                    total_other_payment: data.total_other_payment || 0,
                    total_arrear: data.total_arrear || 0,
                    total_deduction: data.total_deduction || 0,
                    total_leave_deduction: data.total_leave_deduction || 0,
                    monthly_payable: data.monthly_payable || 0,
                    amount_remaining: data.amount_remaining || 0,
                    pension_amount: data.pension_amount || 0,
                    net_salary: data.total_salary,
                    payment_amount: data.total_salary
                },
                success: function (response) {
                    var html = '';
                    if (response.payment_type_error) {
                        html = '<div class="alert alert-danger mb-0 py-2">' + response.payment_type_error + '</div>';
                    } else if (response.error) {
                        html = '<div class="alert alert-danger mb-0 py-2">' + response.error + '</div>';
                    } else if (response.success) {
                        html = '<div class="alert alert-success mb-0 py-2">' + response.success + '</div>';
                        $('#employee_payslip-table').DataTable().ajax.reload();
                    }
                    resultBox.html(html);
                },
                error: function () {
                    resultBox.html('<div class="alert alert-danger mb-0 py-2">{{ __("Unable to generate payslip.") }}</div>');
                },
                complete: function () {
                    button.prop('disabled', false).html('<i class="fa fa-check-square-o"></i> {{ __("Generate Payslip") }}');
                }
            });
        },
        error: function (xhr) {
            var message = xhr.responseJSON && xhr.responseJSON.error
                ? xhr.responseJSON.error
                : '{{ __("Unable to calculate payslip.") }}';
            resultBox.html('<div class="alert alert-danger mb-0 py-2">' + message + '</div>');
            button.prop('disabled', false).html('<i class="fa fa-check-square-o"></i> {{ __("Generate Payslip") }}');
        }
    });
});
