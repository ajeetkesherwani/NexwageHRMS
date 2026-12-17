@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid"><span id="general_result"></span></div>
    <div class="container-fluid mb-3">
        <button type="button" class="btn btn-info" data-toggle="modal" data-target="#createModal"><i class="fa fa-plus"></i> {{__('Raise Request')}}</button>
    </div>
    
    <div class="table-responsive">
        <table id="employee-reimbursement-table" class="table">
            <thead>
                <tr>
                    <th>{{__('ID')}}</th>
                    <th>{{__('Category')}}</th>
                    <th>{{__('Start Date')}}</th>
                    <th>{{__('End Date')}}</th>
                    <th>{{__('Amount')}}</th>
                    <th>{{__('Receipt')}}</th>
                    <th>{{trans('file.Status')}}</th>
                    <th class="not-exported">{{trans('file.action')}}</th>
                </tr>
            </thead>
            <tbody>
                <!-- Populated via AJAX -->
            </tbody>
        </table>
    </div>
</section>

<!-- Create Modal -->
<div id="createModal" tabindex="-1" role="dialog" aria-labelledby="createModalLabel" aria-hidden="true" class="modal fade text-left">
    <div role="document" class="modal-dialog">
        <div class="modal-content">
            <form id="create_form" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 id="createModalLabel" class="modal-title">{{__('Raise Reimbursement Request')}}</h5>
                    <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>{{__('Category')}} *</label>
                        <select name="category_id" class="form-control selectpicker" required>
                            @foreach($categories as $category)
                                <option value="{{$category->id}}">{{$category->name}} {{$category->expense_limit ? '(Max: ₹'.$category->expense_limit.')' : ''}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>{{__('Start Date')}} *</label>
                            <input type="text" name="start_date" required class="form-control date">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('End Date')}} *</label>
                            <input type="text" name="end_date" required class="form-control date">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>{{__('Amount')}} *</label>
                        <input type="number" name="amount" step="0.01" required class="form-control">
                    </div>
                    <div class="form-group">
                        <label>{{__('Description')}}</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label>{{__('Receipt File (Image/PDF)')}} *</label>
                        <input type="file" name="receipt_file" class="form-control-file" accept="image/*,application/pdf" required>
                    </div>
                    <input type="submit" value="{{trans('file.submit')}}" class="btn btn-primary" id="btn-submit">
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true" class="modal fade text-left">
    <div role="document" class="modal-dialog">
        <div class="modal-content">
            <form id="edit_form" enctype="multipart/form-data">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header">
                    <h5 id="editModalLabel" class="modal-title">{{__('Edit Reimbursement Request')}}</h5>
                    <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>{{__('Category')}} *</label>
                        <select name="category_id" id="edit_category_id" class="form-control selectpicker" required>
                            @foreach($categories as $category)
                                <option value="{{$category->id}}">{{$category->name}} {{$category->expense_limit ? '(Max: ₹'.$category->expense_limit.')' : ''}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>{{__('Start Date')}} *</label>
                            <input type="text" name="start_date" id="edit_start_date" required class="form-control date">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('End Date')}} *</label>
                            <input type="text" name="end_date" id="edit_end_date" required class="form-control date">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>{{__('Amount')}} *</label>
                        <input type="number" name="amount" id="edit_amount" step="0.01" required class="form-control">
                    </div>
                    <div class="form-group">
                        <label>{{__('Description')}}</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label>{{__('Receipt File (Image/PDF)')}} (Leave blank if you don't want to change)</label>
                        <input type="file" name="receipt_file" class="form-control-file" accept="image/*,application/pdf">
                    </div>
                    <input type="submit" value="{{trans('file.submit')}}" class="btn btn-primary" id="btn-edit-submit">
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script type="text/javascript">
    $("ul#Self_Service_menu").siblings('a').attr('aria-expanded','true');
    $("ul#Self_Service_menu").addClass("show");
    $("ul#Self_Service_menu #employee_reimbursements").addClass("active");

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    var table = $('#employee-reimbursement-table').DataTable({
        ajax: {
            url: "{{ route('employee-reimbursements.index') }}",
            dataSrc: 'data'
        },
        columns: [
            { data: 'id' },
            { data: 'category.name', defaultContent: 'N/A' },
            { data: 'start_date' },
            { data: 'end_date' },
            { data: 'amount' },
            { 
                data: 'receipt_file',
                render: function(data) {
                    if(data) {
                        return '<a href="'+data+'" target="_blank" class="btn btn-sm btn-info"><i class="fa fa-file"></i> View</a>';
                    }
                    return 'N/A';
                }
            },
            { 
                data: 'status',
                render: function(data) {
                    if(data == 'Pending' || data == 'Applied') return '<span class="badge badge-warning">' + data + '</span>';
                    if(data == 'Approved') return '<span class="badge badge-success">Approved</span>';
                    if(data == 'Rejected') return '<span class="badge badge-danger">Rejected</span>';
                    return data ? '<span class="badge badge-secondary">' + data + '</span>' : '';
                }
            },
            {
                data: null,
                render: function(data, type, row) {
                    var actions = '<div class="btn-group">' +
                        '<button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown">Action <span class="caret"></span></button>' +
                        '<ul class="dropdown-menu edit-options dropdown-menu-right dropdown-default">';

                    if(row.status === 'Pending') {
                        actions += '<li><button type="button" data-id="'+row.id+'" class="edit-btn btn btn-link"><i class="dripicons-document-edit"></i> {{trans("file.edit")}}</button></li>' +
                                   '<li class="divider"></li>' +
                                   '<li><button type="button" data-id="'+row.id+'" class="delete-btn btn btn-link"><i class="dripicons-trash"></i> {{trans("file.delete")}}</button></li>';
                    } else {
                        // View remarks
                        actions += '<li><button type="button" data-remarks="'+(row.admin_remarks || '')+'" class="view-remarks btn btn-link"><i class="fa fa-eye"></i> View Remarks</button></li>';
                    }
                    
                    actions += '</ul></div>';
                    return actions;
                }
            }
        ]
    });

    $('.date').datepicker({
        format: '{{env("Date_Format_JS", "yyyy-mm-dd")}}',
        autoclose: true,
        todayHighlight: true
    });

    // Create
    $('#create_form').on('submit', function(e) {
        e.preventDefault();
        var formData = new FormData(this);
        $.ajax({
            url: "{{ url('/api/employee/reimbursements') }}",
            type: "POST",
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                $('#createModal').modal('hide');
                $('#create_form')[0].reset();
                table.ajax.reload();
            },
            error: function(xhr) {
                alert(xhr.responseJSON.message || 'Error occurred');
            }
        });
    });

    // Edit
    $('#employee-reimbursement-table').on('click', '.edit-btn', function() {
        var id = $(this).data('id');
        var rowData = table.row($(this).closest('tr')).data();
        
        $('#edit_id').val(rowData.id);
        $('#edit_category_id').val(rowData.category_id).selectpicker('refresh');
        $('#edit_start_date').val(rowData.start_date);
        $('#edit_end_date').val(rowData.end_date);
        $('#edit_amount').val(rowData.amount);
        $('#edit_description').val(rowData.description);
        
        $('#editModal').modal('show');
    });

    $('#edit_form').on('submit', function(e) {
        e.preventDefault();
        var id = $('#edit_id').val();
        var formData = new FormData(this);
        $.ajax({
            url: "{{ url('/api/employee/reimbursements') }}/" + id,
            type: "POST", // using POST because multipart/form-data doesn't nicely work with PUT in all browsers without spoofing
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                $('#editModal').modal('hide');
                table.ajax.reload();
            },
            error: function(xhr) {
                alert(xhr.responseJSON.message || 'Error occurred');
            }
        });
    });

    // Delete
    $('#employee-reimbursement-table').on('click', '.delete-btn', function() {
        if(confirm('Are you sure you want to delete this pending request?')) {
            var id = $(this).data('id');
            $.ajax({
                url: "{{ url('/api/employee/reimbursements') }}/" + id,
                type: "DELETE",
                success: function(response) {
                    table.ajax.reload();
                },
                error: function(xhr) {
                    alert(xhr.responseJSON.message || 'Error occurred');
                }
            });
        }
    });

    // View Remarks
    $('#employee-reimbursement-table').on('click', '.view-remarks', function() {
        var remarks = $(this).data('remarks');
        alert(remarks ? "Admin Remarks: " + remarks : "No specific remarks given.");
    });
</script>
@endpush
