$('#assets_category-table').DataTable().clear().destroy();

var table_table = $('#assets_category-table').DataTable({
    responsive: true,
    processing: true,
    serverSide: true,
    ajax: {
        url: "{{ route('assets_category.index') }}",
    },
    columns: [
        { data: 'category_name', name: 'category_name' },
        { data: 'company', name: 'company' },
        { data: 'action', name: 'action', orderable: false }
    ],
    "order": [],
    'language': {
        'lengthMenu': '_MENU_ {{ __("records per page") }}',
        "info": '{{ trans("file.Showing") }} _START_ - _END_ (_TOTAL_)',
        "search": '{{ trans("file.Search") }}',
        'paginate': {
            'previous': '{{ trans("file.Previous") }}',
            'next': '{{ trans("file.Next") }}'
        }
    },
    'lengthMenu': [[10, 25, 50, -1], [10, 25, 50, "All"]],
});
if (table_table && table_table.settings && table_table.settings().length) { new $.fn.dataTable.FixedHeader(table_table); }

$('#asset_category_submit').on('click', function(event) {
    event.preventDefault();
    let category_name = $('#asset_category_name').val();
    let company_id = $('#asset_category_company_id').val();

    $.ajax({
        url: "{{ route('assets_category.store') }}",
        method: "POST",
        data: { _token: "{{ csrf_token() }}", category_name: category_name, company_id: company_id },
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
                $('#asset_category_form')[0].reset();
                $('#assets_category-table').DataTable().ajax.reload();
            }
            $('.asset_category_result').html(html).slideDown(300).delay(5000).slideUp(300);
        }
    });
});

$(document).on('click', '.assets_category_edit', function() {
    var id = $(this).attr('id');
    $('.asset_category_result').html('');
    var target = "{{ route('assets_category.index') }}/" + id + '/edit';
    $.ajax({
        url: target,
        dataType: "json",
        success: function(html) {
            $('#asset_category_name_edit').val(html.data.category_name);
            $('#asset_category_company_id_edit').val(html.data.company_id);
            $('.selectpicker').selectpicker('refresh');
            $('#hidden_asset_category_id').val(html.data.id);
            $('#AssetCategoryEditModal').modal('show');
        }
    });
});

$('#asset_category_edit_submit').on('click', function(event) {
    event.preventDefault();
    let category_name_edit = $('#asset_category_name_edit').val();
    let company_id_edit = $('#asset_category_company_id_edit').val();
    let hidden_id = $('#hidden_asset_category_id').val();

    $.ajax({
        url: "{{ route('assets_category.update') }}",
        method: "POST",
        data: { _token: "{{ csrf_token() }}", category_name_edit: category_name_edit, company_id_edit: company_id_edit, hidden_id: hidden_id },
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
                $('#asset_category_form_edit')[0].reset();
                $('#assets_category-table').DataTable().ajax.reload();
                setTimeout(function() { $('#AssetCategoryEditModal').modal('hide'); }, 1500);
            }
            $('.asset_category_result_edit').html(html).slideDown(300).delay(5000).slideUp(300);
        }
    });
});

$(document).on('click', '.assets_category_delete', function() {
    if (!confirm('{{ __("Are you sure you want to delete this?") }}')) return;
    var id = $(this).attr('id');
    $.ajax({
        url: "{{ route('assets_category.index') }}/" + id + "/delete",
        success: function (data) {
            if (data.success) {
                $('.asset_category_result').html('<div class="alert alert-success">' + data.success + '</div>').slideDown(300).delay(4000).slideUp(300);
                $('#assets_category-table').DataTable().ajax.reload();
            }
        }
    });
});
