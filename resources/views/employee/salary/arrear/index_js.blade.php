$('#arrear-table').DataTable().clear().destroy();

var arrear_table = $('#arrear-table').DataTable({
    responsive: true,
    fixedHeader: { header: true, footer: true },
    processing: true,
    serverSide: true,
    ajax: { url: "{{ route('salary_arrear.show',$employee->id) }}" },
    columns: [
        { data: 'month_year', name: 'month_year_for' },
        { data: 'reason', name: 'reason' },
        {
            data: 'amount',
            name: 'amount',
            render: function (data) {
                if ('{{config('variable.currency_format') =='suffix'}}') return data + ' {{config('variable.currency')}}';
                return '{{config('variable.currency')}} ' + data;
            }
        },
        {
            data: 'is_processed',
            name: 'is_processed',
            render: function (data) {
                return data ? '<span class="badge badge-success">Processed</span>' : '<span class="badge badge-warning">Pending</span>';
            }
        },
        { data: 'action', name: 'action', orderable: false }
    ],
    order: [],
    language: {
        lengthMenu: '_MENU_ {{__("records per page")}}',
        info: '{{trans("file.Showing")}} _START_ - _END_ (_TOTAL_)',
        search: '{{trans("file.Search")}}',
        paginate: { previous: '{{trans("file.Previous")}}', next: '{{trans("file.Next")}}' }
    }
});
new $.fn.dataTable.FixedHeader(arrear_table);

$('#create_arrear_record').click(function () {
    $('.modal-title').text('{{__("Add Arrear")}}');
    $('#arrear_action_button').val('{{trans('file.Add')}}');
    $('#arrear_action').val('{{trans('file.Add')}}');
    $('#ArrearformModal').modal('show');
});

$('#arrear_sample_form').on('submit', function (event) {
    event.preventDefault();
    var target = $('#arrear_action').val() === '{{trans('file.Edit')}}'
        ? "{{ route('salary_arrear.update') }}"
        : "{{ route('salary_arrear.store',$employee) }}";

    $.ajax({
        url: target,
        method: "POST",
        data: new FormData(this),
        contentType: false,
        cache: false,
        processData: false,
        dataType: "json",
        success: function (data) {
            var html = '';
            if (data.errors) {
                html = '<div class="alert alert-danger">';
                for (var i = 0; i < data.errors.length; i++) html += '<p>' + data.errors[i] + '</p>';
                html += '</div>';
            }
            if (data.success) {
                html = '<div class="alert alert-success">' + data.success + '</div>';
                $('#arrear_sample_form')[0].reset();
                $('#arrear-table').DataTable().ajax.reload();
                if ($('#arrear_action').val() === '{{trans('file.Edit')}}') $('#ArrearformModal').modal('hide');
            }
            $('#arrear_form_result').html(html).slideDown(300).delay(5000).slideUp(300);
        }
    });
});

$(document).on('click', '.arrear_edit', function () {
    var id = $(this).attr('id');
    $.ajax({
        url: "{{ route('salary_arrear.index') }}/" + id + "/edit",
        dataType: "json",
        success: function (html) {
            $('.month_year').val(html.data.month_year_for);
            $('#arrear_amount').val(html.data.amount);
            $('#arrear_reason').val(html.data.reason);
            $('#arrear_hidden_id').val(html.data.id);
            $('.modal-title').text('{{trans('file.Edit')}}');
            $('#arrear_action_button').val('{{trans('file.Edit')}}');
            $('#arrear_action').val('{{trans('file.Edit')}}');
            $('#ArrearformModal').modal('show');
        }
    });
});

let arrear_delete_id;
$(document).on('click', '.arrear_delete', function () {
    arrear_delete_id = $(this).attr('id');
    $('.confirmModal').modal('show');
});

$('.arrear-close').click(function () {
    $('#arrear_sample_form')[0].reset();
    $('.confirmModal').modal('hide');
    $('#arrear-table').DataTable().ajax.reload();
});

$('.arrear-ok').click(function () {
    $.ajax({
        url: "{{ route('salary_arrear.index') }}/" + arrear_delete_id + "/delete",
        success: function () {
            $('.confirmModal').modal('hide');
            $('#arrear-table').DataTable().ajax.reload();
        }
    });
});
