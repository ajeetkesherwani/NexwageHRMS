$('#arrear-table').DataTable().clear().destroy();

var arrear_table = $('#arrear-table').DataTable({
    responsive: true,
    fixedHeader: { header: true, footer: true },
    processing: true,
    serverSide: true,
    ajax: { url: "{{ route('salary_arrear.show',$employee->id) }}" },
    columns: [
        { data: 'month_year', name: 'month_year_for' },
        { data: 'type', name: 'arrear_type', orderable: false },
        { data: 'component', name: 'component' },
        { data: 'period', name: 'from_month', orderable: false },
        { data: 'reason', name: 'reason' },
        {
            data: 'amount',
            name: 'amount',
            render: function (data) {
                var num = parseFloat(data || 0);
                var value = num.toFixed(2);
                if ('{{config('variable.currency_format') =='suffix'}}') return value + ' {{config('variable.currency')}}';
                return '{{config('variable.currency')}} ' + value;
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
    $('#arrear_sample_form')[0].reset();
    $('#arrear_type').selectpicker('val', 'payment');
    $('#arrear_component').selectpicker('val', 'General');
    $('select').selectpicker('refresh');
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
                $('select').selectpicker('refresh');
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
            var amount = parseFloat(html.data.amount || 0);
            $('#arrear_type').selectpicker('val', html.data.arrear_type || (amount < 0 ? 'recovery' : 'payment'));
            $('#arrear_component').selectpicker('val', html.data.component || 'General');
            $('.month_year').val(html.data.month_year_for);
            $('#arrear_from_month').val(html.data.from_month || html.data.month_year_for);
            $('#arrear_to_month').val(html.data.to_month || html.data.from_month || html.data.month_year_for);
            $('#arrear_amount').val(Math.abs(amount).toFixed(2));
            $('#arrear_reason').val(html.data.reason);
            $('#arrear_hidden_id').val(html.data.id);
            $('select').selectpicker('refresh');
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
