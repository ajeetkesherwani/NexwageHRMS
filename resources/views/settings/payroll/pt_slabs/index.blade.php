@extends('layout.main')

@section('content')
<section class="forms">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4>{{ __('Professional Tax Slabs (State-wise)') }}</h4>
            <a href="{{ route('payroll.admin.batches.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('Payroll Batches') }}</a>
            <a href="{{ route('salary_components.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('Payroll Components') }}</a>
        </div>
        <p class="text-muted">
            {{ __('Configure monthly PT by state and gross salary band. Employee PT state is set on the employee profile.') }}
        </p>

        @include('payroll.admin.partials.company_selector', ['selectorAction' => route('pt-slabs.index')])

        @if (!$companyId)
            <div class="alert alert-warning">{{ __('Select a branch company above to manage PT slabs.') }}</div>
        @else
            @if (!auth()->user()->company_id)
                <div class="alert alert-info py-2">{{ __('Managing PT for:') }}
                    <strong>{{ $companies->firstWhere('id', $companyId)->company_name ?? __('Branch') }}</strong>
                </div>
            @endif
        @endif

        <div class="card mb-4 {{ $companyId ? '' : 'opacity-50' }}">
            <div class="card-header">{{ __('Add slab') }}</div>
            <div class="card-body">
                <form id="pt_slab_form">
                    @csrf
                    @if ($companyId)
                        <input type="hidden" name="company_id" value="{{ $companyId }}">
                    @endif
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label>{{ __('State') }} *</label>
                            <select name="state" class="form-control selectpicker" data-live-search="true" required>
                                <option value="">{{ __('Select') }}</option>
                                @foreach ($indianStates as $stateName)
                                    <option value="{{ $stateName }}">{{ $stateName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>{{ __('Salary from') }} *</label>
                            <input type="number" step="0.01" min="0" name="salary_from" class="form-control" required>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>{{ __('Salary to') }}</label>
                            <input type="number" step="0.01" min="0" name="salary_to" class="form-control" placeholder="{{ __('Blank = no upper limit') }}">
                        </div>
                        <div class="col-md-2 form-group">
                            <label>{{ __('PT amount') }} *</label>
                            <input type="number" step="0.01" min="0" name="tax_amount" class="form-control" required>
                        </div>
                        <div class="col-md-1 form-group d-flex align-items-end">
                            <button type="submit" class="btn btn-primary btn-block" {{ $companyId ? '' : 'disabled' }}>{{ __('Save') }}</button>
                        </div>
                    </div>
                </form>
                <div id="pt_slab_result" class="mt-2"></div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>{{ __('State') }}</th>
                            <th>{{ __('From') }}</th>
                            <th>{{ __('To') }}</th>
                            <th>{{ __('PT') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($slabs as $slab)
                            <tr>
                                <td>{{ $slab->state }}</td>
                                <td>{{ number_format($slab->salary_from, 2) }}</td>
                                <td>{{ $slab->salary_to ? number_format($slab->salary_to, 2) : '—' }}</td>
                                <td>{{ number_format($slab->tax_amount, 2) }}</td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-danger delete-pt-slab" data-id="{{ $slab->id }}">{{ __('Delete') }}</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-muted">
                                    {{ __('No slabs yet. System uses config defaults until you add company slabs.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    $('#pt_slab_form').on('submit', function (e) {
        e.preventDefault();
        @if (!$companyId)
        $('#pt_slab_result').html('<div class="alert alert-warning">{{ __('Select a branch company first.') }}</div>');
        return;
        @endif
        $.post('{{ url('payroll/admin/pt-slabs') }}', $(this).serialize(), function (res) {
            location.reload();
        }).fail(function (xhr) {
            var msg = xhr.responseJSON?.error
                || (xhr.responseJSON?.errors ? xhr.responseJSON.errors.join('<br>') : null)
                || '{{ __('Save failed') }}';
            $('#pt_slab_result').html('<div class="alert alert-danger">' + msg + '</div>');
        });
    });

    $('.delete-pt-slab').on('click', function () {
        if (!confirm('{{ __('Delete this slab?') }}')) return;
        var id = $(this).data('id');
        $.ajax({
            url: '{{ url('payroll/admin/pt-slabs') }}/' + id,
            method: 'DELETE',
            data: { _token: '{{ csrf_token() }}' },
            success: function () { location.reload(); }
        });
    });
</script>
@endpush
