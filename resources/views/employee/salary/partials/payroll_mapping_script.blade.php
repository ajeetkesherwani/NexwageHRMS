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
        var $table = psSection === 'allowances' ? $('#ps_allowance_table') : $('#ps_perquisite_table');
        $table.find('tbody tr').each(function () {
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
        if (!isNaN(max) && !isNaN(amt) && amt > max) amt = max;
        return '<td><input type="number" step="0.01" min="0" max="'+max+'" class="form-control form-control-sm '+cssClass+'" data-idx="'+idx+'" data-max="'+max+'" data-name="'+escHtml(row.name)+'" value="'+(amt !== '' ? amt : '')+'"></td>';
    }

    function loadSetup() {
        var $result = psSection === 'allowances' ? $('#ps_allow_result') : $('#ps_perq_result');
        $result.empty();
        $.get("{{ route('employee.payroll_setup.load', $employee) }}", function(r) {
            if (psSection === 'allowances') {
                $('#ps_allow_company, #ps_company').text(r.employee.company || '—');
                $('#ps_allow_branch, #ps_branch').text(r.employee.branch || '—');
                $('#ps_allow_designation, #ps_designation').text(r.employee.designation || '—');
                var cityLabel = (r.employee.hra_residence_city_type === 'metro')
                    ? @json(__('Metro (50% of basic for HRA)'))
                    : @json(__('Non-metro (40% of basic for HRA)'));
                $('#ps_hra_context').text(cityLabel);

                var structOpts = '<option value="">{{ __("None") }}</option>';
                r.structures.forEach(function(s) {
                    structOpts += '<option value="'+s.id+'"'+(r.current_structure_id==s.id?' selected':'')+'>'+escHtml(s.name)+'</option>';
                });
                $('#ps_structure_id').html(structOpts);

                var aBody = $('#ps_allowance_table tbody').empty();
                if (!r.allowances.length) {
                    aBody.append('<tr><td colspan="7" class="text-muted text-center">{{ __("No allowance masters for this branch.") }}</td></tr>');
                }
                r.allowances.forEach(function(row, i) {
                    var checked = row.is_assigned || row.amount > 0 ? 'checked' : '';
                    aBody.append('<tr>'+
                        '<td><input type="checkbox" class="ps-allow-check" data-idx="'+i+'" '+checked+'></td>'+
                        '<td><strong>'+escHtml(row.name)+'</strong><br><small class="text-muted">'+escHtml(row.code)+'</small></td>'+
                        '<td>'+escHtml(row.payment_frequency)+'</td>'+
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
                    var checked = row.is_assigned || row.amount > 0 ? 'checked' : '';
                    pBody.append('<tr>'+
                        '<td><input type="checkbox" class="ps-perq-check" data-idx="'+i+'" '+checked+'></td>'+
                        '<td><strong>'+escHtml(row.name)+'</strong><br><small class="text-muted">'+escHtml(row.code)+'</small></td>'+
                        '<td>'+escHtml(row.category)+'</td>'+
                        '<td class="text-nowrap"><strong>'+escHtml(row.branch_max_formatted)+'</strong></td>'+
                        durationCells(row, i, 'perq') +
                        amountCellHtml(row, i, 'ps-perq-amt') +
                        '<input type="hidden" class="ps-perq-id" data-idx="'+i+'" value="'+row.perquisite_definition_id+'">'+
                    '</tr>');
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
            salary_structure_id: psSection === 'allowances' ? $('#ps_structure_id').val() : '',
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
                    enabled: $(this).is(':checked') ? 1 : 0
                });
            });
        } else {
            $('.ps-perq-check').each(function(){
                var idx = $(this).data('idx');
                payload.perquisites.push({
                    perquisite_definition_id: $('.ps-perq-id[data-idx="'+idx+'"]').val(),
                    amount: $('.ps-perq-amt[data-idx="'+idx+'"]').val(),
                    duration_from_month: $('.ps-duration-from[data-idx="'+idx+'"]').val(),
                    duration_to_month: $('.ps-duration-to[data-idx="'+idx+'"]').val(),
                    enabled: $(this).is(':checked') ? 1 : 0
                });
            });
        }

        var $btn = $(this).prop('disabled', true);
        $.post("{{ route('employee.payroll_setup.store', $employee) }}", payload).done(function(r){
            if (r.errors && r.errors.length) {
                $result.html('<div class="alert alert-danger"><ul class="mb-0"><li>'+r.errors.join('</li><li>')+'</li></ul></div>');
            }
            if (r.success) {
                $result.html('<div class="alert alert-success">'+r.success+'</div>');
                loadSetup();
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
