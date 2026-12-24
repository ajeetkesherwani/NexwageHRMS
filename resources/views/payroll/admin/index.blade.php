@extends('layout.main')

@section('content')
<section>
    <div class="container-fluid">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h3 class="mb-0">{{ __('Payroll Batches') }}</h3>
            <div>
                <a href="{{ route('payroll.admin.calculator') }}" class="btn btn-info btn-sm">{{ __('Deduction Calculator') }}</a>
                <a href="{{ route('pt-slabs.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('PT Slabs') }}</a>
                <a href="{{ route('salary_components.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('Payroll Settings') }}</a>
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#createBatchModal" @if(!auth()->user()->company_id && empty($companyId)) disabled @endif>{{ __('New Batch') }}</button>
            </div>
        </div>

        <p class="text-muted">{{ __('Process monthly payroll with PF, ESI, PT, TDS, loan and other deductions per employee.') }}</p>

        @include('payroll.admin.partials.company_selector', ['selectorAction' => route('payroll.admin.batches.index')])

        @if (!auth()->user()->company_id && empty($companyId))
            <div class="alert alert-warning">{{ __('Select a branch company to manage payroll batches.') }}</div>
        @endif

        <div id="batch_alert"></div>

        <div class="card">
            <div class="card-body table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>{{ __('Month') }}</th>
                            <th>{{ __('Processing Date') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Net Payable') }}</th>
                            <th class="text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($batches as $batch)
                            <tr>
                                <td>{{ $batch->month_year }}</td>
                                <td>{{ $batch->processing_date }}</td>
                                <td><span class="badge badge-secondary">{{ $batch->status }}</span></td>
                                <td>{{ number_format((float) ($batch->net_payable ?? 0), 2) }}</td>
                                <td class="text-right">
                                    @if (in_array($batch->status, ['draft', 'completed']))
                                        <button type="button" class="btn btn-sm btn-success process-batch" data-id="{{ $batch->id }}">{{ __('Process') }}</button>
                                    @endif
                                    <button type="button" class="btn btn-sm btn-warning regenerate-batch" data-id="{{ $batch->id }}">{{ __('Regenerate') }}</button>
                                    <button type="button" class="btn btn-sm btn-danger delete-batch" data-id="{{ $batch->id }}">{{ __('Delete') }}</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-muted text-center">{{ __('No payroll batches yet. Create one to start.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="createBatchModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="create_batch_form">
                @csrf
                @if (!empty($companyId))
                    <input type="hidden" name="company_id" value="{{ $companyId }}">
                @endif
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Create Payroll Batch') }}</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>{{ __('Financial Year') }}</label>
                        <select name="financial_year_id" class="form-control">
                            <option value="">{{ __('Auto-detect from Month') }}</option>
                            @foreach (($financialYears ?? []) as $fy)
                                <option value="{{ $fy->id }}" @if($fy->is_current) selected @endif>
                                    {{ $fy->name ?? ($fy->start_date->format('Y') . '-' . $fy->end_date->format('Y')) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>{{ __('Month') }} *</label>
                        <input type="text" name="month_year" class="form-control month_year" required placeholder="{{ __('e.g. May-2026') }}">
                    </div>
                    <div class="form-group">
                        <label>{{ __('Processing Date') }} *</label>
                        <input type="date" name="processing_date" class="form-control" required value="{{ date('Y-m-d') }}">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">{{ __('Create') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $('.month_year').datepicker({
        format: '{{ env("Date_Format_JS", "M-yyyy") }}',
        minViewMode: 1,
        autoclose: true,
        todayHighlight: true
    });

    $('#create_batch_form').on('submit', function (e) {
        e.preventDefault();
        $.post('{{ route('payroll.admin.batches.store') }}', $(this).serialize(), function () {
            location.reload();
        }).fail(function (xhr) {
            var msg = xhr.responseJSON?.error || (xhr.responseJSON?.errors || []).join('<br>') || '{{ __('Failed') }}';
            $('#batch_alert').html('<div class="alert alert-danger">' + msg + '</div>');
        });
    });

    $('.process-batch').on('click', function () {
        if (!confirm('{{ __('Process payroll for all active employees in this batch?') }}')) return;
        var id = $(this).data('id');
        $.post('{{ url('payroll/admin/batches') }}/' + id + '/process', { _token: '{{ csrf_token() }}' }, function (res) {
            $('#batch_alert').html('<div class="alert alert-success">' + (res.success || '{{ __('Started') }}') + '</div>');
            setTimeout(function () { location.reload(); }, 2000);
        }).fail(function (xhr) {
            $('#batch_alert').html('<div class="alert alert-danger">' + (xhr.responseJSON?.error || '{{ __('Failed') }}') + '</div>');
        });
    });

    $('.regenerate-batch').on('click', function () {
        if (!confirm('{{ __('Regenerate payslips for this batch? Existing batch items will be recalculated.') }}')) return;
        var id = $(this).data('id');
        $.post('{{ url('payroll/admin/batches') }}/' + id + '/regenerate', { _token: '{{ csrf_token() }}' }, function (res) {
            $('#batch_alert').html('<div class="alert alert-success">' + (res.success || '{{ __('Regenerating') }}') + '</div>');
            setTimeout(function () { location.reload(); }, 2000);
        }).fail(function (xhr) {
            $('#batch_alert').html('<div class="alert alert-danger">' + (xhr.responseJSON?.error || '{{ __('Failed') }}') + '</div>');
        });
    });

    $('.delete-batch').on('click', function () {
        if (!confirm('{{ __('Delete this payroll batch and all its generated payslips?') }}')) return;
        var id = $(this).data('id');
        $.ajax({
            url: '{{ url('payroll/admin/batches') }}/' + id,
            type: 'DELETE',
            data: { _token: '{{ csrf_token() }}' },
            success: function (res) {
                $('#batch_alert').html('<div class="alert alert-success">' + (res.success || '{{ __('Deleted') }}') + '</div>');
                setTimeout(function () { location.reload(); }, 1000);
            },
            error: function (xhr) {
                $('#batch_alert').html('<div class="alert alert-danger">' + (xhr.responseJSON?.error || '{{ __('Failed') }}') + '</div>');
            }
        });
    });
</script>
@endpush
