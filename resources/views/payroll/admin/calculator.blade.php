@extends('layout.main')

@section('content')
<section>
    <div class="container-fluid">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h3 class="mb-0">{{ __('Payroll Deduction Calculator') }}</h3>
            <a href="{{ route('payroll.admin.batches.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('Payroll Batches') }}</a>
        </div>

        <p class="text-muted">{{ __('Enter employee ID — basic, state, metro/non-metro and all deductions are loaded automatically from the employee profile.') }}</p>

        @include('payroll.admin.partials.company_selector', ['selectorAction' => route('payroll.admin.calculator')])

        @if (!auth()->user()->company_id && empty($companyId))
            <div class="alert alert-warning">{{ __('Select a branch company to list employees.') }}</div>
        @endif

        <div class="card mb-3">
            <div class="card-body">
                <form id="calc_form" class="row align-items-end">
                    @csrf
                    @if (!empty($companyId))
                        <input type="hidden" name="company_id" value="{{ $companyId }}">
                    @endif
                    <div class="col-md-4 form-group">
                        <label class="text-bold">{{ __('Employee') }} *</label>
                        <select name="employee_id" id="employee_id" class="form-control selectpicker" data-live-search="true" required>
                            <option value="">{{ __('Select Employee') }}</option>
                            @foreach ($employees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->staff_id }} — {{ $emp->first_name }} {{ $emp->last_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="text-bold">{{ __('Month') }}</label>
                        <input type="text" name="month_year" id="month_year" class="form-control month_year" placeholder="{{ __('May-2026') }}">
                    </div>
                    <div class="col-md-2 form-group">
                        <button type="submit" class="btn btn-primary btn-block">{{ __('Calculate') }}</button>
                    </div>
                </form>
            </div>
        </div>

        <div id="calc_alert"></div>
        <div id="calc_results" style="display:none;">
            <div class="row mb-3">
                <div class="col-md-3">
                    <div class="card bg-light">
                        <div class="card-body text-center">
                            <small class="text-muted">{{ __('Gross Earnings') }}</small>
                            <h4 id="res_gross">0</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-light">
                        <div class="card-body text-center">
                            <small class="text-muted">{{ __('Total Deductions') }}</small>
                            <h4 id="res_deductions" class="text-danger">0</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-light">
                        <div class="card-body text-center">
                            <small class="text-muted">{{ __('Net Pay') }}</small>
                            <h4 id="res_net" class="text-success">0</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-light">
                        <div class="card-body text-center">
                            <small class="text-muted">{{ __('Basic (resolved)') }}</small>
                            <h4 id="res_basic">0</h4>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">{{ __('Employee context (auto from profile)') }}</div>
                <div class="card-body">
                    <div class="row" id="context_box"></div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">{{ __('Statutory deductions') }}</div>
                        <div class="card-body table-responsive">
                            <table class="table table-sm" id="statutory_table">
                                <thead><tr><th>{{ __('Component') }}</th><th class="text-right">{{ __('Amount') }}</th></tr></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">{{ __('Other deductions & earnings') }}</div>
                        <div class="card-body table-responsive">
                            <table class="table table-sm" id="other_table">
                                <thead><tr><th>{{ __('Component') }}</th><th class="text-right">{{ __('Amount') }}</th></tr></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    function fmt(n) {
        return parseFloat(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    $('#calc_form').on('submit', function (e) {
        e.preventDefault();
        $('#calc_alert').empty();
        $.post('{{ route('payroll.admin.calculate_employee') }}', $(this).serialize(), function (res) {
            if (!res.success || !res.data) return;
            var d = res.data;
            var ctx = d.context || {};

            $('#calc_results').show();
            $('#res_gross').text(fmt(d.gross_earnings));
            $('#res_deductions').text(fmt(d.total_deductions));
            $('#res_net').text(fmt(d.net_salary));
            $('#res_basic').text(fmt(d.basic_salary));

            $('#context_box').html(
                '<div class="col-md-2"><strong>{{ __('Basic') }}</strong><br>₹' + fmt(ctx.basic_salary) + ' (' + (ctx.basic_source || '') + ')</div>' +
                '<div class="col-md-2"><strong>{{ __('HRA') }}</strong><br>₹' + fmt(ctx.hra_amount) + '</div>' +
                '<div class="col-md-2"><strong>{{ __('CTC') }}</strong><br>₹' + fmt(ctx.ctc) + '</div>' +
                '<div class="col-md-2"><strong>{{ __('PT State') }}</strong><br>' + (ctx.professional_tax_state || '—') + '</div>' +
                '<div class="col-md-2"><strong>{{ __('HRA City') }}</strong><br>' + (ctx.hra_residence_city_type || '—') + '</div>' +
                '<div class="col-md-2"><strong>{{ __('PF') }}</strong><br>' + (ctx.pf_enabled ? '{{ __('On') }}' : '{{ __('Off') }}') + '</div>'
            );

            var statRows = '';
            var stat = d.statutory_breakdown || {};
            ['PF', 'ESI', 'PT', 'TDS'].forEach(function (key) {
                if (stat[key] && stat[key].amount !== undefined) {
                    statRows += '<tr><td>' + (stat[key].name || key) + '</td><td class="text-right">' + fmt(stat[key].amount) + '</td></tr>';
                }
            });
            $('#statutory_table tbody').html(statRows || '<tr><td colspan="2" class="text-muted">{{ __('No statutory rows') }}</td></tr>');

            var otherRows = '';
            var ded = d.deductions_breakdown || {};
            Object.keys(ded).forEach(function (code) {
                otherRows += '<tr><td>' + (ded[code].name || code) + '</td><td class="text-right">' + fmt(ded[code].amount) + '</td></tr>';
            });
            var earn = d.earnings || {};
            Object.keys(earn).forEach(function (code) {
                var row = earn[code];
                otherRows += '<tr><td>' + (row.name || code) + ' ({{ __('Earning') }})</td><td class="text-right">' + fmt(row.calculated_amount) + '</td></tr>';
            });
            $('#other_table tbody').html(otherRows || '<tr><td colspan="2" class="text-muted">—</td></tr>');

        }).fail(function (xhr) {
            var msg = (xhr.responseJSON?.errors || []).join('<br>') || xhr.responseJSON?.message || '{{ __('Calculation failed') }}';
            $('#calc_alert').html('<div class="alert alert-danger">' + msg + '</div>');
        });
    });
</script>
@endpush
