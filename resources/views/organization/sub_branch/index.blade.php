@extends('layout.main')
@section('content')

    <section>

        <div class="container-fluid mb-3">
            @can('store-sub-branch')
                <button type="button" class="btn btn-info" name="create_record" id="create_record"><i
                            class="fa fa-plus"></i> {{__('Add Sub Branch')}}</button>
            @endcan
            @can('delete-sub-branch')
                <button type="button" class="btn btn-danger" name="bulk_delete" id="bulk_delete"><i
                            class="fa fa-minus-circle"></i> {{__('Bulk delete')}}</button>
            @endcan
        </div>

        <div class="table-responsive">
            <table id="sub-branch-table" class="table ">
                <thead>
                <tr>
                    <th class="not-exported"></th>
                    <th>{{trans('file.Company')}}</th>
                    <th>{{__('Branch Code')}}</th>
                    <th>{{__('Branch Name')}}</th>
                    <th>{{trans('file.State')}}</th>
                    <th>{{trans('file.Address')}}</th>
                    <th>{{__('GSTIN')}}</th>
                    <th>{{__('PF Code')}}</th>
                    <th>{{__('ESI Code')}}</th>
                    <th>{{__('PF Registration')}}</th>
                    <th>{{__('TAN Number')}}</th>
                    <th>{{__('Attendance Radius')}}</th>
                    <th>{{trans('file.Phone')}}</th>
                    <th>{{trans('file.Email')}}</th>
                    <th class="not-exported">{{trans('file.action')}}</th>
                </tr>
                </thead>

            </table>
        </div>
    </section>

    <div id="formModal" class="modal fade" role="dialog">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 id="exampleModalLabel" class="modal-title">{{__('Add Sub Branch')}}</h5>
                    <button type="button" data-dismiss="modal" id="close" aria-label="Close" class="close"><i class="dripicons-cross"></i></button>
                </div>

                <div class="modal-body">
                    <span id="form_result"></span>
                    <form method="post" id="sample_form" class="form-horizontal">

                        @csrf
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{__('Company')}} *</label>
                                <select name="company_id" id="company_id" class="form-control selectpicker"
                                        data-live-search="true" data-live-search-style="contains"
                                        title='{{__('Selecting',['key'=>trans('file.Company')])}}...' required>
                                    @foreach($companies as $company)
                                        <option value="{{$company->id}}">{{$company->company_name}}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('Branch Code')}} *</label>
                                <input type="text" name="branch_code" id="branch_code" required class="form-control"
                                    placeholder="{{__('Branch Code')}}">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('Branch Name')}} *</label>
                                <input type="text" name="branch_name" id="branch_name" required class="form-control"
                                    placeholder="{{__('Branch Name')}}">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('Country')}} *</label>
                                <x-country-dropdown name="country" id="country" required />
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('State')}} *</label>
                                <x-state-dropdown name="state" id="state" required />
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('Address')}}</label>
                                <input type="text" name="address" id="address" class="form-control"
                                    placeholder="{{__('Address')}}">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('Pin Code')}}</label>
                                <input type="text" name="pin_code" id="pin_code" class="form-control"
                                    placeholder="{{__('Pin Code')}}">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('GSTIN')}} *</label>
                                <input type="text" name="gstin" id="gstin" required class="form-control"
                                    placeholder="{{__('GSTIN')}}">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('ESI Code')}} *</label>
                                <input type="text" name="esi_code" id="esi_code" required class="form-control"
                                    placeholder="{{__('ESI Code')}}">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('PF Establishment ID')}} *</label>
                                <input type="text" name="pf_registration" id="pf_registration" required class="form-control"
                                    placeholder="{{__('PF Establishment ID')}}">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('TAN Number')}} *</label>
                                <input type="text" name="tan_number" id="tan_number" required class="form-control"
                                    placeholder="{{__('TAN Number')}}">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{trans('file.Phone')}} *</label>
                                <input type="number" name="phone" id="phone" required class="form-control"
                                    placeholder="{{__('Enter Phone')}}">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('Email')}} *</label>
                                <input type="email" name="email" id="email" required class="form-control"
                                    placeholder="{{__('Enter Email')}}">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{__('Attendance Radius')}} *</label>
                                <input type="number" name="attendance_radius" id="attendance_radius" required class="form-control"
                                    placeholder="{{__('Enter Attendance Radius')}}">
                                <small>{{__('Enter Attendance Radius in meters')}}</small>
                            </div>

                            <div class="col-md-6 form-group" id="status_field">
                                <label>{{__('Status')}}</label>
                                <x-status-dropdown name="is_active" id="is_active" />
                            </div>

                            <div class="form-group col-md-12 mt-3" align="center">
                                <input type="hidden" name="action" id="action"/>
                                <input type="hidden" name="hidden_id" id="hidden_id"/>
                                <input type="submit" name="action_button" id="action_button" class="btn btn-warning"
                                    value={{trans('file.Add')}} />
                            </div>
                        </div>
                    </form> 
                </div>
            </div>
        </div>
    </div>


    <div class="modal fade" id="sub_branch_modal" tabindex="-1" role="dialog" aria-labelledby="basicModal"
         aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="myModalLabel">{{__('Sub Branch Info')}}</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                </div>
                <div class="modal-body">

                    <div class="row">
                        <div class="col-md-12">

                            <div class="table-responsive">

                                <table class="table  table-bordered">
                                    <tr>
                                        <th>{{trans('file.Company')}}</th>
                                        <td id="view_company_id"></td>
                                    </tr>

                                    <tr>
                                        <th>{{__('Branch Code')}}</th>
                                        <td id="view_branch_code"></td>
                                    </tr>

                                    <tr>
                                        <th>{{__('Branch Name')}}</th>
                                        <td id="view_branch_name"></td>
                                    </tr>

                                    <tr>
                                        <th>{{__('State')}}</th>
                                        <td id="view_state"></td>
                                    </tr>

                                    <tr>
                                        <th>{{__('Address')}}</th>
                                        <td id="view_address"></td>
                                    </tr>
                                    
                                    <tr>
                                        <th>{{__('GSTIN')}}</th>
                                        <td id="view_gstin"></td>
                                    </tr>

                                    <tr>
                                        <th>{{__('PF Code')}}</th>
                                        <td id="view_pf_code"></td>
                                    </tr>
                                    
                                    <tr>
                                        <th>{{__('ESI Code')}}</th>
                                        <td id="view_esi_code"></td>
                                    </tr>

                                    <tr>
                                        <th>{{__('PF Registration')}}</th>
                                        <td id="view_pf_registration"></td>
                                    </tr>

                                    <tr>
                                        <th>{{__('TAN Number')}}</th>
                                        <td id="view_tan_number"></td>
                                    </tr>

                                    <tr>
                                        <th>{{trans('file.Phone')}}</th>
                                        <td id="view_phone"></td>
                                    </tr>

                                    <tr>
                                        <th>{{trans('file.Email')}}</th>
                                        <td id="view_email"></td>
                                    </tr>


                                    <tr>
                                        <th>{{__('Attendance Radius')}}</th>
                                        <td id="view_attendance_radius"></td>
                                    </tr>

                                    <tr>
                                        <th>{{__('Status')}}</th>
                                        <td id="view_is_active"></td>
                                    </tr>

                                </table>

                            </div>

                        </div>
                    </div>


                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">{{trans('file.Close')}}</button>
            </div>
        </div>
    </div>


    <div id="confirmModal" class="modal fade" role="dialog">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h2 class="modal-title">{{trans('file.Confirmation')}}</h2>
                </div>
                <div class="modal-body">
                    <h4 align="center">{{__('Are you sure you want to remove this data?')}}</h4>
                </div>
                <div class="modal-footer">
                    <button type="button" name="ok_button" id="ok_button" class="btn btn-danger">{{trans('file.OK')}}'
                    </button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{trans('file.Cancel')}}</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script type="text/javascript">
    (function($) {
        "use strict";
        let setStateOptions, clearStates, loadStatesByCountry;
        $(document).ready(function () {
            setStateOptions = function(optionHtml, selectedValue) {
                const $state = $('#state');
                $state.html('<option value=""></option>' + (optionHtml || ''));
                // Refresh selectpicker UI first, then set selected value (if any)
                $state.selectpicker('refresh');
                if (selectedValue !== undefined && selectedValue !== null && selectedValue !== '') {
                    $state.selectpicker('val', String(selectedValue));
                } else {
                    $state.selectpicker('val', '');
                }
            };

            clearStates = function() {
                setStateOptions('', '');
            };

            loadStatesByCountry = function(countryId, selectedStateId) {
                if (!countryId) {
                    clearStates();
                    return;
                }

                $.ajax({
                    url: "{{ route('dynamic_state') }}",
                    method: "POST",
                    data: {
                        _token: $('input[name="_token"]').val(),
                        value: countryId
                    },
                    success: function (optionHtml) {
                        setStateOptions(optionHtml, selectedStateId);
                    },
                    error: function () {
                        clearStates();
                    }
                });
            };

            // When country changes (bootstrap-select), reload states
            $('#country').on('changed.bs.select', function () {
                const countryId = $(this).val();
                loadStatesByCountry(countryId, '');
            });

            $('#sub-branch-table').DataTable({
                initComplete: function () {
                    this.api().columns([2, 4]).every(function () {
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
                serverSide: true,
                ajax: {
                    url: "{{ route('sub-branches.index') }}",
                },
                columns: [
                    {
                        data: 'id',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'company',
                        name: 'company',

                    },
                    {
                        data: 'branch_code',
                        name: 'branch_code'
                    },
                    {
                        data: 'branch_name',
                        name: 'branch_name'
                    },
                    {
                        data: 'state',
                        name: 'state'
                    },
                    {
                        data: 'address',
                        name: 'address'
                    },
                    {
                        data: 'gstin',
                        name: 'gstin'
                    },
                    {
                        data: 'pf_code',
                        name: 'pf_code'
                    },
                    {
                        data: 'esi_code',
                        name: 'esi_code'
                    },
                    {
                        data: 'pf_registration',
                        name: 'pf_registration'
                    },
                    {
                        data: 'tan_number',
                        name: 'tan_number'
                    },
                    {
                        data: 'attendance_radius',
                        name: 'attendance_radius'
                    },
                    {
                        data: 'phone',
                        name: 'phone'
                    },
                    {
                        data: 'email',
                        name: 'email'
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
                        'targets': [0, 14]
                    },
                    {
                        'render': function (data, type, row, meta) {
                            if (type == 'display') {
                                data = '<div class="checkbox"><input type="checkbox" class="dt-checkboxes"><label></label></div>';
                            }

                            return data;
                        },
                        'checkboxes': {
                            'selectRow': true,
                            'selectAllRender': '<div class="checkbox"><input type="checkbox" class="dt-checkboxes"><label></label></div>'
                        },
                        'targets': [0]
                    }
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
        });


        $('#create_record').on('click', function () {

            $('.modal-title').text('{{__('Add New Sub Branch')}}');
            $('#action_button').val('{{trans("file.Add")}}');
            $('#action').val('{{trans("file.Add")}}');
            clearStates();
            $('#formModal').modal('show');
        });

        $('#sample_form').on('submit', function (event) {
            event.preventDefault();
            if ($('#action').val() == '{{trans('file.Add')}}') {
                $.ajax({
                    url: "{{ route('sub-branches.store') }}",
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
                            for (var count = 0; count < data.errors.length; count++) {
                                html += '<p>' + data.errors[count] + '</p>';
                            }
                            html += '</div>';
                        }
                        if (data.success) {
                            html = '<div class="alert alert-success">' + data.success + '</div>';
                            $('#sample_form')[0].reset();
                            $('select').selectpicker('refresh');
                            $('#sub-branch-table').DataTable().ajax.reload();
                        }
                        $('#form_result').html(html).slideDown(300).delay(5000).slideUp(300);
                    }
                })
            }

            if ($('#action').val() == '{{trans('file.Edit')}}') {
                $.ajax({
                    url: "{{ route('sub-branches.update') }}",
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
                            for (var count = 0; count < data.errors.length; count++) {
                                html += '<p>' + data.errors[count] + '</p>';
                            }
                            html += '</div>';
                        }
                        if (data.success) {
                            html = '<div class="alert alert-success">' + data.success + '</div>';
                            $('#sample_form')[0].reset();
                            $('select').selectpicker('refresh');
                            $('#sub-branch-table').DataTable().ajax.reload();
                        }
                        $('#form_result').html(html).slideDown(300).delay(5000).slideUp(300);
                    }
                });
            }
        });


        $(document).on('click', '.edit', function () {

            var id = $(this).attr('id');
            $('#form_result').html('');

            var target = "{{ url('/organization/sub-branches/edit')}}/" + id;


            $.ajax({
                url: target,
                dataType: "json",
                success: function (html) {

                    $('#company_id').selectpicker('val', html.data.company_id);
                    $('#branch_code').val(html.data.branch_code);
                    $('#branch_name').val(html.data.branch_name);
                    // Country isn't stored on sub branch; keep country empty and set state once states are loaded.
                    $('#country').selectpicker('val', '');
                    // If you later store country_id on SubBranch, call loadStatesByCountry(html.data.country_id, html.data.state)
                    $('#state').selectpicker('val', String(html.data.state || ''));
                    $('#address').val(html.data.address);
                    $('#gstin').val(html.data.gstin);
                    $('#pf_code').val(html.data.pf_code);
                    $('#esi_code').val(html.data.esi_code);
                    $('#pf_registration').val(html.data.pf_registration);
                    $('#tan_number').val(html.data.tan_number);
                    $('#attendance_radius').val(html.data.attendance_radius);
                    $('#phone').val(html.data.phone);
                    $('#email').val(html.data.email);
                    $('#is_active').selectpicker('val', String(html.data.is_active));

                    $('#hidden_id').val(html.data.id);
                    $('.modal-title').text('{{trans('file.Edit')}}');
                    $('#action_button').val('{{trans('file.Edit')}}');
                    $('#action').val('{{trans('file.Edit')}}');
                    $('#formModal').modal('show');
                }
            })
        });


        $(document).on('click', '.show', function () {

            var id = $(this).attr('id');
            $('#form_result').html('');

            var target = "{{ url('/organization/sub-branches')}}/" + id;


            $.ajax({
                url: target,
                dataType: "json",
                success: function (result) {

                    $('#view_company_id').html(result.data.company ? result.data.company.company_name : '');
                    $('#view_branch_code').html(result.data.branch_code);
                    $('#view_branch_name').html(result.data.branch_name);
                    $('#view_state').html(result.data.state);
                    $('#view_address').html(result.data.address);
                    $('#view_gstin').html(result.data.gstin);
                    $('#view_pf_code').html(result.data.pf_code);
                    $('#view_esi_code').html(result.data.esi_code);
                    $('#view_pf_registration').html(result.data.pf_registration);
                    $('#view_tan_number').html(result.data.tan_number);
                    $('#view_attendance_radius').html(result.data.attendance_radius);
                    $('#view_phone').html(result.data.phone);
                    $('#view_email').html(result.data.email);
                    $('#view_is_active').html(result.data.is_active == 1 ? '<span class="badge badge-success">{{__("Active")}}</span>' : '<span class="badge badge-danger">{{__("Inactive")}}</span>');

                    $('#sub_branch_modal').modal('show');
                    $('.modal-title').text('{{__('Sub Branch Info')}}');
                }
            });
        });


        let lid;

        $(document).on('click', '.delete', function () {
            lid = $(this).attr('id');
            $('#confirmModal').modal('show');
            $('.modal-title').text('{{__('DELETE Record')}}');
            $('#ok_button').text('{{trans('file.OK')}}');

        });


        $(document).on('click', '#bulk_delete', function () {
            let table = $('#sub-branch-table').DataTable();
            let id = [];
            id = table.rows({selected: true}).ids().toArray();
            if (id.length > 0) {
                if (confirm("Are you sure you want to delete the selected sub branch?")) {
                    $.ajax({
                        url: '{{route('mass_delete_sub_branches')}}',
                        method: 'POST',
                        data: {
                            subBranchIdArray: id
                        },
                        success: function (data) {
                            let html = '';
                            if (data.success) {
                                html = '<div class="alert alert-success">' + data.success + '</div>';
                            }
                            if (data.error) {
                                html = '<div class="alert alert-danger">' + data.error + '</div>';
                            }
                            table.ajax.reload();
                            table.rows('.selected').deselect();
                            if (data.errors) {
                                html = '<div class="alert alert-danger">' + data.error + '</div>';
                            }
                            $('#general_result').html(html).slideDown(300).delay(5000).slideUp(300);
                        }

                    });
                }
            } else {

            }

        });


        $('.close').on('click', function () {
            $('#sample_form')[0].reset();
            $('#sub-branch-table').DataTable().ajax.reload();
            $('select').selectpicker('refresh');
            clearStates();
        });

        $('#ok_button').on('click', function () {
            var target = "{{ url('/organization/sub-branches/delete')}}/" + lid;
            $.ajax({
                url: target,
                beforeSend: function () {
                    $('#ok_button').text('{{trans('file.Deleting...')}}');
                },
                success: function (data) {
                    console.log(data);
                    
                    let html = '';
                    if (data.success) {
                        html = '<div class="alert alert-success">' + data.success + '</div>';
                    }
                    if (data.error) {
                        html = '<div class="alert alert-danger">' + data.error + '</div>';
                    }
                    setTimeout(function () {
                        $('#general_result').html(html).slideDown(300).delay(5000).slideUp(300);
                        $('#confirmModal').modal('hide');
                        $('#sub-branch-table').DataTable().ajax.reload();
                    }, 2000);
                }
            })
        });

    })(jQuery);
</script>
@endpush
