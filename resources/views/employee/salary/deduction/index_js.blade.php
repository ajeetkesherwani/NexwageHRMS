$('#deduction-table').DataTable().clear().destroy();

var selectedMonth = $('#month_year').val();
var table_table = $('#deduction-table').DataTable({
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
            url: "{{ route('salary_deduction.show',$employee->id) }}",
            data: function (d) {
                d.month_year = selectedMonth || $('#month_year').val();
            }
        },

        columns: [
            {
                data: 'month_year',
                name: 'month_year'
            },
            {
                data: 'deduction_type',
                name: 'deduction_type',

            },
            {
                data: 'deduction_title',
                name : 'deduction_title'
            },
            {
                data: 'basis',
                name: 'basis',
                defaultContent: ''
            },
            {
                data: 'deduction_amount',
                name: 'deduction_amount',
                render: function (data) {
                    if ('{{config('variable.currency_format') =='suffix'}}') {
                        return data + ' {{config('variable.currency')}}';
                    }
                    else {
                        return '{{config('variable.currency')}} ' + data;
                    }
                }
            },
        ],


        "order": [],
        'language': {
            'lengthMenu': '_MENU_ {{__('records per page')}}',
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


        {{-- 'select': {style: 'multi', selector: 'td:first-child'}, --}}
        'lengthMenu': [[10, 25, 50, -1], [10, 25, 50, "All"]],
    });
    new $.fn.dataTable.FixedHeader(table_table);


$('#month_year').on('change', function () {
    selectedMonth = $(this).val();
    $('#deduction-table').DataTable().ajax.reload();
});
