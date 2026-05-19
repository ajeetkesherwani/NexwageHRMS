<section id="employee-payroll-setup-root">
    <div class="alert alert-info py-2">
        <strong>{{ __('Company') }}:</strong> <span id="ps_company">—</span> &nbsp;|&nbsp;
        <strong>{{ __('Employee branch') }}:</strong> <span id="ps_branch">—</span> &nbsp;|&nbsp;
        <strong>{{ __('Designation') }}:</strong> <span id="ps_designation">—</span>
        <br>
        <span id="ps_hra_context" class="d-block mt-1 small"></span>
        <small>{{ __('Allowances & perquisites load from company masters. Assigned amount must be > 0 and cannot exceed branch max. HRA suggestion uses 40% of monthly basic (non-metro) or 50% (metro), capped by branch max — same rule as common HRA exemption bands.') }}</small>
    </div>

    <div class="row mb-3">
        <div class="col-md-4">
            <label>{{ __('Salary structure') }}</label>
            <select id="ps_structure_id" class="form-control">
                <option value="">{{ __('None') }}</option>
            </select>
        </div>
        <div class="col-md-4">
            <label>{{ __('Effective from') }} *</label>
            <input type="date" id="ps_effective_from" class="form-control" value="{{ date('Y-m-d') }}" required>
        </div>
        <div class="col-md-4 d-flex align-items-end">
            <button type="button" id="ps_reload" class="btn btn-outline-primary btn-sm">{{ __('Reload from branch masters') }}</button>
        </div>
    </div>

    <ul class="nav nav-tabs mb-2" role="tablist">
        <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#ps_gross">{{ __('Gross earnings') }}</a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#ps_allowances">{{ __('Allowances') }}</a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#ps_perquisites">{{ __('Perquisites') }}</a></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="ps_gross">
            <div class="card border-light">
                <div class="card-body">
                    <h5 class="card-title">{{ __('Gross earnings & CTC') }}</h5>
                    <p class="card-text text-muted mb-2">
                        {{ __('This area will hold your full gross / CTC structure (basic + fixed earnings + employer contributions) once you define templates. For onboarding today: capture statutory fields on the employee profile, set monthly basic under “Basic salary”, then map allowances and perquisites in the next tabs.') }}
                    </p>
                    <ul class="small text-muted mb-0">
                        <li>{{ __('Basic salary: use the “Basic salary” sub-tab (month-year rows sync to employee basic for payroll).') }}</li>
                        <li>{{ __('HRA: driven by Metro / Non-metro on the employee form (40% vs 50% of basic as a suggestion).') }}</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="tab-pane fade" id="ps_allowances">
            <div class="table-responsive">
                <table class="table table-sm table-bordered" id="ps_allowance_table">
                    <thead class="thead-light">
                        <tr>
                            <th width="40"><input type="checkbox" id="ps_all_allowances" title="{{ __('Assign') }}"></th>
                            <th>{{ __('Component') }}</th>
                            <th>{{ __('Frequency') }}</th>
                            <th>{{ __('Basis') }}</th>
                            <th>{{ __('Branch max') }}</th>
                            <th>{{ __('HRA / suggestion') }}</th>
                            <th style="min-width:160px">{{ __('Assigned amount') }}</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
        <div class="tab-pane fade" id="ps_perquisites">
            <div class="table-responsive">
                <table class="table table-sm table-bordered" id="ps_perquisite_table">
                    <thead class="thead-light">
                        <tr>
                            <th width="40"><input type="checkbox" id="ps_all_perquisites"></th>
                            <th>{{ __('Perquisite') }}</th>
                            <th>{{ __('Category') }}</th>
                            <th>{{ __('Frequency') }}</th>
                            <th>{{ __('Basis') }}</th>
                            <th>{{ __('Branch max') }}</th>
                            <th style="min-width:160px">{{ __('Assigned amount') }}</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @can('modify-details-employee')
    <button type="button" id="ps_save" class="btn btn-success mt-3">{{ __('Save payroll mapping') }}</button>
    @endcan
    <span id="ps_result" class="d-block mt-2"></span>
</section>

<script>
window.initEmployeePayrollSetup = function() {

(function($){
    var msgRequired = @json(__('Enter amount greater than 0 for checked rows.'));
    var msgMax = @json(__('Cannot exceed branch max of ₹:max'));
    var msgEffective = @json(__('Effective from date is required.'));
    var msgFixErrors = @json(__('Please fix highlighted amounts before saving.'));

    function escHtml(s) {
        return $('<div>').text(s == null ? '' : s).html();
    }

    function ensureFieldError($input) {
        var $wrap = $input.closest('td');
        var $err = $wrap.find('.ps-field-error');
        if (!$err.length) {
            $err = $('<small class="text-danger ps-field-error d-block"></small>');
            $wrap.append($err);
        }
        return $err;
    }

    function validateAmountInput($input, requireValue) {
        var max = parseFloat($input.attr('data-max'));
        var name = $input.attr('data-name') || '';
        var raw = $.trim($input.val());
        var val = raw === '' ? NaN : parseFloat(raw);
        var $err = ensureFieldError($input);
        var $row = $input.closest('tr');
        var checked = $row.find('input[type=checkbox]').first().is(':checked');

        if (!checked) {
            $input.removeClass('is-invalid');
            $err.text('');
            return true;
        }

        if (requireValue || raw !== '') {
            if (isNaN(val) || val <= 0) {
                $input.addClass('is-invalid');
                $err.text(msgRequired);
                return false;
            }
            if (!isNaN(max) && val > max) {
                $input.addClass('is-invalid');
                $err.text(msgMax.replace(':max', max.toFixed(2)) + (name ? ' (' + name + ')' : ''));
                return false;
            }
        }

        $input.removeClass('is-invalid');
        $err.text('');
        return true;
    }

    function validateAll(requireChecked) {
        var ok = true;
        if (!$('#ps_effective_from').val()) {
            ok = false;
            $('#ps_result').html('<div class="alert alert-danger">' + msgEffective + '</div>');
        }
        $('.ps-allow-amt, .ps-perq-amt').each(function () {
            if (!validateAmountInput($(this), requireChecked)) {
                ok = false;
            }
        });
        if (!ok && requireChecked) {
            var existing = $('#ps_result .alert-danger').length;
            if (!existing) {
                $('#ps_result').html('<div class="alert alert-danger">' + msgFixErrors + '</div>');
            }
        }
        return ok;
    }

    function bindAmountValidation() {
        $(document).off('input.psValidate blur.psValidate change.psValidate', '.ps-allow-amt, .ps-perq-amt');
        $(document).on('input.psValidate blur.psValidate', '.ps-allow-amt, .ps-perq-amt', function () {
            validateAmountInput($(this), false);
        });
        $(document).off('change.psCheck', '.ps-allow-check, .ps-perq-check');
        $(document).on('change.psCheck', '.ps-allow-check, .ps-perq-check', function () {
            var $row = $(this).closest('tr');
            validateAmountInput($row.find('.ps-allow-amt, .ps-perq-amt').first(), false);
        });
    }

    function amountCellHtml(row, idx, cssClass) {
        var max = parseFloat(row.branch_max);
        var amt = row.amount != null ? parseFloat(row.amount) : max;
        if (isNaN(amt)) amt = '';
        if (!isNaN(max) && !isNaN(amt) && amt > max) amt = max;

        return '<td>' +
            '<input type="number" step="0.01" min="0" max="' + max + '" ' +
            'class="form-control form-control-sm ' + cssClass + '" data-idx="' + idx + '" ' +
            'data-max="' + max + '" data-name="' + escHtml(row.name) + '" ' +
            'value="' + (amt !== '' ? amt : '') + '" title="{{ __('Max') }}: ' + row.branch_max_formatted + '">' +
            '</td>';
    }

    function hraHintCell(row) {
        if (row.hra_hint) {
            return '<td class="small text-muted">' + escHtml(row.hra_hint) + '</td>';
        }
        return '<td class="small text-muted">—</td>';
    }

    function loadSetup() {
        $('#ps_result').empty();
        $.get("{{ route('employee.payroll_setup.load', $employee) }}", function(r) {
            $('#ps_company').text(r.employee.company || '—');
            $('#ps_branch').text(r.employee.branch || '—');
            $('#ps_designation').text(r.employee.designation || '—');

            var cityLabel = (r.employee.hra_residence_city_type === 'metro')
                ? @json(__('Metro city (50% of basic for HRA suggestion)'))
                : @json(__('Non-metro city (40% of basic for HRA suggestion)'));
            var basicLine = parseFloat(r.employee.basic_salary_for_hra) > 0
                ? (@json(__('Monthly basic for HRA')) + ': ' + (r.employee.basic_salary_for_hra_formatted || ''))
                : @json(__('Monthly basic not set — add basic salary first.'));
            $('#ps_hra_context').text(cityLabel + ' · ' + basicLine);

            var structOpts = '<option value="">{{ __("None") }}</option>';
            r.structures.forEach(function(s) {
                structOpts += '<option value="'+s.id+'"'+(r.current_structure_id==s.id?' selected':'')+'>'+escHtml(s.name)+'</option>';
            });
            $('#ps_structure_id').html(structOpts);

            var aBody = $('#ps_allowance_table tbody').empty();
            if (!r.allowances.length) {
                aBody.append('<tr><td colspan="7" class="text-muted text-center">{{ __("No allowance masters for this branch. Add them in Allowance Master.") }}</td></tr>');
            }
            r.allowances.forEach(function(row, i) {
                var checked = row.is_assigned || row.amount > 0 ? 'checked' : '';
                aBody.append('<tr>'+
                    '<td><input type="checkbox" class="ps-allow-check" data-idx="'+i+'" '+checked+'></td>'+
                    '<td><strong>'+escHtml(row.name)+'</strong><br><small class="text-muted">'+escHtml(row.code)+'</small></td>'+
                    '<td>'+escHtml(row.payment_frequency)+'</td>'+
                    '<td>'+escHtml(row.unit_label)+'</td>'+
                    '<td class="text-nowrap"><strong>'+escHtml(row.branch_max_formatted)+'</strong></td>'+
                    hraHintCell(row) +
                    amountCellHtml(row, i, 'ps-allow-amt') +
                    '<input type="hidden" class="ps-allow-id" data-idx="'+i+'" value="'+row.salary_component_id+'">'+
                '</tr>');
            });

            var pBody = $('#ps_perquisite_table tbody').empty();
            if (!r.perquisites.length) {
                pBody.append('<tr><td colspan="7" class="text-muted text-center">{{ __("No perquisite masters for this branch.") }}</td></tr>');
            }
            r.perquisites.forEach(function(row, i) {
                var checked = row.is_assigned || row.amount > 0 ? 'checked' : '';
                pBody.append('<tr>'+
                    '<td><input type="checkbox" class="ps-perq-check" data-idx="'+i+'" '+checked+'></td>'+
                    '<td><strong>'+escHtml(row.name)+'</strong><br><small class="text-muted">'+escHtml(row.code)+'</small></td>'+
                    '<td>'+escHtml(row.category)+'</td>'+
                    '<td>'+escHtml(row.payment_frequency)+'</td>'+
                    '<td>'+escHtml(row.unit_label)+'</td>'+
                    '<td class="text-nowrap"><strong>'+escHtml(row.branch_max_formatted)+'</strong></td>'+
                    amountCellHtml(row, i, 'ps-perq-amt') +
                    '<input type="hidden" class="ps-perq-id" data-idx="'+i+'" value="'+row.perquisite_definition_id+'">'+
                '</tr>');
            });

            bindAmountValidation();
        }).fail(function() {
            $('#ps_result').html('<div class="alert alert-danger">{{ __("Could not load payroll setup.") }}</div>');
        });
    }

    $('#ps_reload').off('click.pspayroll').on('click.pspayroll', loadSetup);

    $('#ps_all_allowances').off('change.pspayroll').on('change.pspayroll', function(){ $('.ps-allow-check').prop('checked', this.checked).trigger('change'); });
    $('#ps_all_perquisites').off('change.pspayroll').on('change.pspayroll', function(){ $('.ps-perq-check').prop('checked', this.checked).trigger('change'); });

    $('#ps_save').off('click.pspayroll').on('click.pspayroll', function(){
        $('#ps_result').empty();
        if (!validateAll(true)) {
            return;
        }

        var allowances = [], perquisites = [];
        $('.ps-allow-check').each(function(){
            var idx = $(this).data('idx');
            var $amt = $('.ps-allow-amt[data-idx="'+idx+'"]');
            allowances.push({
                salary_component_id: $('.ps-allow-id[data-idx="'+idx+'"]').val(),
                amount: $amt.val(),
                enabled: $(this).is(':checked') ? 1 : 0
            });
        });
        $('.ps-perq-check').each(function(){
            var idx = $(this).data('idx');
            var $amt = $('.ps-perq-amt[data-idx="'+idx+'"]');
            perquisites.push({
                perquisite_definition_id: $('.ps-perq-id[data-idx="'+idx+'"]').val(),
                amount: $amt.val(),
                enabled: $(this).is(':checked') ? 1 : 0
            });
        });

        var $btn = $(this).prop('disabled', true);
        $.post("{{ route('employee.payroll_setup.store', $employee) }}", {
            _token: '{{ csrf_token() }}',
            salary_structure_id: $('#ps_structure_id').val(),
            effective_from: $('#ps_effective_from').val(),
            allowances: allowances,
            perquisites: perquisites
        }).done(function(r){
            if (r.errors && r.errors.length) {
                $('#ps_result').html('<div class="alert alert-danger"><ul class="mb-0"><li>'+r.errors.join('</li><li>')+'</li></ul></div>');
            }
            if (r.success) {
                $('#ps_result').html('<div class="alert alert-success">'+r.success+'</div>');
                loadSetup();
            }
        }).fail(function(xhr) {
            var msg = '{{ __("Save failed. Please try again.") }}';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            }
            $('#ps_result').html('<div class="alert alert-danger">'+msg+'</div>');
        }).always(function() {
            $btn.prop('disabled', false);
        });
    });

    loadSetup();
})(jQuery);
};
if ($('#payroll_setup-tab').hasClass('active') || $('#Payroll_setup').hasClass('active')) {
    window.initEmployeePayrollSetup();
}
</script>
