@extends('layout.main')
@section('content')

<section>
    <div class="container-fluid">

        <div class="card">
            <div class="card-body">
                <div class="card-title text-center">
                    <h3>{{ __('Overtime Requests') }}</h3>
                </div>

                {{-- Filters --}}
                <form id="overtime_filter_form" class="form-horizontal mb-3">
                    @csrf
                    <div class="row justify-content-center">
                        <div class="col-md-3 mb-2">
                            <label>{{ __('Employee') }}</label>
                            <select id="filter_employee" name="employee_id" class="form-control selectpicker" data-live-search="true" title="{{ __('All Employees') }}">
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label>{{ __('Status') }}</label>
                            <select id="filter_status" name="status" class="form-control selectpicker" title="{{ __('All Status') }}">
                                <option value="pending">{{ __('Pending') }}</option>
                                <option value="approved">{{ __('Approved') }}</option>
                                <option value="rejected">{{ __('Rejected') }}</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end mb-2">
                            <button type="button" id="filter_btn" class="btn btn-primary w-100">
                                <i class="fa fa-search"></i> {{ __('Filter') }}
                            </button>
                        </div>
                    </div>
                </form>

                {{-- Bulk Actions --}}
                @can('approve-overtime')
                <div class="mb-3">
                    <button id="bulk_approve_btn" class="btn btn-success btn-sm">
                        <i class="fa fa-check"></i> {{ __('Bulk Approve Selected') }}
                    </button>
                </div>
                @endcan
            </div>
        </div>

        <div class="table-responsive">
            <table id="overtime-table" class="table table-hover">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="select_all"></th>
                        <th>{{ __('Employee') }}</th>
                        <th>{{ __('Attendance Date') }}</th>
                        <th>{{ __('Clock In') }}</th>
                        <th>{{ __('Clock Out') }}</th>
                        <th>{{ __('Overtime Hours') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Approved By') }}</th>
                        <th>{{ __('Action') }}</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</section>

@endsection

@push('scripts')
<script>
(function ($) {
    "use strict";

    $(document).ready(function () {

        let table;

        function buildTable(employee_id = '', status = '') {
            if (table) table.destroy();

            table = $('#overtime-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route("overtime.index") }}',
                    data: { employee_id, status }
                },
                columns: [
                    { data: null, orderable: false, searchable: false,
                      render: function (data) { return '<input type="checkbox" class="row-check" value="' + data.id + '">'; } },
                    { data: 'employee_name', name: 'employee_name' },
                    { data: 'attendance_date', name: 'attendance_date' },
                    { data: 'clock_in', name: 'clock_in', orderable: false, searchable: false },
                    { data: 'clock_out', name: 'clock_out', orderable: false, searchable: false },
                    { data: 'hours', name: 'hours' },
                    { data: 'status_badge', name: 'status', orderable: false },
                    { data: 'approver', name: 'approver', defaultContent: '---' },
                    { data: 'action', name: 'action', orderable: false },
                ],
                order: [[2, 'desc']],
                responsive: true,
                language: {
                    search: '{{ __("Search") }}',
                    lengthMenu: '_MENU_ {{ __("records per page") }}',
                    info: '{{ trans("file.Showing") }} _START_ - _END_ (_TOTAL_)',
                    paginate: {
                        previous: '{{ trans("file.Previous") }}',
                        next: '{{ trans("file.Next") }}'
                    }
                },
                dom: '<"row"lfB>rtip',
                buttons: [
                    { extend: 'pdf',  text: '<i class="fa fa-file-pdf-o"></i>', exportOptions: { columns: ':visible:not(.not-export)' } },
                    { extend: 'csv',  text: '<i class="fa fa-file-text-o"></i>', exportOptions: { columns: ':visible:not(.not-export)' } },
                    { extend: 'print',text: '<i class="fa fa-print"></i>', exportOptions: { columns: ':visible:not(.not-export)' } },
                    { extend: 'colvis', text: '<i class="fa fa-eye"></i>', columns: ':gt(0)' },
                ],
            });
        }

        buildTable();

        $('#filter_btn').on('click', function () {
            const emp    = $('#filter_employee').val() || '';
            const status = $('#filter_status').val() || '';
            buildTable(emp, status);
        });

        // Select all
        $('#overtime-table').on('change', '#select_all', function () {
            $('.row-check').prop('checked', $(this).is(':checked'));
        });

        // Approve single
        $('#overtime-table').on('click', '.approve-btn', function () {
            const id = $(this).data('id');
            $.ajax({
                url: '/timesheet/overtime-requests/' + id + '/approve',
                method: 'POST',
                data: { _token: '{{ csrf_token() }}' },
                success: function (res) {
                    toastr.success(res.success);
                    table.ajax.reload();
                },
                error: function (xhr) { toastr.error(xhr.responseJSON?.error || 'Error'); }
            });
        });

        // Reject single
        $('#overtime-table').on('click', '.reject-btn', function () {
            const id = $(this).data('id');
            $.ajax({
                url: '/timesheet/overtime-requests/' + id + '/reject',
                method: 'POST',
                data: { _token: '{{ csrf_token() }}' },
                success: function (res) {
                    toastr.success(res.success);
                    table.ajax.reload();
                },
                error: function (xhr) { toastr.error(xhr.responseJSON?.error || 'Error'); }
            });
        });

        // Bulk approve
        $('#bulk_approve_btn').on('click', function () {
            const ids = $('.row-check:checked').map(function () { return $(this).val(); }).get();
            if (!ids.length) { toastr.warning('Select at least one record.'); return; }

            $.ajax({
                url: '{{ route("overtime.bulk-approve") }}',
                method: 'POST',
                data: { _token: '{{ csrf_token() }}', ids },
                success: function (res) {
                    toastr.success(res.success);
                    table.ajax.reload();
                },
                error: function (xhr) { toastr.error(xhr.responseJSON?.error || 'Error'); }
            });
        });
    });
})(jQuery);
</script>
@endpush
