@extends('layout.main')
@section('content')
    <section>
        <div class="container-fluid"><span id="general_result"></span></div>
        <div class="container-fluid mb-3 mt-3">
            @if(auth()->user()->role_users_id == 1)
                <div class="row mb-3">
                    <div class="col-md-4">
                        <form method="GET" action="{{ route('reimbursement_categories.index') }}">
                            <div class="form-group row">
                                <label class="col-sm-4 col-form-label">{{ __('Company') }}</label>
                                <div class="col-sm-8">
                                    <select name="company_id" id="company_id_filter" class="form-control selectpicker"
                                        data-live-search="true" onchange="this.form.submit()">
                                        <option value="">{{ __('All Companies') }}</option>
                                        <!-- @php
                                                                                            $companies = \App\Models\Company::select('id', 'company_name')->get();
                                                                                        @endphp -->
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
            <button type="button" class="btn btn-info" data-toggle="modal" data-target="#createModal"><i
                    class="fa fa-plus"></i> {{__('Add Category')}}</button>
        </div>

        <div class="table-responsive">
            <table id="category-table" class="table">
                <thead>
                    <tr>
                        <th class="not-exported"></th>
                        <th>{{trans('file.Name')}}</th>
                        <th>{{__('Expense Limit')}}</th>
                        <th>{{trans('file.Status')}}</th>
                        <th class="not-exported">{{trans('file.action')}}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($categories as $key => $category)
                        <tr data-id="{{$category->id}}" data-company="{{$category->company_id}}">
                            <td>{{$key}}</td>
                            <td class="category-name">{{$category->name}}</td>
                            <td class="expense-limit">{{$category->expense_limit ?? 'No Limit'}}</td>
                            <td class="status">
                                @if($category->is_active)
                                    <span class="badge badge-success">{{trans('file.Active')}}</span>
                                @else
                                    <span class="badge badge-danger">{{trans('file.Inactive')}}</span>
                                @endif
                                <span class="is-active-val d-none">{{$category->is_active}}</span>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown"
                                        aria-haspopup="true" aria-expanded="false">{{trans('file.action')}}
                                        <span class="caret"></span>
                                        <span class="sr-only">Toggle Dropdown</span>
                                    </button>
                                    <ul class="dropdown-menu edit-options dropdown-menu-right dropdown-default" user="menu">
                                        <li>
                                            <button type="button" data-id="{{$category->id}}" class="edit-btn btn btn-link"><i
                                                    class="dripicons-document-edit"></i> {{trans('file.edit')}}</button>
                                        </li>
                                        <li class="divider"></li>
                                        <li>
                                            <a href="{{route('reimbursement_categories.destroy', $category->id)}}"
                                                class="btn btn-link" onclick="return confirmDelete()"><i
                                                    class="dripicons-trash"></i> {{trans('file.delete')}}</a>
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

    <!-- Create Modal -->
    <div id="createModal" tabindex="-1" role="dialog" aria-labelledby="createModalLabel" aria-hidden="true"
        class="modal fade text-left">
        <div role="document" class="modal-dialog">
            <div class="modal-content">
                <form action="{{route('reimbursement_categories.store')}}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 id="createModalLabel" class="modal-title">{{__('Add Reimbursement Category')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span
                                aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                        @if(auth()->user()->role_users_id == 1)
                            <div class="form-group">
                                <label>{{ __('Company') }} *</label>
                                <select name="company_id" class="form-control selectpicker" data-live-search="true" required>
                                    <option value="">{{ __('Select Company') }}</option>
                                    @foreach($companyData as $company)
                                        <option value="{{ $company->id }}" {{ request('company_id') == $company->id ? 'selected' : '' }}>{{ $company->company_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="form-group">
                            <label>{{trans('file.Name')}} *</label>
                            <input type="text" name="name" required class="form-control">
                        </div>
                        <div class="form-group">
                            <label>{{__('Expense Limit')}}</label>
                            <input type="number" name="expense_limit" step="0.01" class="form-control"
                                placeholder="Leave blank for no limit">
                        </div>
                        <div class="form-group">
                            <label>{{trans('file.Status')}}</label>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" name="is_active" class="custom-control-input" id="is_active_create"
                                    checked>
                                <label class="custom-control-label" for="is_active_create">{{trans('file.Active')}}</label>
                            </div>
                        </div>
                        <input type="submit" value="{{trans('file.submit')}}" class="btn btn-primary">
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true"
        class="modal fade text-left">
        <div role="document" class="modal-dialog">
            <div class="modal-content">
                <form id="edit_form" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 id="editModalLabel" class="modal-title">{{__('Edit Reimbursement Category')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span
                                aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                        @if(auth()->user()->role_users_id == 1)
                            <div class="form-group">
                                <label>{{ __('Company') }} *</label>
                                <select name="company_id" id="edit_company_id" class="form-control selectpicker"
                                    data-live-search="true" required>
                                    <option value="">{{ __('Select Company') }}</option>
                                    @foreach($companyData as $company)
                                        <option value="{{ $company->id }}">{{ $company->company_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="form-group">
                            <label>{{trans('file.Name')}} *</label>
                            <input type="text" name="name" id="edit_name" required class="form-control">
                        </div>
                        <div class="form-group">
                            <label>{{__('Expense Limit')}}</label>
                            <input type="number" name="expense_limit" id="edit_expense_limit" step="0.01"
                                class="form-control" placeholder="Leave blank for no limit">
                        </div>
                        <div class="form-group">
                            <label>{{trans('file.Status')}}</label>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" name="is_active" class="custom-control-input" id="is_active_edit">
                                <label class="custom-control-label" for="is_active_edit">{{trans('file.Active')}}</label>
                            </div>
                        </div>
                        <input type="submit" value="{{trans('file.submit')}}" class="btn btn-primary">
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
        $("ul#Core_hr_menu #reimbursement_categories").addClass("active");

        function confirmDelete() {
            if (confirm("Are you sure want to delete?")) {
                return true;
            }
            return false;
        }

        $(document).ready(function () {
            $('#category-table').DataTable({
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
                        'targets': [0, 4]
                    }
                ],
                'select': { style: 'multi', selector: 'td:first-child' },
                'lengthMenu': [[10, 25, 50, -1], [10, 25, 50, "All"]],
            });
        });

        $('.edit-btn').on('click', function () {
            var id = $(this).data('id');
            var tr = $(this).closest('tr');
            var name = tr.find('.category-name').text();
            var expense_limit = tr.find('.expense-limit').text();
            var is_active = tr.find('.is-active-val').text();
            var company_id = tr.data('company');

            $('#edit_name').val(name);
            if ($('#edit_company_id').length) {
                $('#edit_company_id').val(company_id).selectpicker('refresh');
            }
            if (expense_limit !== 'No Limit') {
                $('#edit_expense_limit').val(expense_limit);
            } else {
                $('#edit_expense_limit').val('');
            }

            if (is_active == '1') {
                $('#is_active_edit').prop('checked', true);
            } else {
                $('#is_active_edit').prop('checked', false);
            }

            $('#edit_form').attr('action', "{{url('reimbursement_categories')}}/" + id);
            $('#editModal').modal('show');
        });
    </script>
@endpush