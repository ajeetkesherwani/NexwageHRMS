@extends('layout.main')
@section('content')
    @php
        $companyTypes = [
            'sole_proprietorship' => 'Sole Proprietorship',
            'partnership' => 'Partnership',
            'limited_liability_partnership' => 'Limited Liability Partnership (LLP)',
            'one_person_company' => 'One Person Company (OPC)',
            'section_8_company' => 'Section 8 Company (Non-Profit)',
            'government_company' => 'Government Company',
            'society' => 'Society',
            'private_limited_company' => 'Private Limited Company',
            'public_limited_company' => 'Public Limited Company',
            'public_limited_company_listed' => 'Public Limited Company (Listed)',
            'trust' => 'Trust',
        ];
    @endphp

    <section>
        <div class="container-fluid mb-3">
            @can('store-company')
                <button type="button" class="btn btn-info" name="create_record" id="create_record"><i class="fa fa-plus"></i>
                    {{ __('Add Branch') }}</button>
            @endcan
            @can('delete-company')
                <button type="button" class="btn btn-danger" name="bulk_delete" id="bulk_delete"><i class="fa fa-minus-circle"></i>
                    {{ __('Bulk delete') }}</button>
            @endcan
        </div>


        <div class="table-responsive">
            <table id="company-table" class="table ">
                <thead>
                    <tr>
                        <th class="not-exported"></th>
                        <th>{{ trans('file.Branch') }}</th>
                        <th>{{ trans('file.Email') }}</th>
                        <th>{{ trans('file.Phone') }}</th>
                        <th>{{ trans('file.City') }}</th>
                        <th>{{ trans('file.Country') }}</th>
                        <th>{{ trans('file.Attendance Radius') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="not-exported">{{ trans('file.action') }}</th>

                    </tr>
                </thead>

            </table>
        </div>
    </section>



    <div id="formModal" class="modal fade" role="dialog">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 id="exampleModalLabel" class="modal-title">{{ __('Add Branch') }}</h5>
                    <button type="button" data-dismiss="modal" id="close" aria-label="Close" class="close"><i
                            class="dripicons-cross"></i></button>
                </div>

                <div class="modal-body">
                    <span id="store_logo"></span>

                    <span id="form_result"></span>
                    <form method="post" id="sample_form" class="form-horizontal" enctype="multipart/form-data">

                        @csrf
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{ __('Branch') }} *</label>
                                <input type="text" name="company_name" id="company_name" required class="form-control"
                                    placeholder="should be unique">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{ __('Branch Type') }} *</label>
                                <select name="company_type" id="company_type" class="form-control selectpicker"
                                    data-live-search="true" data-live-search-style="contains"
                                    title='{{ __('Selecting', ['key' => __('Branch Type')]) }}...' required>
                                    <option value="" disabled selected>{{ __('Branch Type') }}</option>
                                    @foreach ($companyTypes as $key => $type)
                                        <option value="{{ $key }}">{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{ __('Trading Name') }}</label>
                                <input type="text" name="trading_name" id="trading_name" class="form-control"
                                    placeholder={{ trans('file.Optional') }}>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ __('Registration Number') }}</label>
                                <input type="text" name="registration_no" id="registration_no" class="form-control"
                                    placeholder={{ trans('file.Optional') }}>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ trans('file.Phone') }}</label>
                                <input type="text" name="contact_no" id="contact_no" class="form-control" required
                                    placeholder={{ trans('file.Phone') }}>
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{ trans('file.Email') }}</label>
                                <input type="text" name="email" id="email" class="form-control" required
                                    placeholder={{ trans('file.Email') }}>
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{ trans('file.Website') }}</label>
                                <input type="text" name="website" id="website" class="form-control"
                                    placeholder={{ trans('file.Optional') }}>
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{ __('Username') }} *</label>
                                <input type="text" name="username" id="username" class="form-control"
                                    placeholder="{{ __('Enter Username') }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ __('Password') }} </label>
                                <input type="password" name="password" id="password" class="form-control"
                                    placeholder="{{ __('Enter Password') }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ trans('file.Location') }} *</label>
                                <select name="location_id" id="location_id" class="form-control selectpicker"
                                    data-live-search="true" data-live-search-style="contains"
                                    title='{{ __('Selecting', ['key' => trans('file.Location')]) }}...' required>
                                    @foreach ($locations as $location)
                                        <option value="{{ $location->id }}" data-city="{{ $location->city }}">
                                            {{ $location->location_name }}</option>
                                    @endforeach

                                </select>
                                <small id="location_city_display" class="text-info font-weight-bold mt-1 d-block"></small>
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{ __('State') }}</label>
                                <select name="state" id="state" class="form-control selectpicker"
                                    data-live-search="true" title='{{ __('Selecting', ['key' => __('State')]) }}...'>
                                    @foreach ($states as $state)
                                        <option value="{{ $state }}">{{ $state }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{ __('Payroll Run Time') }}</label>
                                <input type="time" name="payroll_run_time" id="payroll_run_time" class="form-control"
                                    placeholder="{{ __('Select Time') }}">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{ __('Payroll Run Type') }}</label>
                                <select name="payroll_run_type" id="payroll_run_type" class="form-control selectpicker">
                                    <option value="current_month">{{ __('Current Month') }}</option>
                                    <option value="next_month">{{ __('Next Month') }}</option>
                                </select>
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{ __('Company Logo') }} </label>
                                <input type="file" name="company_logo" id="company_logo" class="form-control"
                                    placeholder={{ trans('file.Optional') }}>
                                <span id="store_logo"></span>
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{ __('GSTIN') }} *</label>
                                <input type="text" name="gstin" id="gstin" required class="form-control"
                                    placeholder="{{ __('GSTIN') }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ __('PF Establishment ID') }} *</label>
                                <input type="text" name="pf_registration" id="pf_registration" required
                                    class="form-control" placeholder="{{ __('PF Establishment ID') }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ __('ESI Code') }} *</label>
                                <input type="text" name="esi_code" id="esi_code" required class="form-control"
                                    placeholder="{{ __('ESI Code') }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ __('TAN Number') }} *</label>
                                <input type="text" name="tan_number" id="tan_number" required class="form-control"
                                    placeholder="{{ __('TAN Number') }}">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{ __('Enter Attendance Radius') }} *</label>
                                <input type="number" name="attendance_radius" id="attendance_radius" required
                                    class="form-control" placeholder="{{ __('Enter Attendance Radius') }}">
                                <small>{{ __('Enter Attendance Radius in meters') }}</small>
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{ __('Payroll Run Date') }} </label>
                                <input type="number" name="payroll_run_date" id="payroll_run_date" class="form-control"
                                    placeholder="1-31 (Optional)" min="1" max="31">
                            </div>

                            <div class="col-md-6 form-group">
                                <label>{{ __('Status') }}</label>
                                <x-status-dropdown name="is_active" id="is_active" />
                            </div>

                            <div class="col-md-12 form-group mt-2">
                                <input type="hidden" name="permissions_submitted" value="1" />
                                <div class="border rounded p-3 bg-light">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                                        <div>
                                            <label
                                                class="mb-0 font-weight-bold">{{ __('Branch Admin Permissions') }}</label>
                                            <small
                                                class="text-muted d-block">{{ __('Select the necessary permissions for this branch admin.') }}</small>
                                        </div>
                                        <div class="d-flex align-items-center mt-1 mt-sm-0">
                                            <span id="branch_perm_count" class="badge badge-info mr-3">0
                                                {{ __('selected') }}</span>
                                            <div class="custom-control custom-checkbox mb-0">
                                                <input type="checkbox" class="custom-control-input"
                                                    id="select_all_branch_permissions">
                                                <label class="custom-control-label font-weight-bold"
                                                    for="select_all_branch_permissions">{{ __('Select All') }}</label>
                                            </div>
                                        </div>
                                    </div>
                                    <input type="text" id="branch_permission_search"
                                        class="form-control form-control-sm mb-2"
                                        placeholder="{{ __('Search permissions...') }}">
                                    <div
                                        style="max-height: 280px; overflow-y: auto; border: 1px solid #dee2e6; background: #fff; padding: 10px; border-radius: 4px;">
                                        @foreach ($permissionGroups ?? [] as $groupName => $perms)
                                            <div class="branch-perm-group mb-3">
                                                <div
                                                    class="d-flex justify-content-between align-items-center border-bottom pb-1 mb-2">
                                                    <strong class="text-primary"
                                                        style="font-size: 13px;">{{ __($groupName) }}</strong>
                                                    <div class="custom-control custom-checkbox mb-0">
                                                        <input type="checkbox"
                                                            class="custom-control-input group-select-all"
                                                            id="grp_{{ \Illuminate\Support\Str::slug($groupName) }}"
                                                            data-group="{{ \Illuminate\Support\Str::slug($groupName) }}">
                                                        <label class="custom-control-label" style="font-size: 12px;"
                                                            for="grp_{{ \Illuminate\Support\Str::slug($groupName) }}">{{ __('All') }}</label>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    @foreach ($perms as $permName)
                                                        <div class="col-md-4 col-sm-6 branch-perm-item"
                                                            data-perm="{{ strtolower($permName) }}">
                                                            <div class="custom-control custom-checkbox mb-1">
                                                                <input type="checkbox"
                                                                    class="custom-control-input branch-perm-checkbox perm-group-{{ \Illuminate\Support\Str::slug($groupName) }}"
                                                                    name="permissions[]" id="perm_{{ $permName }}"
                                                                    value="{{ $permName }}"
                                                                    data-group="{{ \Illuminate\Support\Str::slug($groupName) }}">
                                                                <label class="custom-control-label"
                                                                    style="font-size: 12px; word-break: break-word;"
                                                                    for="perm_{{ $permName }}">{{ ucwords(str_replace(['-', '_'], ' ', $permName)) }}</label>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="form-group mx-3" align="center">
                                <input type="hidden" name="action" id="action" />
                                <input type="hidden" name="hidden_id" id="hidden_id" />
                                <input type="submit" name="action_button" id="action_button" class="btn btn-warning"
                                    value={{ trans('file.Add') }} />
                            </div>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    </div>







    <div class="modal fade" id="company_modal" tabindex="-1" role="dialog" aria-labelledby="basicModal"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="myModalLabel">{{ __('Company Info') }}</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                </div>
                <div class="modal-body">

                    <span id="logo_id"></span>

                    <div class="row">
                        <div class="col-md-12">

                            <div class="table-responsive">

                                <table class="table  table-bordered">
                                    <tr>
                                        <th>{{ trans('file.Company') }}</th>
                                        <td id="company_name_id"></td>
                                    </tr>

                                    <tr>
                                        <th>{{ __('Company Type') }}</th>
                                        <td id="company_type_id"></td>
                                    </tr>

                                    <tr>
                                        <th>{{ __('Trading Name') }}</th>
                                        <td id="trading_name_id"></td>
                                    </tr>

                                    <tr>
                                        <th>{{ __('Registration Number') }}</th>
                                        <td id="registration_no_id"></td>
                                    </tr>

                                    <tr>
                                        <th>{{ __('Contact Number') }}</th>
                                        <td id="contact_no_id"></td>
                                    </tr>

                                    <tr>
                                        <th>{{ trans('file.Email') }}</th>
                                        <td id="email_id"></td>
                                    </tr>

                                    <tr>
                                        <th>{{ trans('file.Website') }}</th>
                                        <td id="website_id"></td>
                                    </tr>

                                    <tr>
                                        <th>{{ __('PAN Number') }}</th>
                                        <td id="pan_no_id"></td>
                                    </tr>

                                    <tr>
                                        <th>{{ __('GSTIN') }}</th>
                                        <td id="gstin_id"></td>
                                    </tr>

                                    <tr>
                                        <th>{{ __('PF Code') }}</th>
                                        <td id="pf_code_id"></td>
                                    </tr>

                                    <tr>
                                        <th>{{ __('ESI Code') }}</th>
                                        <td id="esi_code_id"></td>
                                    </tr>

                                    <tr>
                                        <th>{{ __('PF Registration') }}</th>
                                        <td id="pf_registration_id"></td>
                                    </tr>

                                    <tr>
                                        <th>{{ __('TAN Number') }}</th>
                                        <td id="tan_number_id"></td>
                                    </tr>

                                    <tr>
                                        <th>{{ __('Attendance Radius') }}</th>
                                        <td id="attendance_radius_id"></td>
                                    </tr>

                                    <tr>
                                        <th>{{ __('Payroll Run Date') }}</th>
                                        <td id="payroll_run_date_id"></td>
                                    </tr>

                                    <tr>
                                        <th>{{ trans('file.Address') }}</th>
                                        <td>
                                            <p id="address1_id"></p>
                                            <p id="address2_id"></p>
                                            <p id="city_id"></p>
                                            <p id="state_id"></p>
                                            <p id="country_id"></p>
                                        </td>
                                    </tr>

                                    <tr>
                                        <th>{{ trans('file.ZIP') }}</th>
                                        <td id="zip_id"></td>
                                    </tr>


                                </table>

                            </div>

                        </div>
                    </div>


                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">{{ trans('file.Close') }}</button>
            </div>
        </div>
    </div>








    <div id="confirmModal" class="modal fade" role="dialog">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h2 class="modal-title">{{ trans('file.Confirmation') }}</h2>
                </div>
                <div class="modal-body">
                    <h4 align="center">{{ __('Are you sure you want to remove this data?') }}</h4>
                </div>
                <div class="modal-footer">
                    <button type="button" name="ok_button" id="ok_button"
                        class="btn btn-danger">{{ trans('file.OK') }}'
                    </button>
                    <button type="button" class="btn btn-default"
                        data-dismiss="modal">{{ trans('file.Cancel') }}</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script type="text/javascript">
        (function($) {
            "use strict";
            $(document).ready(function() {

                $('#company-table').DataTable({
                    initComplete: function() {
                        this.api().columns([2, 4]).every(function() {
                            var column = this;
                            var select = $('<select><option value=""></option></select>')
                                .appendTo($(column.footer()).empty())
                                .on('change', function() {
                                    var val = $.fn.dataTable.util.escapeRegex(
                                        $(this).val()
                                    );

                                    column
                                        .search(val ? '^' + val + '$' : '', true, false)
                                        .draw();
                                });

                            column.data().unique().sort().each(function(d, j) {
                                select.append('<option value="' + d + '">' + d +
                                    '</option>');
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
                        url: "{{ route('companies.index') }}",
                    },
                    columns: [{
                            data: 'id',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'company_name',
                            name: 'company_name',

                        },
                        {
                            data: 'email',
                            name: 'email'
                        },
                        {
                            data: 'contact_no',
                            name: 'contact_no'
                        },

                        {
                            data: 'city',
                            name: 'city'
                        },
                        {
                            data: 'country',
                            name: 'country'
                        },
                        {
                            data: 'attendance_radius',
                            name: 'attendance_radius'
                        },
                        {
                            data: 'status',
                            name: 'status',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'action',
                            name: 'action',
                            orderable: false
                        }
                    ],


                    "order": [],
                    'language': {
                        'lengthMenu': '_MENU_ {{ __('records per page') }}',
                        "info": '{{ trans('file.Showing') }} _START_ - _END_ (_TOTAL_)',
                        "search": '{{ trans('file.Search') }}',
                        'paginate': {
                            'previous': '{{ trans('file.Previous') }}',
                            'next': '{{ trans('file.Next') }}'
                        }
                    },

                    'columnDefs': [{
                            "orderable": false,
                            'targets': [0, 6, 7]
                        },
                        {
                            'render': function(data, type, row, meta) {
                                if (type == 'display') {
                                    data =
                                        '<div class="checkbox"><input type="checkbox" class="dt-checkboxes"><label></label></div>';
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


                    'select': {
                        style: 'multi',
                        selector: 'td:first-child'
                    },
                    'lengthMenu': [
                        [10, 25, 50, -1],
                        [10, 25, 50, "All"]
                    ],
                    dom: '<"row"lfB>rtip',
                    buttons: [{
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


            function refreshBranchPermissionSummary() {
                var total = $('.branch-perm-checkbox').length;
                var checked = $('.branch-perm-checkbox:checked').length;
                $('#branch_perm_count').text(checked + ' / ' + total + ' {{ __('selected') }}');
                $('#select_all_branch_permissions').prop('checked', total > 0 && checked === total);

                $('.group-select-all').each(function() {
                    var grp = $(this).data('group');
                    var grpTotal = $('.perm-group-' + grp).length;
                    var grpChecked = $('.perm-group-' + grp + ':checked').length;
                    $(this).prop('checked', grpTotal > 0 && grpChecked === grpTotal);
                });
            }

            $(document).on('change', '#select_all_branch_permissions', function() {
                $('.branch-perm-checkbox').prop('checked', $(this).is(':checked'));
                refreshBranchPermissionSummary();
            });

            $(document).on('change', '.group-select-all', function() {
                var grp = $(this).data('group');
                $('.perm-group-' + grp).prop('checked', $(this).is(':checked'));
                refreshBranchPermissionSummary();
            });

            $(document).on('change', '.branch-perm-checkbox', function() {
                refreshBranchPermissionSummary();
            });

            $('#branch_permission_search').on('input', function() {
                var q = $(this).val().toLowerCase().trim();
                $('.branch-perm-item').each(function() {
                    var name = $(this).data('perm') + ' ' + $(this).text().toLowerCase();
                    $(this).toggle(q === '' || name.indexOf(q) !== -1);
                });
                $('.branch-perm-group').each(function() {
                    if (q === '') {
                        $(this).show();
                    } else {
                        var visibleItems = $(this).find('.branch-perm-item').filter(function() {
                            return $(this).css('display') !== 'none';
                        }).length;
                        $(this).toggle(visibleItems > 0);
                    }
                });
            });

            $('#create_record').on('click', function() {

                $('.modal-title').text('{{ __('Add New Branch') }}');
                $('#action_button').val('{{ trans('file.Add') }}');
                $('#action').val('{{ trans('file.Add') }}');
                $('#store_logo').html('');
                $('#location_city_display').text('');
                $('#branch_permission_search').val('').trigger('input');
                $('.branch-perm-checkbox').prop('checked', false);
                refreshBranchPermissionSummary();
                $('#formModal').modal('show');
            });

            $('#location_id').on('change', function() {
                var city = $(this).find(':selected').data('city');
                $('#location_city_display').text(city ? '{{ __('City') }}: ' + city : '');
            });

            $(document).on('change', '.toggle-company-status', function() {
                var id = $(this).data('id');
                var isChecked = $(this).is(':checked');
                var $switch = $(this);

                $.ajax({
                    url: "{{ url('/organization/companies') }}/" + id + "/toggle-status",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#company-table').DataTable().ajax.reload(null, false);
                        } else {
                            $switch.prop('checked', !isChecked);
                            alert(response.message || 'Error toggling status');
                        }
                    },
                    error: function() {
                        $switch.prop('checked', !isChecked);
                        alert('Something went wrong.');
                    }
                });
            });

            $('#sample_form').on('submit', function(event) {
                event.preventDefault();
                if ($('#action').val() == '{{ trans('file.Add') }}') {
                    $.ajax({
                        url: "{{ route('companies.store') }}",
                        method: "POST",
                        data: new FormData(this),
                        contentType: false,
                        cache: false,
                        processData: false,
                        dataType: "json",
                        success: function(data) {
                            var html = '';
                            if (data.errors) {
                                html = '<div class="alert alert-danger">';
                                for (var count = 0; count < data.errors.length; count++) {
                                    html += '<p>' + data.errors[count] + '</p>';
                                }
                                html += '</div>';
                            }
                            if (data.success) {
                                html = '<div class="alert alert-success">' + data.success +
                                '</div>';
                                $('#sample_form')[0].reset();
                                $('select').selectpicker('refresh');
                                $('#company-table').DataTable().ajax.reload();
                            }
                            $('#form_result').html(html).slideDown(300).delay(5000).slideUp(300);
                        }
                    })
                }

                if ($('#action').val() == '{{ trans('file.Edit') }}') {
                    $.ajax({
                        url: "{{ route('companies.update') }}",
                        method: "POST",
                        data: new FormData(this),
                        contentType: false,
                        cache: false,
                        processData: false,
                        dataType: "json",
                        success: function(data) {
                            var html = '';
                            if (data.errors) {
                                html = '<div class="alert alert-danger">';
                                for (var count = 0; count < data.errors.length; count++) {
                                    html += '<p>' + data.errors[count] + '</p>';
                                }
                                html += '</div>';
                            }
                            if (data.success) {
                                html = '<div class="alert alert-success">' + data.success +
                                '</div>';
                                $('#sample_form')[0].reset();
                                $('select').selectpicker('refresh');
                                $('#company-table').DataTable().ajax.reload();
                            }
                            $('#form_result').html(html).slideDown(300).delay(5000).slideUp(300);
                        }
                    });
                }
            });


            $(document).on('click', '.edit', function() {

                var id = $(this).attr('id');
                $('#form_result').html('');

                var target = "{{ url('/organization/companies/edit') }}/" + id;


                $.ajax({
                    url: target,
                    dataType: "json",
                    success: function(html) {


                        $('#company_name').val(html.data.company_name);
                        $('#username').val(html.data.username);
                        $('#company_type').selectpicker('val', html.data.company_type);
                        $('#trading_name').val(html.data.trading_name);
                        $('#registration_no').val(html.data.registration_no);
                        $('#pan_no').val(html.data.pan_no || html.data.pan_number);
                        $('#contact_no').val(html.data.contact_no);
                        $('#email').val(html.data.email);
                        $('#website').val(html.data.website);
                        $('#location_id').selectpicker('val', html.data.location_id);
                        var selectedCity = $('#location_id').find(':selected').data('city') || (html
                            .data.location ? html.data.location.city : '');
                        $('#location_city_display').text(selectedCity ? '{{ __('City') }}: ' +
                            selectedCity : '');
                        $('#attendance_radius').val(html.data.attendance_radius);
                        $('#payroll_run_date').val(html.data.payroll_run_date);
                        $('#gstin').val(html.data.gstin);
                        $('#pf_code').val(html.data.pf_code);
                        $('#esi_code').val(html.data.esi_code);
                        $('#pf_registration').val(html.data.pf_registration);
                        $('#tan_number').val(html.data.tan_number);
                        $('#is_active').selectpicker('val', String(html.data.is_active ?? 1));
                        $('#state').selectpicker('val', html.data.state);
                        $('#payroll_run_time').val(html.data.payroll_run_time);
                        $('#payroll_run_type').selectpicker('val', html.data.payroll_run_type);
                        $('select').selectpicker('refresh');
                        // Never prefill password on edit
                        $('#password').val('');
                        $('#branch_permission_search').val('').trigger('input');
                        $('.branch-perm-checkbox').prop('checked', false);
                        if (Array.isArray(html.branch_permissions)) {
                            html.branch_permissions.forEach(function(perm) {
                                $('.branch-perm-checkbox[value="' + perm + '"]').prop(
                                    'checked', true);
                            });
                        }
                        refreshBranchPermissionSummary();
                        if (html.data.company_logo) {
                            $('#store_logo').html(
                                "<img src={{ URL::to('/public') }}/uploads/company_logo/" +
                                html.data.company_logo + " width='70'  class='img-thumbnail' />"
                                );
                            $('#store_logo').append(
                                "<input type='hidden' name='hidden_image' value='" + html.data
                                .company_logo + "'  />");
                        }
                        $('#hidden_id').val(html.data.id);
                        $('.modal-title').text('{{ trans('file.Edit') }}');
                        $('#action_button').val('{{ trans('file.Edit') }}');
                        $('#action').val('{{ trans('file.Edit') }}');
                        $('#formModal').modal('show');
                    }
                })
            });


            $(document).on('click', '.show_new', function() {

                var id = $(this).attr('id');
                $('#form_result').html('');

                var target = "{{ url('/organization/companies') }}/" + id;


                $.ajax({
                    url: target,
                    dataType: "json",
                    success: function(result) {

                        $('#company_name_id').html(result.data.company_name);
                        $('#company_type_id').html(result.data.company_type);
                        $('#trading_name_id').html(result.data.trading_name);
                        $('#registration_no_id').html(result.data.registration_no);
                        $('#contact_no_id').html(result.data.contact_no);
                        $('#email_id').html(result.data.email);
                        $('#website_id').html(result.data.website);
                        $('#pan_no_id').html(result.data.pan_no);
                        $('#address1_id').html(result.data.location.address1);
                        $('#address2_id').html(result.data.location.address2);
                        $('#city_id').html(result.data.location.city);
                        $('#state_id').html(result.data.location.state);
                        $('#country_id').html(result.data.location.country.name);
                        $('#attendance_radius_id').html(result.data.attendance_radius);
                        $('#payroll_run_date_id').html(result.data.payroll_run_date);
                        $('#zip_id').html(result.data.location.zip);
                        $('#company_modal').find('#gstin_id').html(result.data.gstin ?? '');
                        $('#company_modal').find('#pf_code_id').html(result.data.pf_code ?? '');
                        $('#company_modal').find('#esi_code_id').html(result.data.esi_code ?? '');
                        $('#company_modal').find('#pf_registration_id').html(result.data
                            .pf_registration ?? '');
                        $('#company_modal').find('#tan_number_id').html(result.data.tan_number ??
                            '');
                        if (result.data.company_logo) {
                            $('#logo_id').html(
                                "<img src={{ URL::to('/public') }}/uploads/company_logo/" +
                                result.data.company_logo +
                                " width='70'  class='img-thumbnail' />");
                            $('#logo_id').append(
                                "<input type='hidden'  name='hidden_image' value='" + result
                                .data.company_logo + "'  />");
                        }
                        $('#company_modal').modal('show');
                        $('.modal-title').text('{{ __('Company Info') }}');
                    }
                });
            });


            let lid;

            $(document).on('click', '.delete', function() {
                lid = $(this).attr('id');
                $('#confirmModal').modal('show');
                $('.modal-title').text('{{ __('DELETE Record') }}');
                $('#ok_button').text('{{ trans('file.OK') }}');

            });


            $(document).on('click', '#bulk_delete', function() {
                let table = $('#company-table').DataTable();
                let id = [];
                id = table.rows({
                    selected: true
                }).ids().toArray();
                if (id.length > 0) {
                    if (confirm("Are you sure you want to delete the selected company?")) {
                        $.ajax({
                            url: '{{ route('mass_delete_companies') }}',
                            method: 'POST',
                            data: {
                                companyIdArray: id
                            },
                            success: function(data) {
                                let html = '';
                                if (data.success) {
                                    html = '<div class="alert alert-success">' + data.success +
                                        '</div>';
                                }
                                if (data.error) {
                                    html = '<div class="alert alert-danger">' + data.error +
                                        '</div>';
                                }
                                table.ajax.reload();
                                table.rows('.selected').deselect();
                                if (data.errors) {
                                    html = '<div class="alert alert-danger">' + data.error +
                                        '</div>';
                                }
                                $('#general_result').html(html).slideDown(300).delay(5000).slideUp(
                                    300);
                            }

                        });
                    }
                } else {

                }

            });


            $('.close').on('click', function() {
                $('#sample_form')[0].reset();
                $('#store_logo').html('');
                $('#logo_id').html('');
                $('#company-table').DataTable().ajax.reload();
                $('select').selectpicker('refresh');


            });

            $('#ok_button').on('click', function() {
                var target = "{{ url('/organization/companies/delete') }}/" + lid;
                $.ajax({
                    url: target,
                    beforeSend: function() {
                        $('#ok_button').text('{{ trans('file.Deleting...') }}');
                    },
                    success: function(data) {
                        console.log(data);

                        let html = '';
                        if (data.success) {
                            html = '<div class="alert alert-success">' + data.success + '</div>';
                        }
                        if (data.error) {
                            html = '<div class="alert alert-danger">' + data.error + '</div>';
                        }
                        setTimeout(function() {
                            $('#general_result').html(html).slideDown(300).delay(5000)
                                .slideUp(300);
                            $('#confirmModal').modal('hide');
                            $('#company-table').DataTable().ajax.reload();
                        }, 2000);
                    }
                })
            });

        })(jQuery);
    </script>
@endpush
