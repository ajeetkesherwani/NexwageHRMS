$('#salary_variable-table').DataTable().clear().destroy();

var table_table = $('#salary_variable-table').DataTable({
    initComplete: function () {
        this.api().columns([3]).every(function () {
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
        url: "{{ route('salary_variable.index') }}",
    },
    columns: [
        {
            data: 'variable_name',
            name: 'variable_name',
        },
        {
            data: 'variable_type',
            name: 'variable_type',
        },
        {
            data: 'variable_value',
            name: 'variable_value',
        },
        {
            data: 'company',
            name: 'company',
        },
        {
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
});
new $.fn.dataTable.FixedHeader(table_table);

$('#salary_variable_submit').on('click', function(event) {
    event.preventDefault();
    let variable_name = $('input[name="variable_name"]').val();
    let variable_type = $('#variable_type').val();
    let variable_value = $('input[name="variable_value"]').val();
    let company_id = $('#salary_variable_company_id').val();

    $.ajax({
        url: "{{ route('salary_variable.store') }}",
        method: "POST",
        data: { variable_name:variable_name, variable_type:variable_type, variable_value:variable_value, company_id:company_id },
        success: function (data) {
            var html = '';
            if (data.errors) {
                html = '<div class="alert alert-danger">';
                for (var count = 0; count < data.errors.length; count++) {
                    html += '<p>' + data.errors[count] + '</p>';
                }
                html += '</div>';
            }
            if (data.success) {
                html = '<div class="alert alert-success">' + data.success + '</div>';
                $('#salary_variable_form')[0].reset();
                $('#salary_variable-table').DataTable().ajax.reload();
            }
            $('.salary_variable_result').html(html).slideDown(300).delay(5000).slideUp(300);
        }
    });
});

$(document).on('click', '.salary_variable_edit', function(){
    var id = $(this).attr('id');
    $('.salary_variable_result').html('');

    var target = "{{ route('salary_variable.index') }}/"+id+'/edit';
    $.ajax({
        url:target,
        dataType:"json",
        success:function(html){
            $('#variable_name_edit').val(html.data.variable_name);
            $('#variable_type_edit').val(html.data.variable_type);
            $('#variable_value_edit').val(html.data.variable_value);
            $('#salary_variable_company_id_edit').val(html.data.company_id);
            $('.selectpicker').selectpicker('refresh');

            $('#hidden_salary_variable_id').val(html.data.id);
            $('#SalaryVariableEditModal').modal('show');
        }
    })
});

$('#salary_variable_edit_submit').on('click', function(event) {
    event.preventDefault();
    let variable_name = $('input[name="variable_name_edit"]').val();
    let variable_type = $('#variable_type_edit').val();
    let variable_value = $('input[name="variable_value_edit"]').val();
    let company_id = $('#salary_variable_company_id_edit').val();
    let hidden_salary_variable_id= $('#hidden_salary_variable_id').val();

    $.ajax({
        url: "{{ route('salary_variable.update') }}",
        method: "POST",
        data: { variable_name:variable_name, variable_type:variable_type, variable_value:variable_value, company_id:company_id, hidden_salary_variable_id:hidden_salary_variable_id },
        success: function (data) {
            var html = '';
            if (data.errors) {
                html = '<div class="alert alert-danger">';
                for (var count = 0; count < data.errors.length; count++) {
                    html += '<p>' + data.errors[count] + '</p>';
                }
                html += '</div>';
            }
            if (data.success) {
                html = '<div class="alert alert-success">' + data.success + '</div>';
                $('#salary_variable_form_edit')[0].reset();
                $('#salary_variable-table').DataTable().ajax.reload();
            }
            $('.salary_variable_result_edit').html(html).slideDown(300).delay(3000).slideUp(300);
            setTimeout(function(){
                $('#SalaryVariableEditModal').modal('hide')
            }, 5000);
        }
    });
});

$(document).on('click', '.salary_variable_delete', function() {
    let delete_id = $(this).attr('id');
    let target = "{{ route('salary_variable.index') }}/" + delete_id + '/delete';
    if (confirm('{{__('Are You Sure you want to delete this data')}}')) {
        $.ajax({
            url: target,
            success: function (data) {
                var html = '';
                html = '<div class="alert alert-success">' + data.success + '</div>';
                setTimeout(function () {
                    $('#salary_variable-table').DataTable().ajax.reload();
                }, 2000);
                $('.salary_variable_result').html(html).slideDown(300).delay(3000).slideUp(300);
            }
        })
    }
});

$('#salary_variable_close').on('click', function() {
    $('#salary_variable_form')[0].reset();
    $('#salary_variable-table').DataTable().ajax.reload();
});
