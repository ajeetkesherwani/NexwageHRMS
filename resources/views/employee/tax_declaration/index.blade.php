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
                    <div class="form-group">
                        <label>{{__('Income Subtype')}}</label>
                        <input type="text" name="income_subtype" id="income_subtype" class="form-control"
                            placeholder="e.g. FD Interest, Rental Income">
                    </div>
                    <div class="form-group">
                        <label>{{__('Declared Amount')}}</label>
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
                            <input type="date" name="start_date" id="pe_start_date" class="form-control" required>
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
                        let actionBtns = '';
                        if (item.status === 'draft' || item.status === 'pending') {
                            actionBtns = `<button class="btn btn-sm btn-info edit-tax-declaration" data-id="${item.id}"><i class="fa fa-edit"></i></button>
                                          <button class="btn btn-sm btn-danger delete-tax-declaration" data-id="${item.id}"><i class="fa fa-trash"></i></button>`;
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
            $('#tax_declaration_id').val('');
            $('#income_type').val(type);
            $('#taxDeclarationModal').modal('show');
        });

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
                        $('#tax_declaration_id').val(data.id);
                        $('#income_type').val(data.income_type);
                        $('#income_subtype').val(data.income_subtype);
                        $('#declared_amount').val(data.declared_amount);
                        $('#description').val(data.description);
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
            $('#prevEmployerModal').modal('show');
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