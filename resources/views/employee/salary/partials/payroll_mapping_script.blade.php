@php
    $psSection = $psSection ?? 'allowances';
@endphp
<script>
window.initEmployeePayroll{{ $psSection === 'allowances' ? 'Allowances' : 'Perquisites' }} = function() {
(function($){
    var psSection = @json($psSection);
    var msgRequired = @json(__('Enter amount greater than 0 for checked rows.'));
    var msgMax = @json(__('Cannot exceed branch max of ₹:max'));
    var msgDurationFrom = @json(__('Duration from (month-year) is required.'));
    var msgDurationTo = @json(__('Duration to (month-year) is required.'));
    var msgDurationOrder = @json(__('Duration from cannot be after duration to.'));
    var msgFixErrors = @json(__('Please fix highlighted fields before saving.'));

    function defaultMonthYear() {
        var d = new Date();
        return d.toLocaleString('en-US', { month: 'long' }) + '-' + d.getFullYear();
    }

    function escHtml(s) {
        return $('<div>').text(s == null ? '' : s).html();
    }

    function initMonthPickers($scope) {
        $scope.find('.ps-month-year').datepicker('destroy');
        $scope.find('.ps-month-year').datepicker({
            format: 'MM-yyyy',
            startView: 'months',
            minViewMode: 1,
            autoclose: true
        });
    }

    function parseMonthYearToDate(my) {
        if (!my) return null;
        var parts = $.trim(my).split('-');
        if (parts.length !== 2) return null;

        var monthPart = $.trim(parts[0]);
        var year = parseInt($.trim(parts[1]), 10);
        if (isNaN(year)) return null;

        var month = parseInt(monthPart, 10);
        if (isNaN(month)) {
            var monthNames = [
                'january', 'february', 'march', 'april', 'may', 'june',
                'july', 'august', 'september', 'october', 'november', 'december'
            ];
            var lowerMonth = monthPart.toLowerCase();
            month = monthNames.indexOf(lowerMonth) + 1;
            if (!month) {
                month = monthNames.map(function (name) {
                    return name.substring(0, 3);
                }).indexOf(lowerMonth.substring(0, 3)) + 1;
            }
        }
        if (month < 1 || month > 12) return null;

        return new Date(year, month - 1, 1);
    }

    function validateDurationRow($row) {
        var checked = $row.find('input[type=checkbox]').first().is(':checked');
        var $from = $row.find('.ps-duration-from');
        var $to = $row.find('.ps-duration-to');
        var $err = $row.find('.ps-duration-error');
        if (!$err.length) {
            $err = $('<small class="text-danger ps-duration-error d-block"></small>');
            $row.find('td').last().append($err);
        }
        if (!checked) {
            $from.removeClass('is-invalid');
            $to.removeClass('is-invalid');
            $err.text('');
            return true;
        }
        var fromV = $.trim($from.val());
        var toV = $.trim($to.val());
        if (!fromV) {
            $from.addClass('is-invalid');
            $err.text(msgDurationFrom);
            return false;
        }
        if (!toV) {
            $to.addClass('is-invalid');
            $err.text(msgDurationTo);
            return false;
        }
        var fd = parseMonthYearToDate(fromV);
        var td = parseMonthYearToDate(toV);
        if (!fd || !td) {
            $err.text(msgDurationFrom);
            return false;
        }
        if (fd > td) {
            $to.addClass('is-invalid');
            $err.text(msgDurationOrder);
            return false;
        }
        $from.removeClass('is-invalid');
        $to.removeClass('is-invalid');
        $err.text('');
        return true;
    }

    function validateAmountInput($input, requireValue) {
        var max = parseFloat($input.attr('data-max'));
        var name = $input.attr('data-name') || '';
        var raw = $.trim($input.val());
        var val = raw === '' ? NaN : parseFloat(raw);
        var $wrap = $input.closest('td');
        var $err = $wrap.find('.ps-field-error');
        if (!$err.length) {
            $err = $('<small class="text-danger ps-field-error d-block"></small>');
            $wrap.append($err);
        }
        var $row = $input.closest('tr');
        var checked = $row.find('input[type=checkbox]').first().is(':checked');
        if (!checked || $input.attr('data-rule') === '1') {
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

        }
        $input.removeClass('is-invalid');
        $err.text('');
        return true;
    }

    function validateAll(requireChecked) {
        var ok = true;
        var $table = psSection === 'allowances' ? $('#ps_allowance_table') : $('#ps_perquisite_table');
        $table.find('tbody tr').not('.ps-perq-rule-row').each(function () {
            if (!validateDurationRow($(this))) ok = false;
        });
        $table.find('.ps-allow-amt, .ps-perq-amt').each(function () {
            if (!validateAmountInput($(this), requireChecked)) ok = false;
        });
        if (!ok && requireChecked) {
            var $result = psSection === 'allowances' ? $('#ps_allow_result') : $('#ps_perq_result');
            if (!$result.find('.alert-danger').length) {
                $result.html('<div class="alert alert-danger">' + msgFixErrors + '</div>');
            }
        }
        return ok;
    }

    function durationCells(row, idx, prefix) {
        var from = row.duration_from_month || defaultMonthYear();
        var to = row.duration_to_month || defaultMonthYear();
        return '<td><input type="text" class="form-control form-control-sm ps-month-year ps-duration-from" data-idx="'+idx+'" value="'+escHtml(from)+'" placeholder="MM-YYYY" autocomplete="off"></td>'+
            '<td><input type="text" class="form-control form-control-sm ps-month-year ps-duration-to" data-idx="'+idx+'" value="'+escHtml(to)+'" placeholder="MM-YYYY" autocomplete="off"></td>';
    }

    function amountCellHtml(row, idx, cssClass) {
        var max = parseFloat(row.branch_max);
        var amt = row.amount != null ? parseFloat(row.amount) : max;
        if (isNaN(amt)) amt = '';
        return '<td><input type="number" step="0.01" min="0" class="form-control form-control-sm '+cssClass+'" data-idx="'+idx+'" data-name="'+escHtml(row.name)+'" value="'+(amt !== '' ? amt : '')+'"></td>';
    }

    // ---- "As per IT rule chart" perquisites. Keep in sync with App\Services\Payroll\PerquisiteRuleCalculator
    // (server recalculates on save, this is only the live preview). ----
    var RULE_FIELDS = {
        accommodation: [
            { key: 'accommodation_type', label: @json(__('Accommodation type')), options: [
                ['employer_owned', @json(__('Owned by employer'))],
                ['leased', @json(__('Taken on lease / rent by employer'))],
                ['hotel', @json(__('Hotel (15 days and above)'))],
                ['central_govt', @json(__('Provided by Central Government'))]
            ] },
            { key: 'city_population', label: @json(__('City population (2011 Census)')), options: [
                ['above_40_lakh', @json(__('Above 40 lakh — 10%'))],
                ['15_to_40_lakh', @json(__('15–40 lakh — 7.5%'))],
                ['upto_15_lakh', @json(__('Up to 15 lakh — 5%'))]
            ] },
            { key: 'rent_recovered', label: @json(__('Rent recovered from employee / month (₹)')) },
            { key: 'actual_rent', label: @json(__('Actual rent paid by employer / month (₹) — lease / hotel')) },
            { key: 'license_fee', label: @json(__('License fee / month (₹) — Govt.')) },
            { key: 'furniture_cost', label: @json(__('Cost of furniture owned by employer (₹)')) },
            { key: 'furniture_rent', label: @json(__('Furniture hire charges / month (₹)')) }
        ],
        vehicle: [
            { key: 'engine_capacity', label: @json(__('Engine capacity')), options: [
                ['upto_1600', @json(__('Up to 1.6 litre'))], ['above_1600', @json(__('Above 1.6 litre'))]
            ] },
            { key: 'owned_by', label: @json(__('Car owned by')), options: [
                ['employer', @json(__('Employer (owned / hired)'))], ['employee', @json(__('Employee'))]
            ] },
            { key: 'driver_provided', label: @json(__('Driver provided')), options: [
                ['0', @json(__('No'))], ['1', @json(__('Yes'))]
            ] },
            { key: 'usage', label: @json(__('Used for')), options: [
                ['both', @json(__('Both official and personal'))],
                ['official', @json(__('Only official duties'))],
                ['personal', @json(__('Only personal use'))],
                ['other_conveyance', @json(__('Other conveyance owned by employee'))]
            ] },
            { key: 'expense_borne_by', label: @json(__('Running expense')), options: [
                ['employer', @json(__('Reimbursed / paid by employer'))], ['employee', @json(__('Met directly by employee'))]
            ] },
            { key: 'actual_expense', label: @json(__('Actual expense / month (₹) — personal / other conveyance')) }
        ]
    };

    function ruleNum(v) {
        var n = parseFloat(v);
        return isNaN(n) || n < 0 ? 0 : n;
    }

    function round2(n) {
        return Math.round(n * 100) / 100;
    }

    function calcRulePerquisite(category, inp, salary) {
        salary = ruleNum(salary);
        if (category === 'accommodation') {
            var recovered = ruleNum(inp.rent_recovered);
            var furniture = round2(ruleNum(inp.furniture_cost) * 0.10 / 12) + ruleNum(inp.furniture_rent);
            var base;
            if (inp.accommodation_type === 'central_govt') {
                base = ruleNum(inp.license_fee);
                furniture = 0;
            } else if (inp.accommodation_type === 'leased') {
                base = Math.min(ruleNum(inp.actual_rent), round2(salary * 0.10));
            } else if (inp.accommodation_type === 'hotel') {
                base = Math.min(ruleNum(inp.actual_rent), round2(salary * 0.24));
                furniture = 0;
            } else {
                var rates = { above_40_lakh: 10, '15_to_40_lakh': 7.5, upto_15_lakh: 5 };
                base = round2(salary * (rates[inp.city_population] || 10) / 100);
            }
            return Math.max(0, round2(base + furniture - recovered));
        }
        if (category === 'vehicle') {
            if (inp.usage === 'official') return 0;
            if (inp.usage === 'personal') return round2(ruleNum(inp.actual_expense));
            if (inp.usage === 'other_conveyance') return Math.max(0, round2(ruleNum(inp.actual_expense) - 900));
            var payer = inp.owned_by === 'employee' ? 'employer' : inp.expense_borne_by;
            var big = inp.engine_capacity === 'above_1600';
            var amt = payer === 'employee' ? (big ? 900 : 600) : (big ? 2400 : 1800);
            if (String(inp.driver_provided) === '1') amt += 900;
            return amt;
        }
        return 0;
    }

    function ruleInputsFor(idx) {
        var inp = {};
        $('.ps-rule-input[data-idx="'+idx+'"]').each(function () {
            inp[$(this).data('key')] = $(this).val();
        });
        return inp;
    }

    function ruleRowHtml(row, idx) {
        var fields = RULE_FIELDS[row.category] || [];
        var inputs = (row.rule && row.rule.inputs) || {};
        var html = '<tr class="ps-perq-rule-row bg-light" data-idx="'+idx+'"><td></td><td colspan="6"><div class="row">';
        fields.forEach(function (f) {
            var val = inputs[f.key] != null ? String(inputs[f.key]) : '';
            html += '<div class="col-md-3 mb-1"><label class="small mb-0">'+escHtml(f.label)+'</label>';
            if (f.options) {
                html += '<select class="form-control form-control-sm ps-rule-input" data-idx="'+idx+'" data-key="'+f.key+'">';
                f.options.forEach(function (o) {
                    html += '<option value="'+escHtml(o[0])+'"'+(o[0] === val ? ' selected' : '')+'>'+escHtml(o[1])+'</option>';
                });
                html += '</select>';
            } else {
                html += '<input type="number" step="0.01" min="0" class="form-control form-control-sm ps-rule-input" data-idx="'+idx+'" data-key="'+f.key+'" value="'+escHtml(val)+'">';
            }
            html += '</div>';
        });
        html += '</div><small class="text-muted">' + escHtml(@json(__('Value as per IT rule chart. Salary (basic) used:'))) + ' ₹' + escHtml(row.basic_salary) +
            (row.is_assigned && row.rule && row.rule.formula ? ' &nbsp;|&nbsp; ' + escHtml(row.rule.formula) : '') + '</small></td></tr>';
        return html;
    }

    function recalcRuleRow(idx) {
        var $amt = $('.ps-perq-amt[data-idx="'+idx+'"]');
        var amount = calcRulePerquisite($amt.attr('data-category'), ruleInputsFor(idx), $amt.attr('data-salary'));
        $amt.val(amount.toFixed(2));
    }

    function loadSetup(clearResult) {
        clearResult = clearResult !== false;
        var $result = psSection === 'allowances' ? $('#ps_allow_result') : $('#ps_perq_result');
        if (clearResult) {
            $result.empty();
        }
        $.get("{{ route('employee.payroll_setup.load', $employee) }}", function(r) {
            if (psSection === 'allowances') {
                $('#ps_allow_company, #ps_company').text(r.employee.company || '—');
                $('#ps_allow_branch, #ps_branch').text(r.employee.branch || '—');
                $('#ps_allow_designation, #ps_designation').text(r.employee.designation || '—');
                var cityLabel = (r.employee.hra_residence_city_type === 'metro')
                    ? @json(__('Metro (50% of basic for HRA)'))
                    : @json(__('Non-metro (40% of basic for HRA)'));
                $('#ps_hra_context').text(cityLabel);

                var aBody = $('#ps_allowance_table tbody').empty();
                if (!r.allowances.length) {
                    aBody.append('<tr><td colspan="7" class="text-muted text-center">{{ __("No allowance masters for this branch.") }}</td></tr>');
                }
                r.allowances.forEach(function(row, i) {
                    var checked = row.is_assigned ? 'checked' : '';
                    var esiChecked = row.is_esic_applicable ? 'checked' : '';
                    aBody.append('<tr>'+
                        '<td><input type="checkbox" class="ps-allow-check" data-idx="'+i+'" '+checked+'></td>'+
                        '<td><strong>'+escHtml(row.name)+'</strong><br><small class="text-muted">'+escHtml(row.code)+'</small></td>'+
                        '<td>'+escHtml(row.payment_frequency)+'</td>'+
                        '<td><input type="checkbox" class="ps-allow-esi-check" data-idx="'+i+'" '+esiChecked+'></td>'+
                        '<td class="text-nowrap"><strong>'+escHtml(row.branch_max_formatted)+'</strong></td>'+
                        durationCells(row, i, 'allow') +
                        amountCellHtml(row, i, 'ps-allow-amt') +
                        '<input type="hidden" class="ps-allow-id" data-idx="'+i+'" value="'+row.salary_component_id+'">'+
                    '</tr>');
                });
                initMonthPickers($('#ps_allowance_table'));
            } else {
                $('#ps_perq_company').text(r.employee.company || '—');
                $('#ps_perq_branch').text(r.employee.branch || '—');
                var pBody = $('#ps_perquisite_table tbody').empty();
                if (!r.perquisites.length) {
                    pBody.append('<tr><td colspan="7" class="text-muted text-center">{{ __("No perquisite masters for this branch.") }}</td></tr>');
                }
                r.perquisites.forEach(function(row, i) {
                    var checked = row.is_assigned ? 'checked' : '';
                    var amountCell = amountCellHtml(row, i, 'ps-perq-amt');
                    if (row.rule_based) {
                        amountCell = '<td><input type="number" step="0.01" min="0" readonly class="form-control form-control-sm ps-perq-amt" data-rule="1"'+
                            ' data-idx="'+i+'" data-name="'+escHtml(row.name)+'" data-category="'+escHtml(row.category)+'" data-salary="'+escHtml(row.basic_salary)+'"'+
                            ' value="'+escHtml(row.amount)+'"><small class="text-muted">'+escHtml(@json(__('Auto-calculated')))+'</small></td>';
                    }
                    pBody.append('<tr>'+
                        '<td><input type="checkbox" class="ps-perq-check" data-idx="'+i+'" '+checked+'></td>'+
                        '<td><strong>'+escHtml(row.name)+'</strong><br><small class="text-muted">'+escHtml(row.code)+'</small></td>'+
                        '<td>'+escHtml(row.category)+'</td>'+
                        '<td class="text-nowrap"><strong>'+escHtml(row.branch_max_formatted)+'</strong></td>'+
                        durationCells(row, i, 'perq') +
                        amountCell +
                        '<input type="hidden" class="ps-perq-id" data-idx="'+i+'" value="'+row.perquisite_definition_id+'">'+
                    '</tr>');
                    if (row.rule_based) {
                        pBody.append(ruleRowHtml(row, i));
                        recalcRuleRow(i);
                    }
                });
                $(document).off('change.psRule input.psRule', '.ps-rule-input');
                $(document).on('change.psRule input.psRule', '.ps-rule-input', function () {
                    recalcRuleRow($(this).data('idx'));
                });
                initMonthPickers($('#ps_perquisite_table'));
            }

            $(document).off('change.psDurCheck', '.ps-allow-check, .ps-perq-check');
            $(document).on('change.psDurCheck', '.ps-allow-check, .ps-perq-check', function () {
                var $row = $(this).closest('tr');
                if ($(this).is(':checked')) {
                    if (!$row.find('.ps-duration-from').val()) {
                        $row.find('.ps-duration-from').val(defaultMonthYear());
                    }
                    if (!$row.find('.ps-duration-to').val()) {
                        $row.find('.ps-duration-to').val(defaultMonthYear());
                    }
                }
                validateDurationRow($row);
            });

            $(document).off('changeDate.psDur input.psDur change.psDur', '.ps-duration-from, .ps-duration-to');
            $(document).on('changeDate.psDur input.psDur change.psDur', '.ps-duration-from, .ps-duration-to', function () {
                validateDurationRow($(this).closest('tr'));
            });
        }).fail(function() {
            $result.html('<div class="alert alert-danger">{{ __("Could not load payroll setup.") }}</div>');
        });
    }

    var reloadBtn = psSection === 'allowances' ? '#ps_allow_reload' : '#ps_perq_reload';
    var saveBtn = psSection === 'allowances' ? '#ps_save_allowances' : '#ps_save_perquisites';

    $(reloadBtn).off('click.pspayroll').on('click.pspayroll', loadSetup);

    if (psSection === 'allowances') {
        $('#ps_all_allowances').off('change.pspayroll').on('change.pspayroll', function(){
            $('.ps-allow-check').prop('checked', this.checked).trigger('change');
        });
    } else {
        $('#ps_all_perquisites').off('change.pspayroll').on('change.pspayroll', function(){
            $('.ps-perq-check').prop('checked', this.checked).trigger('change');
        });
    }

    $(saveBtn).off('click.pspayroll').on('click.pspayroll', function(){
        var $result = psSection === 'allowances' ? $('#ps_allow_result') : $('#ps_perq_result');
        $result.empty();
        if (!validateAll(true)) return;

        var payload = {
            _token: '{{ csrf_token() }}',
            save_section: psSection,
            allowances: [],
            perquisites: []
        };

        if (psSection === 'allowances') {
            $('.ps-allow-check').each(function(){
                var idx = $(this).data('idx');
                payload.allowances.push({
                    salary_component_id: $('.ps-allow-id[data-idx="'+idx+'"]').val(),
                    amount: $('.ps-allow-amt[data-idx="'+idx+'"]').val(),
                    duration_from_month: $('.ps-duration-from[data-idx="'+idx+'"]').val(),
                    duration_to_month: $('.ps-duration-to[data-idx="'+idx+'"]').val(),
                    enabled: $(this).is(':checked') ? 1 : 0,
                    is_esic_applicable: $('.ps-allow-esi-check[data-idx="'+idx+'"]').is(':checked') ? 1 : 0
                });
            });
        } else {
            $('.ps-perq-check').each(function(){
                var idx = $(this).data('idx');
                var perqRow = {
                    perquisite_definition_id: $('.ps-perq-id[data-idx="'+idx+'"]').val(),
                    amount: $('.ps-perq-amt[data-idx="'+idx+'"]').val(),
                    duration_from_month: $('.ps-duration-from[data-idx="'+idx+'"]').val(),
                    duration_to_month: $('.ps-duration-to[data-idx="'+idx+'"]').val(),
                    enabled: $(this).is(':checked') ? 1 : 0
                };
                if ($('.ps-perq-amt[data-idx="'+idx+'"]').attr('data-rule') === '1') {
                    perqRow.rule_inputs = ruleInputsFor(idx);
                }
                payload.perquisites.push(perqRow);
            });
        }

        var $btn = $(this).prop('disabled', true);
        $.post("{{ route('employee.payroll_setup.store', $employee) }}", payload).done(function(r){
            if (r.errors && r.errors.length) {
                $result.html('<div class="alert alert-danger"><ul class="mb-0"><li>'+r.errors.join('</li><li>')+'</li></ul></div>');
            }
            if (r.success) {
                $result.html('<div class="alert alert-success">'+r.success+'</div>');
                loadSetup(false);
            }
        }).fail(function(xhr) {
            var msg = '{{ __("Save failed. Please try again.") }}';
            if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
            $result.html('<div class="alert alert-danger">'+msg+'</div>');
        }).always(function() { $btn.prop('disabled', false); });
    });

    loadSetup();
})(jQuery);
};
</script>
