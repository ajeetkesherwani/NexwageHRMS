@extends('layout.main')

@section('content')
    <section>
        <div class="container-fluid"><span id="general_result"></span></div>

        <div class="container-fluid mb-3">
            @can('store-office_shift_day')
                <a href="{{ route('office_shift_days.create') }}" class="btn btn-success"><i class="fa fa-plus"></i> {{ __('Create Shift Schedule') }}</a>
            @endcan
        </div>

        <div class="table-responsive">
            <table id="shift-days-table" class="table table-bordered">
                <thead>
                <tr>
                    <th>{{ __('Shift Name') }}</th>
                    <th>{{ __('Company') }}</th>
                    <th>{{ __('Day') }}</th>
                    <th>{{ __('In Time') }}</th>
                    <th>{{ __('Out Time') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th class="not-exported">{{ __('Actions') }}</th>
                </tr>
                </thead>
            </table>
        </div>
    </section>

    <div id="shiftDayConfirmModal" class="modal fade" role="dialog">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">{{ trans('file.Confirmation') }}</h2>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <h4 align="center">{{ __('Are you sure you want to delete this shift schedule?') }}</h4>
                </div>
                <div class="modal-footer">
                    <button type="button" name="ok_button" id="shift_day_ok_button" class="btn btn-danger">{{ trans('file.OK') }}</button>
                    <button type="button" class="close btn-default" data-dismiss="modal">{{ trans('file.Cancel') }}</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script type="text/javascript">
    "use strict";

    $(document).ready(function () {
        $('#shift-days-table').DataTable({
            responsive: true,
            fixedHeader: true,
            serverSide: true,
            ajax: {
                url: "{{ route('office_shift_days.index') }}"
            },
            columns: [
                {data: 'shift_name', name: 'shift_name'},
                {data: 'company', name: 'company'},
                {data: 'day_label', name: 'day_of_week'},
                {data: 'in_time', name: 'in_time'},
                {data: 'out_time', name: 'out_time'},
                {data: 'status_badge', name: 'status', orderable: false, searchable: false},
                {data: 'action', name: 'action', orderable: false, searchable: false}
            ],
            order: [],
            language: {
                lengthMenu: '_MENU_ {{ __("records per page") }}',
                info: '{{ trans("file.Showing") }} _START_ - _END_ (_TOTAL_)',
                search: '{{ trans("file.Search") }}',
                paginate: {
                    previous: '{{ trans("file.Previous") }}',
                    next: '{{ trans("file.Next") }}'
                }
            },
            dom: '<"row"lfB>rtip',
            buttons: [
                {
                    extend: 'pdf',
                    text: '<i title="export to pdf" class="fa fa-file-pdf-o"></i>',
                    exportOptions: {
                        columns: ':visible:Not(.not-exported)',
                        rows: ':visible'
                    }
                },
                {
                    extend: 'csv',
                    text: '<i title="export to csv" class="fa fa-file-text-o"></i>',
                    exportOptions: {
                        columns: ':visible:Not(.not-exported)',
                        rows: ':visible'
                    }
                },
                {
                    extend: 'print',
                    text: '<i title="print" class="fa fa-print"></i>',
                    exportOptions: {
                        columns: ':visible:Not(.not-exported)',
                        rows: ':visible'
                    }
                }
            ]
        });
    });

    var shiftScheduleId = null;

    $(document).on('click', '.delete-schedule', function () {
        shiftScheduleId = $(this).data('id');
        $('#shiftDayConfirmModal').modal('show');
    });

    $('#shift_day_ok_button').on('click', function () {
        $.ajax({
            url: "{{ url('office_shift_days') }}/" + shiftScheduleId + "/delete",
            beforeSend: function () {
                $('#shift_day_ok_button').text('{{ trans('file.Deleting...') }}');
            },
            success: function (data) {
                var html = '';

                if (data.success) {
                    html = '<div class="alert alert-success">' + data.success + '</div>';
                }

                if (data.error) {
                    html = '<div class="alert alert-danger">' + data.error + '</div>';
                }

                $('#general_result').html(html).slideDown(300).delay(5000).slideUp(300);
                $('#shiftDayConfirmModal').modal('hide');
                $('#shift_day_ok_button').text('{{ trans('file.OK') }}');
                $('#shift-days-table').DataTable().ajax.reload();
            }
        });
    });
</script>
@endpush
