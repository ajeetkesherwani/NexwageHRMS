@extends('layout.main')

@section('content')
    <section>
        <div class="container-fluid">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <h3 class="mb-0">{{ __('Payroll Deduction Calculator') }}</h3>
                <a href="{{ route('payroll.admin.batches.index') }}"
                    class="btn btn-outline-secondary btn-sm">{{ __('Payroll Batches') }}</a>
            </div>

            <p class="text-muted">
                {{ __('Preview gross earning, taxable salary, statutory deductions and net pay for an employee.') }}
            </p>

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
                            <select name="employee_id" id="employee_id" class="form-control selectpicker"
                                data-live-search="true" required>
                                <option value="">{{ __('Select Employee') }}</option>
                                @foreach ($employees as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->staff_id }} — {{ $emp->first_name }}
                                        {{ $emp->last_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label class="text-bold">{{ __('Month') }}</label>
                            <input type="text" name="month_year" id="month_year" class="form-control month_year"
                                placeholder="{{ __('May-2026') }}">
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
                    <div class="col-md-3 col-6 mb-2">
                        <div class="card bg-light h-100">
                            <div class="card-body text-center py-3">
                                <small class="text-muted d-block">{{ __('Gross Earning') }}</small>
                                <h4 id="res_gross_earning" class="mb-0">0</h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-2">
                        <div class="card bg-light h-100">
                            <div class="card-body text-center py-3">
                                <small class="text-muted d-block">{{ __('Taxable Salary') }}</small>
                                <h4 id="res_taxable" class="mb-0">0</h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-2">
                        <div class="card bg-light h-100">
                            <div class="card-body text-center py-3">
                                <small class="text-muted d-block">{{ __('Total Deductions') }}</small>
                                <h4 id="res_deductions" class="text-danger mb-0">0</h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-2">
                        <div class="card border-success h-100">
                            <div class="card-body text-center py-3">
                                <small class="text-muted d-block">{{ __('Net Pay') }}</small>
                                <h4 id="res_net_pay" class="text-success mb-0">0</h4>
                                <small class="text-muted">{{ __('Gross Earning − Deductions') }}</small>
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

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header">{{ __('Gross earning breakdown') }}</div>
                            <div class="card-body table-responsive p-0">
                                <table class="table table-sm mb-0" id="gross_breakdown_table">
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header">{{ __('Taxable salary breakdown') }}</div>
                            <div class="card-body table-responsive p-0">
                                <table class="table table-sm mb-0" id="taxable_breakdown_table">
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">{{ __('Statutory deductions') }}</div>
                            <div class="card-body table-responsive">
                                <table class="table table-sm" id="statutory_table">
                                    <thead>
                                        <tr>
                                            <th>{{ __('Component') }}</th>
                                            <th class="text-right">{{ __('Amount') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">{{ __('Other deductions') }}</div>
                            <div class="card-body table-responsive">
                                <table class="table table-sm" id="other_table">
                                    <thead>
                                        <tr>
                                            <th>{{ __('Component') }}</th>
                                            <th class="text-right">{{ __('Amount') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    </div>
                </div>
                
                <div class="row mt-3" id="pe_tds_container" style="display:none;">
                    <div class="col-md-12">
                        <div class="card border-info">
                            <div class="card-header bg-info text-white">{{ __('Previous Employer TDS Calculation & Proration') }}</div>
                            <div class="card-body table-responsive p-0">
                                <table class="table table-sm table-bordered mb-0" id="pe_tds_table">
                                    <thead>
                                        <tr>
                                            <th>{{ __('Employment Period') }}</th>
                                            <th>{{ __('Overlap with FY') }}</th>
                                            <th>{{ __('Proration Ratio') }}</th>
                                            <th class="text-right">{{ __('Gross (Orig → Prorated)') }}</th>
                                            <th class="text-right">{{ __('TDS (Orig → Prorated)') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-3">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">{{ __('TDS Calculation Step-by-Step Breakdown') }}</div>
                            <div class="card-body">
                                <pre id="tds_breakdown_debug" class="bg-dark text-light p-3 rounded mb-0"
                                    style="max-height: 400px; overflow-y: auto; font-size: 0.85rem;"></pre>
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

        function breakdownRow(label, amount, opts) {
            opts = opts || {};
            var cls = opts.deduct ? 'text-danger' : (opts.total ? 'font-weight-bold' : '');
            var prefix = opts.deduct ? '− ' : '';
            return '<tr class="' + cls + '"><td>' + label + '</td><td class="text-right">' + prefix + fmt(amount) + '</td></tr>';
        }

        $('#calc_form').on('submit', function (e) {
            e.preventDefault();
            $('#calc_alert').empty();
            $.post('{{ route('payroll.admin.calculate_employee') }}', $(this).serialize(), function (res) {
                if (!res.success || !res.data) return;
                var d = res.data;
                var ctx = d.context || {};
                var grossBd = d.gross_earning_breakdown || {};
                var taxBd = d.taxable_salary_breakdown || {};

                $('#calc_results').show();
                $('#res_gross_earning').text(fmt(d.gross_earning));
                $('#res_taxable').text(fmt(d.taxable_salary));
                $('#res_deductions').text(fmt(d.total_deductions));
                $('#res_net_pay').text(fmt(d.net_pay));

                $('#context_box').html(
                    '<div class="col-md-2"><strong>{{ __('Basic') }}</strong><br>₹' + fmt(ctx.basic_salary) + ' (' + (ctx.basic_source || '') + ')</div>' +
                    '<div class="col-md-2"><strong>{{ __('HRA') }}</strong><br>₹' + fmt(ctx.hra_amount) + '</div>' +
                    '<div class="col-md-2"><strong>{{ __('CTC') }}</strong><br>₹' + fmt(ctx.ctc) + '</div>' +
                    '<div class="col-md-2"><strong>{{ __('PT State') }}</strong><br>' + (ctx.professional_tax_state || '—') + '</div>' +
                    '<div class="col-md-2"><strong>{{ __('HRA City') }}</strong><br>' + (ctx.hra_residence_city_type || '—') + '</div>' +
                    '<div class="col-md-2"><strong>{{ __('Tax Regime') }}</strong><br>' + (ctx.tax_regime || 'new') + '</div>'
                );

                $('#gross_breakdown_table tbody').html(
                    breakdownRow('{{ __('Basic Salary') }}', grossBd.basic) +
                    breakdownRow('{{ __('HRA') }}', grossBd.hra) +
                    breakdownRow('{{ __('Non-taxable Allowances') }}', grossBd.non_taxable_allowances) +
                    breakdownRow('{{ __('Non-taxable Perquisites') }}', grossBd.non_taxable_perquisites) +
                    breakdownRow('{{ __('Other Payments') }}', grossBd.other_payments) +
                    breakdownRow('{{ __('LOP') }}', grossBd.lop, { deduct: true }) +
                    breakdownRow('{{ __('Gross Earning') }}', grossBd.total, { total: true })
                );

                $('#taxable_breakdown_table tbody').html(
                    breakdownRow('{{ __('Gross Earning') }}', taxBd.gross_earning) +
                    breakdownRow('{{ __('Taxable Allowances') }}', taxBd.taxable_allowances) +
                    breakdownRow('{{ __('Taxable Perquisites') }}', taxBd.taxable_perquisites) +
                    breakdownRow('{{ __('Taxable Salary') }}', taxBd.total, { total: true })
                );

                var statRows = '';
                var stat = d.statutory_breakdown || {};
                ['PF', 'ESI', 'PT', 'TDS'].forEach(function (key) {
                    if (stat[key] && stat[key].amount !== undefined) {
                        statRows += '<tr><td>' + (stat[key].name || key) + '</td><td class="text-right">' + fmt(stat[key].amount) + '</td></tr>';
                    }
                });
                if (stat.TDS && stat.TDS.monthly_taxable_salary !== undefined) {
                    statRows += '<tr class="text-muted"><td colspan="2"><small>{{ __('TDS on monthly taxable') }}: ₹' + fmt(stat.TDS.monthly_taxable_salary) + ' × {{ __('remaining months') }}</small></td></tr>';
                }
                $('#statutory_table tbody').html(statRows || '<tr><td colspan="2" class="text-muted">{{ __('No statutory rows') }}</td></tr>');

                var otherRows = '';
                var ded = d.deductions_breakdown || {};
                Object.keys(ded).forEach(function (code) {
                    otherRows += '<tr><td>' + (ded[code].name || code) + '</td><td class="text-right">' + fmt(ded[code].amount) + '</td></tr>';
                });
                $('#other_table tbody').html(otherRows || '<tr><td colspan="2" class="text-muted">—</td></tr>');

                // Output TDS Breakdown JSON Debug
                var taxBreakdown = {};
                var deductionResult = d.deduction_result || {};
                if (deductionResult.tax_breakdown_json) {
                    try {
                        taxBreakdown = JSON.parse(deductionResult.tax_breakdown_json);
                    } catch (e) {
                        console.error("Failed to parse tax breakdown json", e);
                    }
                }
                
                if (taxBreakdown && taxBreakdown.breakdown && taxBreakdown.breakdown.previous_employer_proration_details && taxBreakdown.breakdown.previous_employer_proration_details.length > 0) {
                    var peRows = '';
                    taxBreakdown.breakdown.previous_employer_proration_details.forEach(function(pe) {
                        peRows += '<tr>' +
                            '<td>' + pe.start_date + ' <br>to ' + pe.end_date + ' <br><small class="text-muted">(' + pe.total_days + ' days)</small></td>' +
                            '<td>' + pe.overlap_start + ' <br>to ' + pe.overlap_end + ' <br><small class="text-muted">(' + pe.overlap_days + ' days)</small></td>' +
                            '<td class="align-middle"><strong>' + (pe.ratio * 100).toFixed(2) + '%</strong></td>' +
                            '<td class="text-right align-middle"><del class="text-muted">' + fmt(pe.original_gross) + '</del><br><strong class="text-dark">' + fmt(pe.prorated_gross) + '</strong></td>' +
                            '<td class="text-right align-middle"><del class="text-muted">' + fmt(pe.original_tds) + '</del><br><strong class="text-dark">' + fmt(pe.prorated_tds) + '</strong></td>' +
                            '</tr>';
                    });
                    $('#pe_tds_table tbody').html(peRows);
                    $('#pe_tds_container').show();
                } else {
                    $('#pe_tds_container').hide();
                }

                $('#tds_breakdown_debug').text(JSON.stringify(taxBreakdown, null, 4));

            }).fail(function (xhr) {
                var msg = (xhr.responseJSON?.errors || []).join('<br>') || xhr.responseJSON?.message || '{{ __('Calculation failed') }}';
                $('#calc_alert').html('<div class="alert alert-danger">' + msg + '</div>');
            });
        });
    </script>
@endpush