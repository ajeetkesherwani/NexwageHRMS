@extends('layout.main')
@section('content')
    <section>
        <div class="container-fluid"><span id="general_result"></span></div>

        <div class="container-fluid mb-3 mt-3">
            @if(auth()->user()->role_users_id == 1)
                <div class="row">
                    <div class="col-md-4">
                        <form method="GET" action="{{ route('reimbursements.index') }}">
                            <div class="form-group row">
                                <label class="col-sm-4 col-form-label">{{ __('Company') }}</label>
                                <div class="col-sm-8">
                                    <select name="company_id" id="company_id" class="form-control selectpicker"
                                        data-live-search="true" onchange="this.form.submit()">
                                        <option value="">{{ __('All Companies') }}</option>
                                        @foreach($companyData as $company)
                                            <option value="{{ $company->id }}" {{ request('company_id') == $company->id ? 'selected' : '' }}>{{ $company->company_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
            <div class="row">
                <div class="col-md-12">
                    <button type="button" class="btn btn-info" data-toggle="modal" data-target="#createModal">
                        <i class="fa fa-plus"></i> {{__('Add Reimbursement for Employee')}}
                    </button>
                </div>
            </div>
        </div>

        <div class="table-responsive mt-3">
            <table id="reimbursement-table" class="table">
                <thead>
                    <tr>
                        <th class="not-exported"></th>
                        <th>{{__('Employee')}}</th>
                        <th>{{__('Category')}}</th>
                        <th>{{__('Start Date')}}</th>
                        <th>{{__('End Date')}}</th>
                        <th>{{__('Amount')}}</th>
                        <th>{{__('Description')}}</th>
                        <th>{{__('Receipt')}}</th>
                        <th>{{trans('file.Status')}}</th>
                        <th class="not-exported">{{trans('file.action')}}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reimbursements as $key => $reimbursement)
                        <tr data-id="{{$reimbursement->id}}">
                            <td>{{$key}}</td>
                            <td>{{$reimbursement->employee->first_name}} {{$reimbursement->employee->last_name}}</td>
                            <td>{{$reimbursement->category->name ?? ''}}</td>
                            <td>{{$reimbursement->start_date}}</td>
                            <td>{{$reimbursement->end_date}}</td>
                            <td>{{$reimbursement->amount}}</td>
                            <td>{{$reimbursement->description ?: '-'}}</td>
                            <td>
                                @if($reimbursement->receipt_file)
                                    <a href="{{asset('uploads/reimbursements/' . $reimbursement->receipt_file)}}" target="_blank"
                                        class="btn btn-sm btn-info"><i class="fa fa-file"></i> View</a>
                                @else
                                    N/A
                                @endif
                            </td>
                            <td>
                                @if($reimbursement->status == 'Pending')
                                    <span class="badge badge-warning">Pending</span>
                                @elseif($reimbursement->status == 'Approved')
                                    <span class="badge badge-success">Approved</span>
                                @else
                                    <span class="badge badge-danger">Rejected</span>
                                @endif
                            </td>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown"
                                        aria-haspopup="true" aria-expanded="false">{{trans('file.action')}}
                                        <span class="caret"></span>
                                        <span class="sr-only">Toggle Dropdown</span>
                                    </button>
                                    <ul class="dropdown-menu edit-options dropdown-menu-right dropdown-default" user="menu">
                                        @if($reimbursement->status == 'Pending')
                                            <li>
                                                <button type="button" data-id="{{$reimbursement->id}}"
                                                    class="action-btn btn btn-link"><i class="dripicons-document-edit"></i>
                                                    {{__('Review')}}</button>
                                            </li>
                                            <li class="divider"></li>
                                        @endif
                                        <li>
                                            <button type="button" class="btn btn-link view-remarks-btn"
                                                data-remarks="{{$reimbursement->admin_remarks}}"><i class="fa fa-eye"></i>
                                                {{__('Remarks')}}</button>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <!-- Review Modal -->
    <div id="reviewModal" tabindex="-1" role="dialog" aria-labelledby="reviewModalLabel" aria-hidden="true"
        class="modal fade text-left">
        <div role="document" class="modal-dialog">
            <div class="modal-content">
                <form id="review_form" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 id="reviewModalLabel" class="modal-title">{{__('Review Reimbursement')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span
                                aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>{{trans('file.Status')}} *</label>
                            <select name="status" class="form-control selectpicker" required>
                                <option value="Approved">Approve</option>
                                <option value="Rejected">Reject</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>{{__('Manager Remarks')}}</label>
                            <textarea name="admin_remarks" class="form-control" rows="3"></textarea>
                        </div>
                        <input type="submit" value="{{__('Process')}}" class="btn btn-primary">
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Create Modal -->
    <div id="createModal" tabindex="-1" role="dialog" aria-labelledby="createModalLabel" aria-hidden="true"
        class="modal fade text-left">
        <div role="document" class="modal-dialog">
            <div class="modal-content">
                <form id="create_form" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 id="createModalLabel" class="modal-title">{{__('Add Reimbursement for Employee')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span
                                aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                        @if(auth()->user()->role_users_id == 1 || auth()->user()->userType === 'company')
                            <div class="form-group">
                                <label>{{ __('Branch') }} *</label>
                                <select name="modal_company_tracker" id="modal_company_id" class="form-control selectpicker"
                                    data-live-search="true" required>
                                    <option value="">{{ __('Select Branch') }}</option>
                                    @foreach($companyData as $company)
                                        <option value="{{ $company->id }}" {{ $modal_company_id == $company->id ? 'selected' : '' }}>
                                            {{ $company->company_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <input type="hidden" id="modal_company_id" value="{{ $modal_company_id }}">
                        @endif
                        <div class="form-group">
                            <label>{{__('Employee')}} *</label>
                            <select name="employee_id" class="form-control selectpicker" data-live-search="true" required>
                                <option value="">{{__('Select Employee')}}</option>
                                @foreach($employees as $employee)
                                    <option value="{{$employee->id}}">{{$employee->first_name}} {{$employee->last_name}}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>{{__('Category')}} *</label>
                            <select name="category_id" class="form-control selectpicker" data-live-search="true" required>
                                <option value="">{{__('Select Category')}}</option>
                                @foreach($categories as $category)
                                    <option value="{{$category->id}}">{{$category->name}}
                                        {{$category->expense_limit ? '(Max: ₹' . $category->expense_limit . ')' : ''}}</option>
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
                            <input type="file" name="receipt_file" class="form-control-file"
                                accept="image/*,application/pdf" required>
                        </div>
                        <input type="submit" value="{{trans('file.submit')}}" class="btn btn-primary" id="btn-submit">
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script type="text/javascript">
        $("ul#Core_hr_menu").siblings('a').attr('aria-expanded', 'true');
        $("ul#Core_hr_menu").addClass("show");
        $("ul#Core_hr_menu #reimbursements").addClass("active");

        $(document).ready(function () {
            $('#reimbursement-table').DataTable({
                "order": [],
                'language': {
                    'lengthMenu': '_MENU_ {{trans("file.records per page")}}',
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
                        'targets': [0, 6, 8]
                    }
                ],
                'select': { style: 'multi', selector: 'td:first-child' },
                'lengthMenu': [[10, 25, 50, -1], [10, 25, 50, "All"]],
            });
        });

        $('.action-btn').on('click', function () {
            var id = $(this).data('id');
            $('#review_form').attr('action', "{{url('reimbursements')}}/" + id + "/status");
            $('#reviewModal').modal('show');
        });

        $(document).on('click', '.view-remarks-btn', function () {
            var remarks = $(this).attr('data-remarks');
            if (!remarks || !remarks.trim()) remarks = "No remarks available.";
            alert(remarks);
        });

        $('.date').datepicker({
            format: '{{env("Date_Format_JS", "yyyy-mm-dd")}}',
            autoclose: true,
            todayHighlight: true
        });

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        $('#modal_company_id').on('change', function () {
            var comp_id = $(this).val();
            if (!comp_id) return;

            $.ajax({
                url: "{{ url('reimbursements/company-data') }}/" + comp_id,
                type: "GET",
                success: function (response) {
                    var emp_options = '<option value="">{{__("Select Employee")}}</option>';
                    $.each(response.employees, function (key, val) {
                        emp_options += '<option value="' + val.id + '">' + val.first_name + ' ' + val.last_name + '</option>';
                    });
                    $('select[name="employee_id"]').html(emp_options).selectpicker('refresh');

                    var cat_options = '<option value="">{{__("Select Category")}}</option>';
                    $.each(response.categories, function (key, val) {
                        var limitTxt = val.expense_limit ? '(Max: ₹' + val.expense_limit + ')' : '';
                        cat_options += '<option value="' + val.id + '">' + val.name + ' ' + limitTxt + '</option>';
                    });
                    $('select[name="category_id"]').html(cat_options).selectpicker('refresh');
                }
            });
        });

        $('#create_form').on('submit', function (e) {
            e.preventDefault();
            var formData = new FormData(this);
            var submit_btn = $('#btn-submit');
            submit_btn.prop('disabled', true);

            $.ajax({
                url: "{{ route('reimbursements.store') }}",
                type: "POST",
                data: formData,
                contentType: false,
                processData: false,
                success: function (response) {
                    $('#createModal').modal('hide');
                    $('#create_form')[0].reset();
                    submit_btn.prop('disabled', false);
                    location.reload(); // Reload to show the newly added row
                },
                error: function (xhr) {
                    submit_btn.prop('disabled', false);
                    // format errors natively
                    var errorMsg = xhr.responseJSON.message || 'Error occurred';
                    if (xhr.responseJSON.errors) {
                        errorMsg = Object.values(xhr.responseJSON.errors).flat().join('\n');
                    }
                    alert(errorMsg);
                }
            });
        });
    </script>
@endpush