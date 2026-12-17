@extends('layout.main')
@section('content')
<section>
    <div class="container-fluid mb-3">
        <a href="{{ route('financial-years.create') }}" class="btn btn-info"><i class="fa fa-plus"></i> {{ __('Add Financial Year') }}</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="table-responsive">
        <table id="financial-year-table" class="table">
            <thead>
                <tr>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Branch') }}</th>
                    <th>{{ __('Start Date') }}</th>
                    <th>{{ __('End Date') }}</th>
                    <th>{{ __('Current') }}</th>
                    <th class="not-exported">{{ trans('file.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($financialYears as $fy)
                <tr>
                    <td>{{ $fy->name }}</td>
                    <td>{{ $fy->company->company_name ?? '-' }}</td>
                    <td>{{ $fy->start_date ? $fy->start_date->format('d-m-Y') : '' }}</td>
                    <td>{{ $fy->end_date ? $fy->end_date->format('d-m-Y') : '' }}</td>
                    <td>
                        @if($fy->is_current)
                            <span class="badge badge-success">{{ __('Yes') }}</span>
                        @else
                            <span class="badge badge-secondary">{{ __('No') }}</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('financial-years.edit', $fy->id) }}" class="btn btn-sm btn-primary">{{ trans('file.Edit') }}</a>
                        <form action="{{ route('financial-years.destroy', $fy->id) }}" method="POST" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('{{ __('Are you sure?') }}')">{{ trans('file.delete') }}</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection

@push('scripts')
<script type="text/javascript">
    (function($) {
        "use strict";
        $('#financial-year-table').DataTable({
            responsive: true,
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
            columnDefs: [
                {
                    orderable: false,
                    targets: [4]
                }
            ],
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
                },
                {
                    extend: 'colvis',
                    text: '<i title="column visibility" class="fa fa-eye"></i>',
                    columns: ':gt(0)'
                }
            ]
        });
    })(jQuery);
</script>
@endpush
