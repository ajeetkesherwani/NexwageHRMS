<ul class="nav nav-tabs d-flex justify-content-between" id="taxDeclarationTabs" role="tablist">
    <li class="nav-item">
        <a class="nav-link active" id="pgbp-tab" data-toggle="tab" href="#PGBP" role="tab" aria-controls="PGBP"
            aria-selected="true">{{__('PGBP')}}</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" id="house_property-tab" data-toggle="tab" href="#HouseProperty" role="tab"
            aria-controls="HouseProperty" aria-selected="false">{{__('House Property')}}</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" id="capital_gains-tab" data-toggle="tab" href="#CapitalGains" role="tab"
            aria-controls="CapitalGains" aria-selected="false">{{__('Capital Gains')}}</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" id="other_income-tab" data-toggle="tab" href="#OtherIncome" role="tab"
            aria-controls="OtherIncome" aria-selected="false">{{__('Other Income')}}</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" id="prev_employer-tab" data-toggle="tab" href="#PrevEmployer" role="tab"
            aria-controls="PrevEmployer" aria-selected="false">{{__('Previous Employer')}}</a>
    </li>
</ul>

<div class="tab-content" id="taxDeclarationTabContent">
    <!-- PGBP -->
    <div class="tab-pane fade show active" id="PGBP" role="tabpanel" aria-labelledby="pgbp-tab">
        <div class="mt-3 mb-3">
            <button class="btn btn-primary btn-sm add-tax-declaration" data-type="pgbp">
                <i class="fa fa-plus"></i> {{__('Add New PGBP Entry')}}
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="pgbp-table">
                <thead>
                    <tr>
                        <th>{{__('Subtype')}}</th>
                        <th>{{__('Description')}}</th>
                        <th>{{__('Declared Amount')}}</th>
                        <th>{{__('Approved Amount')}}</th>
                        <th>{{__('Status')}}</th>
                        <th>{{__('Document')}}</th>
                        <th>{{__('Action')}}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- House Property -->
    <div class="tab-pane fade" id="HouseProperty" role="tabpanel" aria-labelledby="house_property-tab">
        <div class="mt-3 mb-3">
            <button class="btn btn-primary btn-sm add-tax-declaration" data-type="house_property">
                <i class="fa fa-plus"></i> {{__('Add House Property Entry')}}
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="house_property-table">
                <thead>
                    <tr>
                        <th>{{__('Subtype')}}</th>
                        <th>{{__('Description')}}</th>
                        <th>{{__('Declared Amount')}}</th>
                        <th>{{__('Approved Amount')}}</th>
                        <th>{{__('Status')}}</th>
                        <th>{{__('Document')}}</th>
                        <th>{{__('Action')}}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Capital Gains -->
    <div class="tab-pane fade" id="CapitalGains" role="tabpanel" aria-labelledby="capital_gains-tab">
        <div class="mt-3 mb-3">
            <button class="btn btn-primary btn-sm add-tax-declaration" data-type="capital_gains">
                <i class="fa fa-plus"></i> {{__('Add Capital Gains Entry')}}
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="capital_gains-table">
                <thead>
                    <tr>
                        <th>{{__('Subtype')}}</th>
                        <th>{{__('Description')}}</th>
                        <th>{{__('Declared Amount')}}</th>
                        <th>{{__('Approved Amount')}}</th>
                        <th>{{__('Status')}}</th>
                        <th>{{__('Document')}}</th>
                        <th>{{__('Action')}}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Other Income -->
    <div class="tab-pane fade" id="OtherIncome" role="tabpanel" aria-labelledby="other_income-tab">
        <div class="mt-3 mb-3">
            <button class="btn btn-primary btn-sm add-tax-declaration" data-type="other_income">
                <i class="fa fa-plus"></i> {{__('Add Other Income Entry')}}
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="other_income-table">
                <thead>
                    <tr>
                        <th>{{__('Subtype')}}</th>
                        <th>{{__('Description')}}</th>
                        <th>{{__('Declared Amount')}}</th>
                        <th>{{__('Approved Amount')}}</th>
                        <th>{{__('Status')}}</th>
                        <th>{{__('Document')}}</th>
                        <th>{{__('Action')}}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Previous Employer -->
    <div class="tab-pane fade" id="PrevEmployer" role="tabpanel" aria-labelledby="prev_employer-tab">
        <div class="mt-3 mb-3">
            <button class="btn btn-primary btn-sm add-prev-employer">
                <i class="fa fa-plus"></i> {{__('Add Previous Employer Entry')}}
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="prev_employer-table">
                <thead>
                    <tr>
                        <th>{{__('Company Name')}}</th>
                        <th>{{__('Period')}}</th>
                        <th>{{__('Gross Salary')}}</th>
                        <th>{{__('Exemptions')}}</th>
                        <th>{{__('TDS')}}</th>
                        <th>{{__('Status')}}</th>
                        <th>{{__('Document')}}</th>
                        <th>{{__('Action')}}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div id="taxDeclarationModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true"
    class="modal fade text-left">
    <div role="document" class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 id="taxDeclarationModalLabel" class="modal-title">{{__('Income Declaration')}}</h5>
                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span
                        aria-hidden="true">×</span></button>
            </div>
            <div class="modal-body">
                <form id="taxDeclarationForm" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id" id="tax_declaration_id">
                    <input type="hidden" name="income_type" id="income_type">
                    <input type="hidden" name="details" id="details">
                    <div class="form-group">
                        <label>{{__('Income Subtype')}}</label>
                        <input type="text" name="income_subtype" id="income_subtype" class="form-control"
                            placeholder="e.g. FD Interest, Rental Income">
                    </div>
                    
                    <div id="hp_fields" style="display:none;">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{__('House Type')}}</label>
                                <select id="hp_house_type" class="form-control">
                                    <option value="self_occupied">Self Occupied</option>
                                    <option value="letout">Let Out</option>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{__('Rental Income (Gross Annual Value)')}}</label>
                                <input type="number" step="0.01" min="0" id="hp_rental_income" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{__('Property Tax Paid')}}</label>
                                <input type="number" step="0.01" min="0" id="hp_property_tax" class="form-control" value="0">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{__('Net Annual Value (NAV)')}}</label>
                                <input type="number" step="0.01" id="hp_nav" class="form-control" value="0" readonly tabindex="-1">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{__('Standard Deduction (30% of NAV)')}}</label>
                                <input type="number" step="0.01" id="hp_standard_deduction" class="form-control" value="0" readonly tabindex="-1">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{__('Interest on Home Loan')}}</label>
                                <input type="number" step="0.01" min="0" id="hp_interest" class="form-control" value="0">
                            </div>
                        </div>
                    </div>

                    <div id="cg_fields" style="display:none;">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{__('STCG (Equity) - 20%')}}</label>
                                <input type="number" step="0.01" id="cg_stcg_equity" class="form-control" value="0">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{__('STCG (Other) - Slab Rate')}}</label>
                                <input type="number" step="0.01" id="cg_stcg_other" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{__('LTCG (Equity) - 12.5% above ₹1,25,000')}}</label>
                                <input type="number" step="0.01" id="cg_ltcg_equity" class="form-control" value="0">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{__('LTCG (Debt) - 12.5%')}}</label>
                                <input type="number" step="0.01" id="cg_ltcg_debt" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 form-group">
                                <label>{{__('Taxable Amount (Total Calculated Tax)')}}</label>
                                <input type="number" step="0.01" id="cg_total_tax" class="form-control" value="0">
                            </div>
                        </div>
                    </div>

                    <div id="oi_fields" style="display:none;">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{__('Saving Bank Interest (Slab Basis)')}}</label>
                                <input type="number" step="0.01" id="oi_saving_interest" class="form-control" value="0">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{__('FD Interest (Slab Basis)')}}</label>
                                <input type="number" step="0.01" id="oi_fd_interest" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{__('RD Interest (Slab Basis)')}}</label>
                                <input type="number" step="0.01" id="oi_rd_interest" class="form-control" value="0">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{__('Dividend Interest (Slab Basis)')}}</label>
                                <input type="number" step="0.01" id="oi_dividend_interest" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{__('Gift (Slab Basis, 5000 Exempt)')}}</label>
                                <input type="number" step="0.01" id="oi_gift" class="form-control" value="0">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{__('Any Other Income (Slab Basis)')}}</label>
                                <input type="number" step="0.01" id="oi_any_other" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{__('Total Taxable Amount')}}</label>
                                <input type="number" step="0.01" id="oi_taxable_amount" class="form-control" value="0" readonly tabindex="-1">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{__('Total Calculated Tax')}}</label>
                                <input type="number" step="0.01" id="oi_calculated_tax" class="form-control" value="0" readonly tabindex="-1">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>{{__('Declared Amount')}} <span id="auto_declared_note" class="text-info small" style="display:none;">(Auto-calculated)</span></label>
                        <input type="number" step="0.01" name="declared_amount" id="declared_amount"
                            class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>{{__('Description')}}</label>
                        <textarea name="description" id="description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label>{{__('Document')}}</label>
                        <input type="file" name="document" id="document" class="form-control">
                    </div>

                    @can('modify-details-employee')
                        <div class="row td-hr-only mt-2" style="display:none;">
                            <div class="col-md-4 form-group">
                                <label>{{__('Approved Amount')}}</label>
                                <input type="number" step="0.01" name="approved_amount" id="approved_amount" class="form-control">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('Status')}}</label>
                                <select name="status" id="td_status" class="form-control">
                                    <option value="draft">Draft</option>
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('HR Remark')}}</label>
                                <input type="text" name="hr_remark" id="td_hr_remark" class="form-control">
                            </div>
                        </div>
                    @endcan

                    <div class="form-group">
                        <button type="submit" class="btn btn-primary"
                            id="taxDeclarationSubmitBtn">{{__('Save')}}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Previous Employer Modal -->
<div id="prevEmployerModal" tabindex="-1" role="dialog" aria-hidden="true" class="modal fade text-left">
    <div role="document" class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{__('Previous Employer Income')}}</h5>
                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span
                        aria-hidden="true">×</span></button>
            </div>
            <div class="modal-body">
                <form id="prevEmployerForm" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id" id="pe_id">

                    <div class="row">
                        <div class="col-md-12 form-group">
                            <label>{{__('Company Name')}}</label>
                            <input type="text" name="company_name" id="pe_company_name" class="form-control" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('Start Date')}}</label>
                            <input type="date" name="start_date" id="pe_start_date" class="form-control" min="{{ date('Y') }}-04-01" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('End Date')}}</label>
                            <input type="date" name="end_date" id="pe_end_date" class="form-control" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('Gross Salary')}}</label>
                            <input type="number" step="0.01" name="gross_salary" id="pe_gross_salary"
                                class="form-control" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('Exemptions')}}</label>
                            <input type="number" step="0.01" name="exemptions" id="pe_exemptions" class="form-control"
                                value="0">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('Deductions (80C, etc.)')}}</label>
                            <input type="number" step="0.01" name="deductions" id="pe_deductions" class="form-control"
                                value="0">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('Professional Tax')}}</label>
                            <input type="number" step="0.01" name="professional_tax" id="pe_professional_tax"
                                class="form-control" value="0">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('TDS Deducted')}}</label>
                            <input type="number" step="0.01" name="tds_deducted" id="pe_tds_deducted"
                                class="form-control" value="0">
                        </div>
                        <div class="col-md-12 form-group">
                            <label>{{__('Remarks')}}</label>
                            <textarea name="remarks" id="pe_remarks" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-12 form-group">
                            <label>{{__('Document (Form 16/Payslip)')}}</label>
                            <input type="file" name="document" id="pe_document" class="form-control">
                        </div>
                    </div>

                    @can('modify-details-employee')
                        <div class="row pe-hr-only mt-2" style="display:none;">
                            <div class="col-md-6 form-group">
                                <label>{{__('Status')}}</label>
                                <select name="status" id="pe_status" class="form-control">
                                    <option value="draft">Draft</option>
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{__('HR Remark')}}</label>
                                <input type="text" name="hr_remark" id="pe_hr_remark" class="form-control">
                            </div>
                        </div>
                    @endcan

                    <div class="form-group text-right">
                        <button type="submit" class="btn btn-primary" id="prevEmployerSubmitBtn">{{__('Save')}}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function () {
        // Load data for this employee
        function loadTaxDeclarations() {
            $.ajax({
                url: "{{ route('tax_declaration.index', $employee->id) }}",
                type: "GET",
                success: function (response) {
                    let data = response.data;

                    // clear tables
                    $('#pgbp-table tbody, #house_property-table tbody, #capital_gains-table tbody, #other_income-table tbody').empty();

                    data.forEach(function (item) {
                        let viewBtn = `<button class="btn btn-sm btn-primary view-tax-declaration" data-id="${item.id}"><i class="fa fa-eye"></i></button>`;
                        let actionBtns = viewBtn;
                        if (item.status === 'draft' || item.status === 'pending') {
                            actionBtns += ` <button class="btn btn-sm btn-info edit-tax-declaration" data-id="${item.id}"><i class="fa fa-edit"></i></button>
                                          <button class="btn btn-sm btn-danger delete-tax-declaration" data-id="${item.id}"><i class="fa fa-trash"></i></button>`;
                        } else {
                            @can('modify-details-employee')
                                actionBtns += ` <button class="btn btn-sm btn-info edit-tax-declaration" data-id="${item.id}"><i class="fa fa-edit"></i></button>`;
                            @endcan
                        }

                        let docLink = item.document_path ? `<a href="/storage/tax_declarations/${item.document_path}" target="_blank">View</a>` : 'N/A';

                        let row = `<tr>
                            <td>${item.income_subtype || ''}</td>
                            <td>${item.description || ''}</td>
                            <td>${item.declared_amount}</td>
                            <td>${item.approved_amount}</td>
                            <td>${item.status} <br><small>${item.hr_remark || ''}</small></td>
                            <td>${docLink}</td>
                            <td>${actionBtns}</td>
                        </tr>`;

                        $(`#${item.income_type}-table tbody`).append(row);
                    });
                }
            });
        }

        loadTaxDeclarations();

        // Modal triggers
        $('.add-tax-declaration').on('click', function () {
            let type = $(this).data('type');
            $('#taxDeclarationForm')[0].reset();
            $('#taxDeclarationForm :input').prop('disabled', false);
            $('#taxDeclarationSubmitBtn').show();
            $('.td-hr-only').hide();
            $('#approved_amount').val('');
            $('#td_status').val('draft');
            $('#td_hr_remark').val('');
            
            $('#tax_declaration_id').val('');
            $('#income_type').val(type);
            
            if (type === 'house_property') {
                $('#hp_fields').show();
                $('#cg_fields').hide();
                $('#oi_fields').hide();
                $('#auto_declared_note').show();
                $('#hp_house_type').trigger('change');
            } else if (type === 'capital_gains') {
                $('#hp_fields').hide();
                $('#cg_fields').show();
                $('#oi_fields').hide();
                $('#auto_declared_note').show();
                calculateCapitalGains();
            } else if (type === 'other_income') {
                $('#hp_fields').hide();
                $('#cg_fields').hide();
                $('#oi_fields').show();
                $('#auto_declared_note').show();
                calculateOtherIncome();
            } else {
                $('#hp_fields').hide();
                $('#cg_fields').hide();
                $('#oi_fields').hide();
                $('#auto_declared_note').hide();
            }

            $('#taxDeclarationModal').modal('show');
        });

        // Capital Gains Calculations
        function calculateCapitalGains() {
            if ($('#income_type').val() !== 'capital_gains') return;

            let stcg_equity = parseFloat($('#cg_stcg_equity').val()) || 0;
            let stcg_other = parseFloat($('#cg_stcg_other').val()) || 0;
            let ltcg_equity = parseFloat($('#cg_ltcg_equity').val()) || 0;
            let ltcg_debt = parseFloat($('#cg_ltcg_debt').val()) || 0;

            let tax_stcg_equity = stcg_equity * 0.20;
            let tax_stcg_other = 0; // Taxed at slab rate, so 0 is added to this specific direct tax calculation

            const LTCG_EQUITY_EXEMPTION = 125000;
            let taxable_ltcg_equity = Math.max(0, ltcg_equity - LTCG_EQUITY_EXEMPTION);
            let tax_ltcg_equity = taxable_ltcg_equity * 0.125;
            let tax_ltcg_debt = ltcg_debt * 0.125;

            let totalTax = tax_stcg_equity + tax_stcg_other + tax_ltcg_equity + tax_ltcg_debt;
            let totalGains = stcg_equity + stcg_other + ltcg_equity + ltcg_debt;
            
            $('#cg_total_tax').val(totalTax.toFixed(2));
            $('#declared_amount').val(totalGains.toFixed(2));

            let breakdown = `STCG Eq: ${stcg_equity} (Tax: ${tax_stcg_equity}), ` +
                            `STCG Oth: ${stcg_other} (Tax: ${tax_stcg_other}), ` +
                            `LTCG Eq: ${ltcg_equity} (Tax: ${tax_ltcg_equity}), ` +
                            `LTCG Debt: ${ltcg_debt} (Tax: ${tax_ltcg_debt}), ` +
                            `Total Tax: ${totalTax}`;
            let rawData = JSON.stringify({ stcg_equity, stcg_other, ltcg_equity, ltcg_debt });
            $('#description').val(breakdown);
            $('#details').val(rawData);
        }

        $('#cg_stcg_equity, #cg_stcg_other, #cg_ltcg_equity, #cg_ltcg_debt').on('input change', calculateCapitalGains);

        // House Property Calculations
        function validateHousePropertyNonNegative() {
            let rentalRaw = parseFloat($('#hp_rental_income').val());
            let taxRaw = parseFloat($('#hp_property_tax').val());
            let interestRaw = parseFloat($('#hp_interest').val());
            let errors = [];

            if (!isNaN(rentalRaw) && rentalRaw < 0) errors.push('{{ __('Rental Income cannot be negative.') }}');
            if (!isNaN(taxRaw) && taxRaw < 0) errors.push('{{ __('Property Tax Paid cannot be negative.') }}');
            if (!isNaN(interestRaw) && interestRaw < 0) errors.push('{{ __('Interest on Home Loan cannot be negative.') }}');

            if (errors.length > 0) {
                $('#tax_declaration_form_result').html('<div class="alert alert-danger">' + errors.join('<br>') + '</div>');
                return false;
            }
            return true;
        }

        function calculateHouseProperty() {
            if ($('#income_type').val() !== 'house_property') return;

            if (!validateHousePropertyNonNegative()) {
                $('#hp_nav').val('0.00');
                $('#hp_standard_deduction').val('0.00');
                $('#declared_amount').val('0.00');
                return;
            }
            $('#tax_declaration_form_result').empty();

            let type = $('#hp_house_type').val();
            let rental = Math.max(0, parseFloat($('#hp_rental_income').val()) || 0);
            let tax = Math.max(0, parseFloat($('#hp_property_tax').val()) || 0);
            let interest = Math.max(0, parseFloat($('#hp_interest').val()) || 0);

            if (type === 'self_occupied') {
                rental = 0;
                $('#hp_rental_income').val(0).prop('readonly', true);
            } else {
                $('#hp_rental_income').prop('readonly', false);
            }

            let nav = rental - tax;
            if (type === 'self_occupied') {
                nav = 0; // NAV is always nil for self-occupied
            }
            $('#hp_nav').val(nav.toFixed(2));

            let standardDeduction = nav > 0 ? (nav * 0.3) : 0;
            $('#hp_standard_deduction').val(standardDeduction.toFixed(2));

            // Final taxable income
            // For self occupied: max loss is 200000. Loss is represented as a negative income.
            let finalTaxable = nav - standardDeduction - interest;
            
            if (type === 'self_occupied') {
                if (finalTaxable < -200000) {
                    finalTaxable = -200000;
                }
            }
            
            $('#declared_amount').val(finalTaxable.toFixed(2));

            // Optional: update description with the breakdown so it gets saved in DB
            let breakdown = `Type: ${type === 'self_occupied' ? 'Self Occupied' : 'Let Out'}, ` +
                            `Rental: ${rental}, Tax: ${tax}, NAV: ${nav.toFixed(2)}, ` +
                            `Std Ded: ${standardDeduction.toFixed(2)}, Interest: ${interest}`;
            let rawData = JSON.stringify({ type, rental, tax, interest });
            $('#description').val(breakdown);
            $('#details').val(rawData);
        }

        $('#hp_house_type, #hp_rental_income, #hp_property_tax, #hp_interest').on('input change', calculateHouseProperty);

        // Other Income Calculations
        function calculateOtherIncome() {
            if ($('#income_type').val() !== 'other_income') return;

            let saving = parseFloat($('#oi_saving_interest').val()) || 0;
            let fd = parseFloat($('#oi_fd_interest').val()) || 0;
            let rd = parseFloat($('#oi_rd_interest').val()) || 0;
            let dividend = parseFloat($('#oi_dividend_interest').val()) || 0;
            let gift = parseFloat($('#oi_gift').val()) || 0;
            let other = parseFloat($('#oi_any_other').val()) || 0;

            let taxableSaving = saving;
            let taxableFD = fd;
            let taxableRD = rd;
            let taxableDividend = dividend;
            let taxableGift = Math.max(0, gift - 5000);
            let taxableOther = other;

            let employeeDob = "{{ $employee->date_of_birth ?? '' }}";
            let employeeTaxRegime = "{{ $employee->tax_regime ?? 'old' }}";
            
            let age = 0;
            if (employeeDob) {
                let today = new Date();
                let birthDate = new Date(employeeDob);
                age = today.getFullYear() - birthDate.getFullYear();
                let m = today.getMonth() - birthDate.getMonth();
                if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
                    age--;
                }
            }

            if (employeeTaxRegime === 'old' && age >= 60) {
                let interestSum = saving + fd + rd;
                if (interestSum <= 50000) {
                    taxableSaving = 0;
                    taxableFD = 0;
                    taxableRD = 0;
                } else {
                    let remainingRelief = 50000;
                    
                    let deductSaving = Math.min(taxableSaving, remainingRelief);
                    taxableSaving -= deductSaving;
                    remainingRelief -= deductSaving;

                    let deductFD = Math.min(taxableFD, remainingRelief);
                    taxableFD -= deductFD;
                    remainingRelief -= deductFD;

                    let deductRD = Math.min(taxableRD, remainingRelief);
                    taxableRD -= deductRD;
                    remainingRelief -= deductRD;
                }
            }

            let totalTaxable = taxableSaving + taxableFD + taxableRD + taxableDividend + taxableGift + taxableOther;
            
            $('#oi_taxable_amount').val(totalTaxable.toFixed(2));
            
            let incomesData = {
                saving: taxableSaving,
                fd: taxableFD,
                rd: taxableRD,
                dividend: taxableDividend,
                gift: taxableGift,
                other: taxableOther
            };

            $.ajax({
                url: "{{ route('tax_declaration.calculate_tax') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    incomes: incomesData
                },
                success: function (response) {
                    let taxes = response.taxes || {};
                    let totalTax = parseFloat(response.total_tax) || 0;
                    // prefer server-calculated total_income, fallback to client-side totalTaxable
                    let totalIncome = (typeof response.total_income !== 'undefined') ? parseFloat(response.total_income) : totalTaxable;

                    $('#oi_calculated_tax').val(totalTax.toFixed(2));
                    // Store the taxable OTHER INCOME amount (sum of components) as declared_amount
                    $('#declared_amount').val(totalIncome.toFixed(2));

                    let breakdown = `Total Taxable Income: ${totalIncome.toFixed(2)} | Tax Breakdown: Saving=${(taxes.saving||0).toFixed(2)}, FD=${(taxes.fd||0).toFixed(2)}, RD=${(taxes.rd||0).toFixed(2)}, Div=${(taxes.dividend||0).toFixed(2)}, Gift=${(taxes.gift||0).toFixed(2)}, Other=${(taxes.other||0).toFixed(2)} | Total Tax=${totalTax.toFixed(2)}`;
                    let rawData = JSON.stringify({ saving: taxableSaving, fd: taxableFD, rd: taxableRD, dividend: taxableDividend, gift: taxableGift, other: taxableOther });
                    $('#description').val(breakdown);
                    $('#details').val(rawData);
                }
            });
        }

        $('#oi_saving_interest, #oi_fd_interest, #oi_rd_interest, #oi_dividend_interest, #oi_gift, #oi_any_other').on('input change', calculateOtherIncome);

        // Form Submit
        $('#taxDeclarationForm').on('submit', function (e) {
            e.preventDefault();
            let id = $('#tax_declaration_id').val();
            let url = id ? "{{ url('staff/tax_declaration/update') }}/" + id : "{{ route('tax_declaration.store', $employee->id) }}";
            let formData = new FormData(this);

            console.log("url", url);
            $.ajax({
                url: url,
                type: "POST",
                data: formData,
                contentType: false,
                processData: false,
                success: function (response) {
                    if (response.success) {
                        $('#taxDeclarationModal').modal('hide');
                        loadTaxDeclarations();
                    } else if (response.errors) {
                        alert(response.errors.join("\n"));
                    } else {
                        alert(response.error);
                    }
                }
            });
        });

        // Delete
        $(document).on('click', '.delete-tax-declaration', function () {
            if (confirm("Are you sure?")) {
                let id = $(this).data('id');
                $.ajax({
                    url: "{{ url('staff/employees/tax_declaration/delete') }}/" + id,
                    type: "DELETE",
                    data: { _token: "{{ csrf_token() }}" },
                    success: function (response) {
                        if (response.success) {
                            loadTaxDeclarations();
                        } else {
                            alert(response.error);
                        }
                    }
                });
            }
        });

        // Edit (A bit hacky: normally we'd fetch details by ID or store data in row attributes)
        $(document).on('click', '.edit-tax-declaration', function () {
            let id = $(this).data('id');
            // We fetch the data from the API again or we could attach the JSON string to the button
            $.ajax({
                url: "{{ route('tax_declaration.index', $employee->id) }}",
                type: "GET",
                success: function (response) {
                    let data = response.data.find(i => i.id == id);
                    if (data) {
                        $('#taxDeclarationForm :input').prop('disabled', false);
                        $('#taxDeclarationSubmitBtn').show();
                        
                        $('#tax_declaration_id').val(data.id);
                        $('#income_type').val(data.income_type).trigger('change');
                        $('#income_subtype').val(data.income_subtype);
                        $('#declared_amount').val(data.declared_amount);
                        $('#description').val(data.description);
                        $('#details').val(data.details);
                        
                        let rawDataStr = data.details || (data.description ? (data.description.match(/<!--\s*(\{.*?\})\s*-->/) || [])[1] : null);
                        if (rawDataStr) {
                            try {
                                let rawData = (typeof rawDataStr === 'string') ? JSON.parse(rawDataStr) : rawDataStr;
                                if (data.income_type === 'other_income') {
                                    $('#oi_saving_interest').val(rawData.saving || 0);
                                    $('#oi_fd_interest').val(rawData.fd || 0);
                                    $('#oi_rd_interest').val(rawData.rd || 0);
                                    $('#oi_dividend_interest').val(rawData.dividend || 0);
                                    $('#oi_gift').val(rawData.gift || 0);
                                    $('#oi_any_other').val(rawData.other || 0);
                                    calculateOtherIncome();
                                } else if (data.income_type === 'house_property') {
                                    $('#hp_house_type').val(rawData.type || 'self_occupied');
                                    $('#hp_rental_income').val(rawData.rental || 0);
                                    $('#hp_property_tax').val(rawData.tax || 0);
                                    $('#hp_interest').val(rawData.interest || 0);
                                    calculateHouseProperty();
                                } else if (data.income_type === 'capital_gains') {
                                    $('#cg_stcg_equity').val(rawData.stcg_equity || 0);
                                    $('#cg_stcg_other').val(rawData.stcg_other || 0);
                                    $('#cg_ltcg_equity').val(rawData.ltcg_equity || 0);
                                    $('#cg_ltcg_debt').val(rawData.ltcg_debt || 0);
                                    calculateCapitalGains();
                                }
                            } catch(e) { console.error("Could not parse raw data", e); }
                        }
                        
                        @can('modify-details-employee')
                            $('.td-hr-only').show();
                            $('#approved_amount').val(data.approved_amount);
                            $('#td_status').val(data.status);
                            $('#td_hr_remark').val(data.hr_remark);
                        @endcan
                        
                        $('#taxDeclarationModal').modal('show');
                    }
                }
            });
        });

        // View Option
        $(document).on('click', '.view-tax-declaration', function () {
            let id = $(this).data('id');
            $.ajax({
                url: "{{ route('tax_declaration.index', $employee->id) }}",
                type: "GET",
                success: function (response) {
                    let data = response.data.find(i => i.id == id);
                    if (data) {
                        $('#tax_declaration_id').val(data.id);
                        $('#income_type').val(data.income_type).trigger('change');
                        $('#income_subtype').val(data.income_subtype);
                        $('#declared_amount').val(data.declared_amount);
                        $('#description').val(data.description);
                        $('#details').val(data.details);
                        
                        let rawDataStr = data.details || (data.description ? (data.description.match(/<!--\s*(\{.*?\})\s*-->/) || [])[1] : null);
                        if (rawDataStr) {
                            try {
                                let rawData = (typeof rawDataStr === 'string') ? JSON.parse(rawDataStr) : rawDataStr;
                                if (data.income_type === 'other_income') {
                                    $('#oi_saving_interest').val(rawData.saving || 0);
                                    $('#oi_fd_interest').val(rawData.fd || 0);
                                    $('#oi_rd_interest').val(rawData.rd || 0);
                                    $('#oi_dividend_interest').val(rawData.dividend || 0);
                                    $('#oi_gift').val(rawData.gift || 0);
                                    $('#oi_any_other').val(rawData.other || 0);
                                    calculateOtherIncome();
                                } else if (data.income_type === 'house_property') {
                                    $('#hp_house_type').val(rawData.type || 'self_occupied');
                                    $('#hp_rental_income').val(rawData.rental || 0);
                                    $('#hp_property_tax').val(rawData.tax || 0);
                                    $('#hp_interest').val(rawData.interest || 0);
                                    calculateHouseProperty();
                                } else if (data.income_type === 'capital_gains') {
                                    $('#cg_stcg_equity').val(rawData.stcg_equity || 0);
                                    $('#cg_stcg_other').val(rawData.stcg_other || 0);
                                    $('#cg_ltcg_equity').val(rawData.ltcg_equity || 0);
                                    $('#cg_ltcg_debt').val(rawData.ltcg_debt || 0);
                                    calculateCapitalGains();
                                }
                            } catch(e) { console.error("Could not parse raw data", e); }
                        }
                        
                        @can('modify-details-employee')
                            $('.td-hr-only').show();
                            $('#approved_amount').val(data.approved_amount);
                            $('#td_status').val(data.status);
                            $('#td_hr_remark').val(data.hr_remark);
                        @else
                            $('.td-hr-only').hide();
                        @endcan

                        $('#taxDeclarationForm :input').prop('disabled', true);
                        $('#taxDeclarationModal .close').prop('disabled', false);
                        $('#taxDeclarationSubmitBtn').hide();

                        $('#taxDeclarationModal').modal('show');
                    }
                }
            });
        });
        // Edit Previous Employer
        $(document).on('click', '.edit-prev-employer', function () {
            let id = $(this).data('id');
            $.ajax({
                url: "{{ url('staff/previous_employer_income') }}/{{$employee->id}}",
                type: "GET",
                success: function (response) {
                    let data = response.data.find(i => i.id == id);
                    if (data) {
                        $('#pe_id').val(data.id);
                        $('#pe_company_name').val(data.company_name);
                        $('#pe_start_date').val(data.start_date);
                        $('#pe_end_date').val(data.end_date);
                        $('#pe_gross_salary').val(data.gross_salary);
                        $('#pe_exemptions').val(data.exemptions);
                        $('#pe_deductions').val(data.deductions);
                        $('#pe_professional_tax').val(data.professional_tax);
                        $('#pe_tds_deducted').val(data.tds_deducted);
                        $('#pe_remarks').val(data.remarks);

                        @can('modify-details-employee')
                            $('.pe-hr-only').show();
                            $('#pe_status').val(data.status);
                            $('#pe_hr_remark').val(data.hr_remark);
                        @endcan

                        $('#prevEmployerModal').modal('show');
                    }
                }
            });
        });

        // Delete Previous Employer
        $(document).on('click', '.delete-prev-employer', function () {
            if (confirm("Are you sure you want to delete this previous employer entry?")) {
                let id = $(this).data('id');
                $.ajax({
                    url: "{{ url('staff/previous_employer_income/delete') }}/" + id,
                    type: "DELETE",
                    data: { _token: "{{ csrf_token() }}" },
                    success: function (response) {
                        if (response.success) {
                            loadPrevEmployerIncomes();
                        } else {
                            alert(response.error);
                        }
                    }
                });
            }
        });

        // Previous Employer JS Logic
        function loadPrevEmployerIncomes() {
            $.ajax({
                url: "{{ url('staff/previous_employer_income') }}/{{$employee->id}}",
                type: "GET",
                success: function (response) {
                    let data = response.data;
                    $('#prev_employer-table tbody').empty();

                    data.forEach(function (item) {
                        let actionBtns = '';
                        if (item.status === 'draft' || item.status === 'pending') {
                            actionBtns = `<button class="btn btn-sm btn-info edit-prev-employer" data-id="${item.id}"><i class="fa fa-edit"></i></button>
                                          <button class="btn btn-sm btn-danger delete-prev-employer" data-id="${item.id}"><i class="fa fa-trash"></i></button>`;
                        } else {
                            @can('modify-details-employee')
                                actionBtns = `<button class="btn btn-sm btn-info edit-prev-employer" data-id="${item.id}"><i class="fa fa-edit"></i></button>`;
                            @endcan
                        }

                        let docLink = item.document_path ? `<a href="/storage/tax_declarations/${item.document_path}" target="_blank">View</a>` : 'N/A';
                        let period = `${item.start_date} to ${item.end_date}`;

                        let row = `<tr>
                            <td>${item.company_name}</td>
                            <td>${period}</td>
                            <td>${item.gross_salary}</td>
                            <td>${item.exemptions}</td>
                            <td>${item.tds_deducted}</td>
                            <td>${item.status} <br><small>${item.hr_remark || ''}</small></td>
                            <td>${docLink}</td>
                            <td>${actionBtns}</td>
                        </tr>`;

                        $('#prev_employer-table tbody').append(row);
                    });
                }
            });
        }

        loadPrevEmployerIncomes();

        $('.add-prev-employer').on('click', function () {
            $('#prevEmployerForm')[0].reset();
            $('#pe_id').val('');
            $('.pe-hr-only').hide();
            $('#pe_end_date').removeAttr('min');
            $('#prevEmployerModal').modal('show');
        });

        $('#pe_start_date').on('change', function() {
            $('#pe_end_date').attr('min', $(this).val());
            if ($('#pe_end_date').val() && $('#pe_end_date').val() < $(this).val()) {
                $('#pe_end_date').val($(this).val());
            }
        });

        $('#prevEmployerForm').on('submit', function (e) {
            e.preventDefault();
            let id = $('#pe_id').val();
            let url = id ? "{{ url('staff/previous_employer_income/update') }}/" + id : "{{ url('staff/previous_employer_income') }}/{{$employee->id}}/store";
            let formData = new FormData(this);

            console.log("url", url);
            $.ajax({
                url: url,
                type: "POST",
                data: formData,
                contentType: false,
                processData: false,
                success: function (response) {
                    if (response.success) {
                        $('#prevEmployerModal').modal('hide');
                        loadPrevEmployerIncomes();
                    } else if (response.errors) {
                        alert(response.errors.join("\n"));
                    } else {
                        alert(response.error);
                    }
                }
            });
        });
    });
</script>