<div class="card">
    <div class="card-header border-bottom">
        <h4 class="card-title mb-0">{{ __('Old Tax Regime Declarations') }} <small class="text-muted">(FY
                {{ \Carbon\Carbon::now()->year }}-{{ \Carbon\Carbon::now()->addYear()->format('y') }})</small></h4>
    </div>

    @php
        $age = \Carbon\Carbon::parse($employee->date_of_birth)->age;
        $otherIncomes = $employee->taxDeclarations
            ? $employee->taxDeclarations->where('income_type', 'other_income')
            : collect();
        

        $savingsInterest = 0;
        $fdInterest = 0;
        $rdInterest = 0;

        foreach ($otherIncomes as $inc) {
            $details = is_string($inc->details) ? json_decode($inc->details, true) : [];
        
            if (is_array($details)) {
                $savingsInterest += (float) ($details['saving'] ?? 0);
                $fdInterest += (float) ($details['fd'] ?? 0);
                $rdInterest += (float) ($details['rd'] ?? 0);
            }
        }

        $tta_relief = $age < 60 ? min($savingsInterest, 10000) : 0;
        $ttb_relief = $age >= 60 ? min($savingsInterest + $fdInterest + $rdInterest, 50000) : 0;
    @endphp

    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <ul class="nav nav-tabs vertical" id="oldRegimeTab" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link bg-success text-white" id="old-overall-relief-tab" data-toggle="tab"
                            href="#Old_OverallRelief" role="tab" aria-controls="Old_OverallRelief"
                            aria-selected="false"><i class="fa fa-calculator"></i> Overall Relief Summary</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" id="old-hra-tab" data-toggle="tab" href="#Old_HRA" role="tab"
                            aria-controls="Old_HRA" aria-selected="true">HRA – Schedule II / Section 10(13A)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="old-80c-tab" data-toggle="tab" href="#Old_80C" role="tab"
                            aria-controls="Old_80C" aria-selected="false">Section 123 & 124(1) (was 80C & 80CCD(1))</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="old-80ccd1b-tab" data-toggle="tab" href="#Old_80CCD1B" role="tab"
                            aria-controls="Old_80CCD1B" aria-selected="false">Section 124(1B) – Extra NPS (was
                            80CCD(1B))</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="old-80ccd2-tab" data-toggle="tab" href="#Old_80CCD2" role="tab"
                            aria-controls="Old_80CCD2" aria-selected="false">Section 124(2) – Employer NPS (was
                            80CCD(2))</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="old-80d-tab" data-toggle="tab" href="#Old_80D" role="tab"
                            aria-controls="Old_80D" aria-selected="false">Section 126 (was 80D)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="old-80dd-tab" data-toggle="tab" href="#Old_80DD" role="tab"
                            aria-controls="Old_80DD" aria-selected="false">Section 127 (was 80DD)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="old-80ddb-tab" data-toggle="tab" href="#Old_80DDB" role="tab"
                            aria-controls="Old_80DDB" aria-selected="false">Section 128 (was 80DDB)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="old-80e-tab" data-toggle="tab" href="#Old_80E" role="tab"
                            aria-controls="Old_80E" aria-selected="false">Section 129 (was 80E)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="old-80tta-tab" data-toggle="tab" href="#Old_80TTA" role="tab"
                            aria-controls="Old_80TTA" aria-selected="false">Section 80TTA (Savings Interest)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="old-80ttb-tab" data-toggle="tab" href="#Old_80TTB" role="tab"
                            aria-controls="Old_80TTB" aria-selected="false">Section 80TTB – Senior Citizens (was
                            80TTB)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="old-24b-tab" data-toggle="tab" href="#Old_24B" role="tab"
                            aria-controls="Old_24B" aria-selected="false">Section 24(b) – Home Loan Interest</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="old-lta-tab" data-toggle="tab" href="#Old_LTA" role="tab"
                            aria-controls="Old_LTA" aria-selected="false">LTA – Leave Travel Allowance</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="old-standard-deduction-tab" data-toggle="tab"
                            href="#Old_StandardDeduction" role="tab" aria-controls="Old_StandardDeduction"
                            aria-selected="false">Standard Deduction</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="old-80g-tab" data-toggle="tab" href="#Old_80G" role="tab"
                            aria-controls="Old_80G" aria-selected="false">Section 133 (was 80G)</a>
                    </li>
                </ul>
            </div>
            <div class="col-md-9">
                <div class="tab-content" id="oldRegimeTabContent">

                    <!-- Overall Relief Summary -->
                    <div class="tab-pane fade" id="Old_OverallRelief" role="tabpanel"
                        aria-labelledby="old-overall-relief-tab">
                        <h4>{{ __('Overall Tax Relief Summary') }} <small class="text-muted">(Old Tax Regime)</small>
                        </h4>
                        <hr>
                        <div class="alert alert-info">
                            {{ __('This summary calculates your estimated tax relief based on your declared investments according to Old Regime limits.') }}
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="overall-relief-table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>{{ __('Section') }}</th>
                                        <th>{{ __('Declared Amount') }}</th>
                                        <th>{{ __('Limit / Cap') }}</th>
                                        <th>{{ __('Estimated Relief') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Populated via Javascript -->
                                </tbody>
                                <tfoot>
                                    <tr class="bg-light font-weight-bold">
                                        <td colspan="3" class="text-right">{{ __('Total Estimated Relief') }}</td>
                                        <td id="total_estimated_relief" class="text-success h5 mb-0">₹0.00</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- HRA -->
                    <div class="tab-pane fade show active" id="Old_HRA" role="tabpanel"
                        aria-labelledby="old-hra-tab">
                        <h4>HRA – Schedule II (Income Tax Act 2025) <small class="text-muted">/ Section 10(13A) [1961
                                Act]</small></h4>
                        <hr>
                        <div class="alert alert-warning">
                            <strong>⚡ Updated (2026):</strong> Metro city HRA exemption expanded. Bengaluru, Hyderabad,
                            Pune &
                            Ahmedabad now qualify for <strong>50% HRA</strong> (was 40%), matching Delhi, Mumbai,
                            Kolkata &
                            Chennai.
                        </div>

                        <div class="card card-body bg-light border-0 shadow-sm rounded mb-4">
                            <h5 class="text-primary"><i class="fa fa-info-circle"></i>
                                {{ __('HRA Exemption Rules (Section 10(13A))') }}</h5>
                            <p class="mb-2">
                                {{ __('Salaried individuals living in rented accommodations can claim HRA exemption under the Old Tax Regime. The exempted amount is calculated automatically as the minimum of the following three rules:') }}
                            </p>

                            <ul class="list-group list-group-flush bg-transparent">
                                <li class="list-group-item bg-transparent pl-0 py-2">
                                    <i class="fa fa-chevron-right text-info small mr-2"></i>
                                    <strong>{{ __('Rule 1:') }}</strong>
                                    {{ __('Actual House Rent Allowance (HRA) received from the employer.') }}
                                </li>
                                <li class="list-group-item bg-transparent pl-0 py-2">
                                    <i class="fa fa-chevron-right text-info small mr-2"></i>
                                    <strong>{{ __('Rule 2:') }}</strong>
                                    {{ __('Rent paid in excess of 10% of your Basic Salary (+ Dearness Allowance).') }}
                                </li>
                                <li class="list-group-item bg-transparent pl-0 py-2">
                                    <i class="fa fa-chevron-right text-info small mr-2"></i>
                                    <strong>{{ __('Rule 3:') }}</strong>
                                    {{ __('50% of Basic Salary (+ DA) for metro cities, or 40% for non-metro cities.') }}
                                </li>
                            </ul>
                        </div>

                        <div class="alert alert-info">
                            <i class="fa fa-cogs"></i> <strong>{{ __('Automatic Payroll Integration:') }}</strong>
                            {{ __('Your rent declarations and HRA exemptions are calculated dynamically in your monthly payslips. Ensure that rent receipts and PAN details of the landlord (if rent exceeds ₹1,00,000 annually) are submitted.') }}
                        </div>
                    </div>

                    <!-- 80C & 80CCD(1) → Section 123 & 124(1) -->
                    <div class="tab-pane fade" id="Old_80C" role="tabpanel" aria-labelledby="old-80c-tab">
                        <h4>Section 123 & 124(1) – Income Tax Act 2025 <small class="text-muted">(was Section 80C,
                                80CCC, 80CCD(1) – 1961
                                Act)</small></h4>
                        <hr>
                        <div class="alert alert-info mb-2">
                            <strong>Section 123:</strong> Investment deductions (PPF, ELSS, LIC, EPF, SSY, tuition fees,
                            home loan principal, etc.).<br>
                            <strong>Section 124(1):</strong> Employee contribution to NPS. All NPS deductions are now
                            consolidated under Section 124.<br>
                            Combined Limit: <strong>₹1,50,000</strong>. The single declaration of Section 123 (80C)
                            records and the sum of multiple declared Section 124(1) (80CCD(1)) records are capped at a
                            combined value of ₹1,50,000.
                        </div>

                        <div class="alert alert-secondary">
                            {{ __('Combined Section 123 + 124(1) Declared') }}: <strong
                                id="combined_80c_total">0</strong> / ₹1,50,000
                            <div class="progress mt-1" style="height:8px;">
                                <div id="combined_80c_progress" class="progress-bar" role="progressbar"
                                    style="width:0%"></div>
                            </div>
                        </div>

                        <h5 class="mt-3">{{ __('Section 123 (80C) Investments') }}</h5>
                        <div class="mb-2">
                            @if (auth()->user()->can('store-details-employee') || auth()->user()->id == $employee->id)
                                <button class="btn btn-primary btn-sm" id="add80cBtn">
                                    <i class="fa fa-plus"></i> {{ __('Add Investment') }}
                                </button>
                            @endif
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="section80c-table">
                                <thead>
                                    <tr>
                                        <th>{{ __('Description') }}</th>
                                        <th>{{ __('Document Number') }}</th>
                                        <th>{{ __('Amount') }}</th>
                                        <th>{{ __('Attachment') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>

                        <hr>
                        <h5>{{ __('Section 124(1) – Employee NPS Contribution') }} <small
                                class="text-muted">({{ __('was 80CCD(1)') }})</small></h5>
                        <form id="ccd1Form" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="id" id="ccd1_id">
                            <input type="hidden" name="section" value="80CCD1">
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>{{ __('PRAN Number') }}</label>
                                    <input type="text" name="pran_number" id="ccd1_pran_number"
                                        class="form-control" required>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Amount') }}</label>
                                    <input type="number" step="0.01" name="amount" id="ccd1_amount"
                                        class="form-control" required>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Attachment') }}</label>
                                    <input type="file" name="attachment" id="ccd1_attachment"
                                        class="form-control">
                                    <div id="ccd1_attachment_link" class="mt-1 small"></div>
                                </div>
                            </div>
                            <div id="ccd1_status_badge" class="mb-2"></div>

                            @can('modify-details-employee')
                                <div class="row ccd1-hr-only mt-2" style="display:none;">
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Approved Amount') }}</label>
                                        <input type="number" step="0.01" name="approved_amount"
                                            id="ccd1_approved_amount" class="form-control">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Status') }}</label>
                                        <select name="status" id="ccd1_status" class="form-control">
                                            <option value="draft">Draft</option>
                                            <option value="pending">Pending</option>
                                            <option value="approved">Approved</option>
                                            <option value="rejected">Rejected</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('HR Remark') }}</label>
                                        <input type="text" name="hr_remark" id="ccd1_hr_remark" class="form-control">
                                    </div>
                                </div>
                            @endcan

                            <button type="submit" class="btn btn-primary btn-sm"
                                id="ccd1SubmitBtn">{{ __('Save') }}</button>
                        </form>

                        <div class="table-responsive mt-3">
                            <table class="table table-bordered table-striped" id="ccd1-table" style="display:none;">
                                <thead>
                                    <tr>
                                        <th>{{ __('PRAN Number') }}</th>
                                        <th>{{ __('Amount') }}</th>
                                        <th>{{ __('Approved Amount') }}</th>
                                        <th>{{ __('Attachment') }}</th>
                                        <th>{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 80CCD(1B) → Section 124(1B) -->
                    <div class="tab-pane fade" id="Old_80CCD1B" role="tabpanel" aria-labelledby="old-80ccd1b-tab">
                        <h4>Section 124(1B) – Income Tax Act 2025 <small class="text-muted">(was Section 80CCD(1B) –
                                1961
                                Act)</small></h4>
                        <hr>
                        <div class="alert alert-info">Extra NPS deduction over and above Section 123 limit. The maximum
                            limit value is <strong>₹50,000</strong>.</div>

                        <form id="ccd1bForm" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="id" id="ccd1b_id">
                            <input type="hidden" name="section" value="80CCD1B">
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>{{ __('PRAN Number') }}</label>
                                    <input type="text" name="pran_number" id="ccd1b_pran_number"
                                        class="form-control" required>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Amount') }} <small
                                            class="text-muted">({{ __('max ₹50,000') }})</small></label>
                                    <input type="number" step="0.01" max="50000" name="amount"
                                        id="ccd1b_amount" class="form-control" required>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Attachment') }}</label>
                                    <input type="file" name="attachment" id="ccd1b_attachment"
                                        class="form-control">
                                    <div id="ccd1b_attachment_link" class="mt-1 small"></div>
                                </div>
                            </div>
                            <div id="ccd1b_status_badge" class="mb-2"></div>

                            @can('modify-details-employee')
                                <div class="row ccd1b-hr-only mt-2" style="display:none;">
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Approved Amount') }}</label>
                                        <input type="number" step="0.01" name="approved_amount"
                                            id="ccd1b_approved_amount" class="form-control">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Status') }}</label>
                                        <select name="status" id="ccd1b_status" class="form-control">
                                            <option value="draft">Draft</option>
                                            <option value="pending">Pending</option>
                                            <option value="approved">Approved</option>
                                            <option value="rejected">Rejected</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('HR Remark') }}</label>
                                        <input type="text" name="hr_remark" id="ccd1b_hr_remark"
                                            class="form-control">
                                    </div>
                                </div>
                            @endcan

                            <button type="submit" class="btn btn-primary btn-sm"
                                id="ccd1bSubmitBtn">{{ __('Save') }}</button>
                        </form>

                        <div class="table-responsive mt-3">
                            <table class="table table-bordered table-striped" id="ccd1b-table" style="display:none;">
                                <thead>
                                    <tr>
                                        <th>{{ __('PRAN Number') }}</th>
                                        <th>{{ __('Amount') }}</th>
                                        <th>{{ __('Approved Amount') }}</th>
                                        <th>{{ __('Attachment') }}</th>
                                        <th>{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 80CCD(2) → Section 124(2) -->
                    <div class="tab-pane fade" id="Old_80CCD2" role="tabpanel" aria-labelledby="old-80ccd2-tab">
                        <h4>Section 124(2) – Income Tax Act 2025 <small class="text-muted">(was Section 80CCD(2) – 1961
                                Act)</small></h4>
                        <hr>
                        <div class="alert alert-info mb-2">Employer contribution to NPS. Available in <strong>both
                                regimes</strong>.
                            There are no limits; all declared amounts are accessible.</div>

                        <form id="ccd2Form" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="id" id="ccd2_id">
                            <input type="hidden" name="section" value="80CCD2">
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>{{ __('PRAN Number') }}</label>
                                    <input type="text" name="pran_number" id="ccd2_pran_number"
                                        class="form-control" required>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Amount') }}</label>
                                    <input type="number" step="0.01" name="amount" id="ccd2_amount"
                                        class="form-control" required>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Attachment') }}</label>
                                    <input type="file" name="attachment" id="ccd2_attachment"
                                        class="form-control">
                                    <div id="ccd2_attachment_link" class="mt-1 small"></div>
                                </div>
                            </div>
                            <div id="ccd2_status_badge" class="mb-2"></div>

                            @can('modify-details-employee')
                                <div class="row ccd2-hr-only mt-2" style="display:none;">
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Approved Amount') }}</label>
                                        <input type="number" step="0.01" name="approved_amount"
                                            id="ccd2_approved_amount" class="form-control">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Status') }}</label>
                                        <select name="status" id="ccd2_status" class="form-control">
                                            <option value="draft">Draft</option>
                                            <option value="pending">Pending</option>
                                            <option value="approved">Approved</option>
                                            <option value="rejected">Rejected</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('HR Remark') }}</label>
                                        <input type="text" name="hr_remark" id="ccd2_hr_remark" class="form-control">
                                    </div>
                                </div>
                            @endcan

                            <button type="submit" class="btn btn-primary btn-sm"
                                id="ccd2SubmitBtn">{{ __('Save') }}</button>
                        </form>

                        <div class="table-responsive mt-3">
                            <table class="table table-bordered table-striped" id="ccd2-table" style="display:none;">
                                <thead>
                                    <tr>
                                        <th>{{ __('PRAN Number') }}</th>
                                        <th>{{ __('Amount') }}</th>
                                        <th>{{ __('Approved Amount') }}</th>
                                        <th>{{ __('Attachment') }}</th>
                                        <th>{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 80D → Section 126 -->
                    <div class="tab-pane fade" id="Old_80D" role="tabpanel" aria-labelledby="old-80d-tab">
                        <h4>Section 126 – Income Tax Act 2025 <small class="text-muted">(was Section 80D – 1961
                                Act)</small>
                        </h4>
                        <hr>
                        <div class="alert alert-info">Health insurance premiums. Limit: <strong>₹25,000</strong>
                            (self/family) +
                            up to <strong>₹50,000</strong> for senior citizen parents. Unchanged.</div>

                        <div class="mb-2">
                            @if (auth()->user()->can('store-details-employee') || auth()->user()->id == $employee->id)
                                <button class="btn btn-primary btn-sm" id="add80dBtn">
                                    <i class="fa fa-plus"></i> {{ __('Add Health Insurance Policy') }}
                                </button>
                            @endif
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="section80d-table">
                                <thead>
                                    <tr>
                                        <th>{{ __('Name of the Insurer') }}</th>
                                        <th>{{ __('Policy Number') }}</th>
                                        <th>{{ __('Health Insurance Amount') }}</th>
                                        <th>{{ __('Attachment') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 80DD → Section 127 -->
                    <div class="tab-pane fade" id="Old_80DD" role="tabpanel" aria-labelledby="old-80dd-tab">
                        <h4>Section 127 – Income Tax Act 2025 <small class="text-muted">(was Section 80DD – 1961
                                Act)</small>
                        </h4>
                        <hr>
                        <div class="alert alert-info">Disabled dependent maintenance/medical care. Flat deduction:
                            <strong>₹75,000</strong> (normal disability) or <strong>₹1,25,000</strong> (severe
                            disability).
                        </div>

                        <form id="ddForm" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="id" id="dd_id">
                            <input type="hidden" name="section" value="80DD">
                            <input type="hidden" name="amount" id="dd_amount">

                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>{{ __('Nature of Disability') }}</label>
                                    <select name="nature_of_disability" id="dd_nature_of_disability"
                                        class="form-control" required>
                                        <option value="normal">{{ __('Normal Disability (₹75,000)') }}</option>
                                        <option value="severe">{{ __('Severe Disability (₹1,25,000)') }}</option>
                                    </select>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>{{ __('Type of Disability') }}</label>
                                    <select name="type_of_disability" id="dd_type_of_disability" class="form-control"
                                        required>
                                        <option value="">{{ __('Select Type of Disability') }}</option>
                                        <option value="low_vision">{{ __('Low vision') }}</option>
                                        <option value="leprosy_cured">{{ __('Leprosy cured') }}</option>
                                        <option value="hearing_impairment">{{ __('Hearing impairment') }}</option>
                                        <option value="locomotor_disability">{{ __('Locomotor disability') }}</option>
                                        <option value="mental_retardation">{{ __('Mental retardation') }}</option>
                                        <option value="mental_illness">{{ __('Mental illness') }}</option>
                                        <option value="autism">{{ __('Autism') }}</option>
                                        <option value="cerebral_palsy">{{ __('Cerebral palsy') }}</option>
                                        <option value="multiple_disability">{{ __('Multiple disability') }}</option>
                                    </select>
                                </div>
                            </div>

                            <h6>{{ __('Dependent Details') }}</h6>
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Dependent Type') }}</label>
                                    <select name="dependent_type" id="dd_dependent_type" class="form-control"
                                        required>
                                        <option value="spouse">{{ __('Spouse') }}</option>
                                        <option value="child">{{ __('Child') }}</option>
                                        <option value="parent">{{ __('Parent') }}</option>
                                        <option value="sibling">{{ __('Sibling') }}</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Dependent PAN') }}</label>
                                    <input type="text" name="dependent_pan" id="dd_dependent_pan"
                                        class="form-control">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Dependent Aadhar') }}</label>
                                    <input type="text" name="dependent_aadhar" id="dd_dependent_aadhar"
                                        class="form-control">
                                </div>
                            </div>

                            <h6>{{ __('Form 10-IA Details') }}</h6>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>{{ __('Date of Filing') }}</label>
                                    <input type="date" name="form_10ia_date" id="dd_form_10ia_date"
                                        class="form-control">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>{{ __('Acknowledgement Number') }}</label>
                                    <input type="text" name="form_10ia_ack_no" id="dd_form_10ia_ack_no"
                                        class="form-control">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>{{ __('UDID Number') }}</label>
                                    <input type="text" name="udid_number" id="dd_udid_number"
                                        class="form-control">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>{{ __('Form as per Rule (Attachment)') }}</label>
                                    <input type="file" name="attachment" id="dd_attachment" class="form-control">
                                    <div id="dd_attachment_link" class="mt-1 small"></div>
                                </div>
                            </div>
                            <div id="dd_status_badge" class="mb-2"></div>

                            @can('modify-details-employee')
                                <div class="row dd-hr-only mt-2" style="display:none;">
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Approved Amount') }}</label>
                                        <input type="number" step="0.01" name="approved_amount"
                                            id="dd_approved_amount" class="form-control">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Status') }}</label>
                                        <select name="status" id="dd_status" class="form-control">
                                            <option value="draft">Draft</option>
                                            <option value="pending">Pending</option>
                                            <option value="approved">Approved</option>
                                            <option value="rejected">Rejected</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('HR Remark') }}</label>
                                        <input type="text" name="hr_remark" id="dd_hr_remark" class="form-control">
                                    </div>
                                </div>
                            @endcan

                            <button type="submit" class="btn btn-primary btn-sm"
                                id="ddSubmitBtn">{{ __('Save') }}</button>
                        </form>
                    </div>

                    <!-- 80DDB → Section 128 -->
                    <div class="tab-pane fade" id="Old_80DDB" role="tabpanel" aria-labelledby="old-80ddb-tab">
                        <h4>Section 128 – Income Tax Act 2025 <small class="text-muted">(was Section 80DDB – 1961
                                Act)</small>
                        </h4>
                        <hr>
                        <div class="alert alert-info">Treatment of specified diseases (cancer, dementia, etc.). Limit:
                            <strong>₹40,000</strong> (or ₹1,00,000 for senior citizens).
                        </div>

                        <form id="ddbForm" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="id" id="ddb_id">
                            <input type="hidden" name="section" value="80DDB">
                            <input type="hidden" name="is_senior_citizen" id="ddb_is_senior_citizen"
                                value="0">
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>{{ __('User Type') }}</label>
                                    <select name="user_type" id="ddb_user_type" class="form-control" required>
                                        <option value="self">{{ __('Self') }}</option>
                                        <option value="dependent">{{ __('Dependent') }}</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Name of Specified Disease') }}</label>
                                    <select name="disease_name" id="ddb_disease_name" class="form-control" required>
                                        <option value="dementia">{{ __('Dementia') }}</option>
                                        <option value="dystonia_musculorum_deformans">
                                            {{ __('Dystonia Musculorum Deformans') }}</option>
                                        <option value="motor_neuron_disease">{{ __('Motor Neuron Disease') }}
                                        </option>
                                        <option value="ataxia">{{ __('Ataxia') }}</option>
                                        <option value="chorea">{{ __('Chorea') }}</option>
                                        <option value="hemiballismus">{{ __('Hemiballismus') }}</option>
                                        <option value="aphasia">{{ __('Aphasia') }}</option>
                                        <option value="parkinsons_disease">{{ __("Parkinson's Disease") }}</option>
                                        <option value="malignant_cancers">{{ __('Malignant Cancers') }}</option>
                                        <option value="aids">
                                            {{ __('Full Blown Acquired Immuno-Deficiency Syndrome (AIDS)') }}</option>
                                        <option value="chronic_renal_failure">{{ __('Chronic Renal Failure') }}
                                        </option>
                                        <option value="hematological_disorders">{{ __('Hematological Disorders') }}
                                        </option>
                                        <option value="hemophilia">{{ __('Hemophilia') }}</option>
                                        <option value="thalassaemia">{{ __('Thalassaemia') }}</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Amount') }}</label>
                                    <input type="number" step="0.01" name="amount" id="ddb_amount"
                                        class="form-control" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 form-group mt-4">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="s80ddb_is_senior_ui"
                                            value="1">
                                        <label class="form-check-label"
                                            for="s80ddb_is_senior_ui">{{ __('Is Senior Citizen (Above 60 years)?') }}
                                            <br><small
                                                class="text-muted">{{ __('If checked, limit capped at ₹1,00,000; otherwise ₹40,000') }}</small></label>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>{{ __('Attachment') }}</label>
                                    <input type="file" name="attachment" id="ddb_attachment"
                                        class="form-control">
                                    <div id="ddb_attachment_link" class="mt-1 small"></div>
                                </div>
                            </div>
                            <div id="ddb_status_badge" class="mb-2"></div>

                            @can('modify-details-employee')
                                <div class="row ddb-hr-only mt-2" style="display:none;">
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Approved Amount') }}</label>
                                        <input type="number" step="0.01" name="approved_amount"
                                            id="ddb_approved_amount" class="form-control">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Status') }}</label>
                                        <select name="status" id="ddb_status" class="form-control">
                                            <option value="draft">Draft</option>
                                            <option value="pending">Pending</option>
                                            <option value="approved">Approved</option>
                                            <option value="rejected">Rejected</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('HR Remark') }}</label>
                                        <input type="text" name="hr_remark" id="ddb_hr_remark" class="form-control">
                                    </div>
                                </div>
                            @endcan

                            <button type="submit" class="btn btn-primary btn-sm"
                                id="ddbSubmitBtn">{{ __('Save') }}</button>
                        </form>
                    </div>

                    <!-- 80E → Section 129 -->
                    <div class="tab-pane fade" id="Old_80E" role="tabpanel" aria-labelledby="old-80e-tab">
                        <h4>Section 129 – Income Tax Act 2025 <small class="text-muted">(was Section 80E – 1961
                                Act)</small>
                        </h4>
                        <hr>
                        <div class="alert alert-info">Education loan interest. <strong>No upper limit</strong>.
                            Available for 8
                            years or until interest is fully repaid.</div>

                        <div class="mb-2">
                            @if (auth()->user()->can('store-details-employee') || auth()->user()->id == $employee->id)
                                <button class="btn btn-primary btn-sm" id="add80eBtn">
                                    <i class="fa fa-plus"></i> {{ __('Add Education Loan') }}
                                </button>
                            @endif
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="section80e-table">
                                <thead>
                                    <tr>
                                        <th>{{ __('Loan Taken From') }}</th>
                                        <th>{{ __('Name of the bank / Institution / Person') }}</th>
                                        <th>{{ __('Loan Account Number') }}</th>
                                        <th>{{ __('Date of sanction of loan') }}</th>
                                        <th>{{ __('Total amount of loan') }}</th>
                                        <th>{{ __('Loan outstanding as on last date of FY') }}</th>
                                        <th>{{ __('Interest') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>


                    <!-- 80G → Section 133 -->
                    <div class="tab-pane fade" id="Old_80G" role="tabpanel" aria-labelledby="old-80g-tab">
                        <h4>Section 133 – Income Tax Act 2025 <small class="text-muted">(was Section 80G – 1961
                                Act)</small>
                        </h4>
                        <hr>
                        <div class="alert alert-info">Donations to approved charities/funds. 50% or 100% deduction
                            depending on
                            the fund. Cash limit capped at <strong>₹2,000</strong> per donation.</div>

                        @php
                            $donationCategories = [
                                '80G100' => [
                                    'label' => __('1st: 80G (100%) - No Qualifying Limit'),
                                    'table' => 'section80g100-table',
                                ],
                                '80G50' => [
                                    'label' => __('2nd: 80G (50%) - No Qualifying Limit'),
                                    'table' => 'section80g50-table',
                                ],
                                '80G50OTHER' => [
                                    'label' => __('3rd: 80G (50% with Limit) - Subject to 10% AGI Cap'),
                                    'table' => 'section80g50other-table',
                                ],
                                '80G100OTHER' => [
                                    'label' => __('4th: 80G (100% with Limit) - Subject to 10% AGI Cap'),
                                    'table' => 'section80g100other-table',
                                ],
                            ];
                        @endphp

                        @foreach ($donationCategories as $sectionKey => $category)
                            <h5 class="mt-3">{{ $category['label'] }}</h5>
                            <div class="mb-2">
                                @if (auth()->user()->can('store-details-employee') || auth()->user()->id == $employee->id)
                                    <button class="btn btn-primary btn-sm add-80g"
                                        data-section="{{ $sectionKey }}">
                                        <i class="fa fa-plus"></i> {{ __('Add Donation') }}
                                    </button>
                                @endif
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" id="{{ $category['table'] }}">
                                    <thead>
                                        <tr>
                                            <th>{{ __('Name of Donee') }}</th>
                                            <th>{{ __('Address Detail') }}</th>
                                            <th>{{ __('Total Donation (Cash + Other)') }}</th>
                                            <th>{{ __('Computed Relief') }}</th>
                                            <th>{{ __('Status') }}</th>
                                            <th>{{ __('Action') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        @endforeach

                        <div class="alert alert-warning mt-3">
                            <i class="fa fa-info-circle"></i> <strong>{{ __('Important Limit Note:') }}</strong>
                            {{ __('For the 3rd and 4th options (80G with Limit), the total computed relief is subject to a maximum cap of 10% of your Adjusted Gross Income (AGI). The exact limit enforcement will be calculated automatically by the payroll engine.') }}
                        </div>
                    </div>

                    <!-- 80TTA -->
                    <div class="tab-pane fade" id="Old_80TTA" role="tabpanel" aria-labelledby="old-80tta-tab">
                        <h4>Section 80TTA – Savings Account Interest <small class="text-muted">(1961 Act reference
                                retained for
                                FY 2025-26 filing)</small></h4>
                        <hr>
                        <div class="card card-body bg-light border-0 shadow-sm rounded mb-3">
                            <h5 class="text-primary font-weight-bold"><i class="fa fa-info-circle"></i>
                                {{ __('Section 80TTA Rules & Eligibility') }}</h5>
                            <ul class="list-group list-group-flush bg-transparent">
                                <li class="list-group-item bg-transparent pl-0 py-2">
                                    <i class="fa fa-check text-success mr-2"></i>
                                    <strong>{{ __('Regime Exclusivity:') }}</strong>
                                    {{ __('Deduction is available only under the Old Tax Regime. It cannot be claimed in the New Tax Regime.') }}
                                </li>
                                <li class="list-group-item bg-transparent pl-0 py-2">
                                    <i class="fa fa-check text-success mr-2"></i>
                                    <strong>{{ __('Max Limit:') }}</strong>
                                    {{ __('Deduction limit is capped at ₹10,000 per financial year.') }}
                                </li>
                                <li class="list-group-item bg-transparent pl-0 py-2">
                                    <i class="fa fa-check text-success mr-2"></i>
                                    <strong>{{ __('Eligible Income:') }}</strong>
                                    {{ __('Applies to interest earned on savings bank accounts only (with commercial banks, co-operative banks, or post office).') }}
                                </li>
                                <li class="list-group-item bg-transparent pl-0 py-2">
                                    <i class="fa fa-times text-danger mr-2"></i>
                                    <strong>{{ __('Non-Eligible Income:') }}</strong>
                                    {{ __('Interest earned on Fixed Deposits (FDs), Recurring Deposits (RDs), or corporate bonds is not eligible.') }}
                                </li>
                                <li class="list-group-item bg-transparent pl-0 py-2">
                                    <i class="fa fa-user text-info mr-2"></i> <strong>{{ __('Age Limit:') }}</strong>
                                    {{ __('Applicable for individuals below 60 years of age. Senior citizens are eligible for the higher benefits of Section 80TTB.') }}
                                </li>
                            </ul>
                        </div>
                        <div class="alert alert-info">
                            <i class="fa fa-cogs"></i> <strong>{{ __('Note:') }}</strong>
                            {{ __('This deduction is automatically calculated based on the savings bank interest declarations added in your tax computation.') }}
                        </div>

                        @if ($age < 60)
                            <div class="card shadow-sm border-0 mt-3">
                                <div class="card-body text-center bg-white rounded">
                                    <h5 class="text-secondary">{{ __('Your Computed 80TTA Relief') }}</h5>
                                    <h2 class="text-success font-weight-bold">₹{{ number_format($tta_relief, 2) }}
                                    </h2>
                                    <small
                                        class="text-muted">{{ __('Based on ₹:amount Savings Interest declared', ['amount' => number_format($savingsInterest, 2)]) }}</small>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-warning mt-3">
                                <i class="fa fa-exclamation-triangle"></i>
                                {{ __('Since your age is 60 or above, you are eligible for Section 80TTB instead of 80TTA.') }}
                            </div>
                        @endif
                    </div>

                    <!-- 80TTB — Senior Citizens' Interest -->
                    <div class="tab-pane fade" id="Old_80TTB" role="tabpanel" aria-labelledby="old-80ttb-tab">
                        <h4>Section 80TTB – Senior Citizens' Interest Income</h4>
                        <hr>
                        <div class="card card-body bg-light border-0 shadow-sm rounded mb-3">
                            <h5 class="text-primary font-weight-bold"><i class="fa fa-info-circle"></i>
                                {{ __('Section 80TTB Rules & Eligibility') }}</h5>
                            <ul class="list-group list-group-flush bg-transparent">
                                <li class="list-group-item bg-transparent pl-0 py-2">
                                    <i class="fa fa-check text-success mr-2"></i>
                                    <strong>{{ __('Regime Exclusivity:') }}</strong>
                                    {{ __('Deduction is available only under the Old Tax Regime.') }}
                                </li>
                                <li class="list-group-item bg-transparent pl-0 py-2">
                                    <i class="fa fa-check text-success mr-2"></i>
                                    <strong>{{ __('Max Limit:') }}</strong>
                                    {{ __('Deduction limit is capped at ₹50,000 per financial year.') }}
                                </li>
                                <li class="list-group-item bg-transparent pl-0 py-2">
                                    <i class="fa fa-check text-success mr-2"></i>
                                    <strong>{{ __('Eligible Income:') }}</strong>
                                    {{ __('Applies to interest earned on all kinds of deposits including Savings Accounts, Fixed Deposits (FDs), and Recurring Deposits (RDs).') }}
                                </li>
                                <li class="list-group-item bg-transparent pl-0 py-2">
                                    <i class="fa fa-user text-info mr-2"></i> <strong>{{ __('Age Limit:') }}</strong>
                                    {{ __('Applicable for resident senior citizens (aged 60 years or older at any time during the financial year).') }}
                                </li>
                                <li class="list-group-item bg-transparent pl-0 py-2">
                                    <i class="fa fa-info-circle text-warning mr-2"></i>
                                    <strong>{{ __('Note:') }}</strong>
                                    {{ __('Senior citizens claiming deduction under Section 80TTB cannot claim deduction under Section 80TTA.') }}
                                </li>
                            </ul>
                        </div>
                        <div class="alert alert-info">
                            <i class="fa fa-cogs"></i> <strong>{{ __('Note:') }}</strong>
                            {{ __('This deduction is automatically calculated based on your declared interest incomes.') }}
                        </div>

                        @if ($age >= 60)
                            <div class="card shadow-sm border-0 mt-3">
                                <div class="card-body text-center bg-white rounded">
                                    <h5 class="text-secondary">{{ __('Your Computed 80TTB Relief') }}</h5>
                                    <h2 class="text-success font-weight-bold">₹{{ number_format($ttb_relief, 2) }}
                                    </h2>
                                    <small
                                        class="text-muted">{{ __('Based on ₹:amount total eligible interest declared (Savings: ₹:sav, FD: ₹:fd, RD: ₹:rd)', ['amount' => number_format($savingsInterest + $fdInterest + $rdInterest, 2), 'sav' => number_format($savingsInterest, 2), 'fd' => number_format($fdInterest, 2), 'rd' => number_format($rdInterest, 2)]) }}</small>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-warning mt-3">
                                <i class="fa fa-exclamation-triangle"></i>
                                {{ __('Since your age is below 60, you are not eligible for Section 80TTB. Please refer to Section 80TTA.') }}
                            </div>
                        @endif
                    </div>

                    <!-- 24(b) -->
                    <div class="tab-pane fade" id="Old_24B" role="tabpanel" aria-labelledby="old-24b-tab">
                        <h4>Section 24(b) – Home Loan Interest <small class="text-muted">(1961 Act / equivalent in IT
                                Act 2025)</small></h4>
                        <hr>
                        <div class="alert alert-info">Home loan interest deduction. Up to <strong>₹2 lakh</strong> per
                            year for self-occupied property. Unchanged. Let-out property: actual interest (no cap).
                        </div>

                        <form id="hlForm" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="id" id="hl_id">
                            <input type="hidden" name="section" value="24B">

                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Property Type') }}</label>
                                    <select name="description" id="hl_description" class="form-control" required>
                                        <option value="">{{ __('Select Property Type') }}</option>
                                        <option value="self_occupied">{{ __('Self Occupied (Max ₹2 Lakh)') }}
                                        </option>
                                        <option value="let_out">{{ __('Let Out (No Limit)') }}</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Loan Taken From') }}</label>
                                    <select name="user_type" id="hl_user_type" class="form-control" required>
                                        <option value="">{{ __('Select Loan Provider Type') }}</option>
                                        <option value="bank">{{ __('Bank') }}</option>
                                        <option value="institution">{{ __('Institution') }}</option>
                                        <option value="person">{{ __('Person') }}</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Name of Bank/Institution/Person') }}</label>
                                    <input type="text" name="loan_from" id="hl_loan_from" class="form-control"
                                        required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-3 form-group">
                                    <label>{{ __('Loan Account Number') }}</label>
                                    <input type="text" name="loan_account_no" id="hl_loan_account_no"
                                        class="form-control" required>
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>{{ __('Date of Sanction of Loan') }}</label>
                                    <input type="date" name="loan_date" id="hl_loan_date" class="form-control"
                                        required>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Total Sanction of Loan Amount') }}</label>
                                    <input type="number" step="0.01" name="total_loan_amount"
                                        id="hl_total_loan_amount" class="form-control" required>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Loan Outstanding (As on last date of FY)') }}</label>
                                    <input type="number" step="0.01" name="loan_outstanding_amount"
                                        id="hl_loan_outstanding_amount" class="form-control" required>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Interest on Borrowed Capital u/s 24(b)') }}</label>
                                    <input type="number" step="0.01" name="amount" id="hl_amount"
                                        class="form-control" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>{{ __('Attachment') }}</label>
                                    <input type="file" name="attachment" id="hl_attachment" class="form-control">
                                    <div id="hl_attachment_link" class="mt-1 small"></div>
                                </div>
                            </div>

                            <div id="hl_status_badge" class="mb-2"></div>

                            @can('modify-details-employee')
                                <div class="row hl-hr-only mt-2" style="display:none;">
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Approved Amount') }}</label>
                                        <input type="number" step="0.01" name="approved_amount"
                                            id="hl_approved_amount" class="form-control">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Status') }}</label>
                                        <select name="status" id="hl_status" class="form-control">
                                            <option value="draft">Draft</option>
                                            <option value="pending">Pending</option>
                                            <option value="approved">Approved</option>
                                            <option value="rejected">Rejected</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('HR Remark') }}</label>
                                        <input type="text" name="hr_remark" id="hl_hr_remark" class="form-control">
                                    </div>
                                </div>
                            @endcan

                            <button type="submit" class="btn btn-primary btn-sm"
                                id="hlSubmitBtn">{{ __('Save') }}</button>
                        </form>

                        <div class="table-responsive mt-3">
                            <table class="table table-bordered table-striped" id="hl-table" style="display:none;">
                                <thead>
                                    <tr>
                                        <th>{{ __('Sr. No.') }}</th>
                                        <th>{{ __('Loan Provider') }}</th>
                                        <th>{{ __('Account No.') }}</th>
                                        <th>{{ __('Sanction Date') }}</th>
                                        <th>{{ __('Outstanding') }}</th>
                                        <th>{{ __('Interest') }}</th>
                                        <th>{{ __('Approved') }}</th>
                                        <th>{{ __('Attachment') }}</th>
                                        <th>{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- LTA -->
                    <div class="tab-pane fade" id="Old_LTA" role="tabpanel" aria-labelledby="old-lta-tab">
                        <h4>LTA – Leave Travel Allowance <small class="text-muted">(Schedule II, Income Tax Act
                                2025)</small></h4>
                        <hr>
                        <div class="alert alert-info">Travel exemption for domestic trips within salary structure.
                            Claimable twice in a block of 4 years. Old regime only.</div>

                        <form id="ltaForm" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="id" id="lta_id">
                            <input type="hidden" name="section" value="LTA">

                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>{{ __('Amount received in excess to list class A.C fair by the shortest route is taxable perquisities. Amount received in excess of the limit.') }}</label>
                                    <input type="number" step="0.01" name="lta_excess_fair_amount"
                                        id="lta_lta_excess_fair_amount" class="form-control" value="0.00">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>{{ __('If LTC has been availlied more than twice in a block of four calander year, the excuss travel assistance is taxable as a perquisities. Amount in excess of the limit.') }}</label>
                                    <input type="number" step="0.01" name="lta_excess_frequency_amount"
                                        id="lta_lta_excess_frequency_amount" class="form-control" value="0.00">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>{{ __('Expences recovered from employee') }}</label>
                                    <input type="number" step="0.01" name="lta_recovered_amount"
                                        id="lta_lta_recovered_amount" class="form-control" value="0.00">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>{{ __('Travel concession/assistance received. Exempt Amount(Return purpose) Feed only if 115BAC(New provision) not applicable') }}</label>
                                    <input type="number" step="0.01" name="lta_exempt_amount"
                                        id="lta_lta_exempt_amount" class="form-control" value="0.00">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>{{ __('Attachment') }}</label>
                                    <input type="file" name="attachment" id="lta_attachment"
                                        class="form-control">
                                    <div id="lta_attachment_link" class="mt-1 small"></div>
                                </div>
                            </div>

                            <div id="lta_status_badge" class="mb-2"></div>

                            @can('modify-details-employee')
                                <div class="row lta-hr-only mt-2" style="display:none;">
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Approved Amount') }}</label>
                                        <input type="number" step="0.01" name="approved_amount"
                                            id="lta_approved_amount" class="form-control">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Status') }}</label>
                                        <select name="status" id="lta_status" class="form-control">
                                            <option value="draft">Draft</option>
                                            <option value="pending">Pending</option>
                                            <option value="approved">Approved</option>
                                            <option value="rejected">Rejected</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('HR Remark') }}</label>
                                        <input type="text" name="hr_remark" id="lta_hr_remark" class="form-control">
                                    </div>
                                </div>
                            @endcan

                            <button type="submit" class="btn btn-primary btn-sm"
                                id="ltaSubmitBtn">{{ __('Save') }}</button>
                        </form>

                        <div class="table-responsive mt-3">
                            <table class="table table-bordered table-striped" id="lta-table" style="display:none;">
                                <thead>
                                    <tr>
                                        <th>{{ __('Excess AC Fare') }}</th>
                                        <th>{{ __('Excess Freq. Amount') }}</th>
                                        <th>{{ __('Recovered') }}</th>
                                        <th>{{ __('Exempt') }}</th>
                                        <th>{{ __('Attachment') }}</th>
                                        <th>{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Standard Deduction -->
                    <div class="tab-pane fade" id="Old_StandardDeduction" role="tabpanel"
                        aria-labelledby="old-standard-deduction-tab">
                        <h4>Standard Deduction – Salaried &amp; Pensioners</h4>
                        <hr>
                        <div class="card card-body bg-light border-0 shadow-sm rounded mb-4">
                            <h5 class="text-primary"><i class="fa fa-info-circle"></i>
                                {{ __('Standard Deduction Details') }}</h5>
                            <p class="mb-0">
                                {{ __('Standard Deduction is a flat deduction allowed from the gross salary income of an employee without requiring any proof of investment or expense.') }}
                            </p>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="card border-info mb-3">
                                    <div class="card-header bg-info text-white font-weight-bold">
                                        {{ __('Old Tax Regime') }}</div>
                                    <div class="card-body">
                                        <h4 class="card-title text-info font-weight-bold">₹50,000</h4>
                                        <p class="card-text text-muted">
                                            {{ __('Standard deduction is fully applicable and automatically deducted under the Old Regime for all salaried employees and pensioners.') }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card border-secondary mb-3">
                                    <div class="card-header bg-secondary text-white font-weight-bold">
                                        {{ __('New Tax Regime') }}</div>
                                    <div class="card-body">
                                        <h4 class="card-title text-secondary font-weight-bold">₹75,000</h4>
                                        <p class="card-text text-muted">
                                            {{ __('Standard deduction of ₹75,000 is allowed under the New Tax Regime (applicable from FY 2025-26 / AY 2026-27 onwards).') }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-success mt-2">
                            <i class="fa fa-check-circle"></i> <strong>{{ __('Auto-Applied:') }}</strong>
                            {{ __('This deduction of ₹50,000 is automatically applied to your taxable income calculation during payroll processing. You do not need to submit any bills, declarations, or documents for it.') }}
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Section 123 (80C) Add/Edit Modal -->
        <div id="section80cModal" tabindex="-1" role="dialog" aria-hidden="true" class="modal fade text-left">
            <div role="document" class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Section 123 (80C) Investment') }}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span
                                aria-hidden="true">×</span></button>
                    </div>
                    <div class="modal-body">
                        <form id="section80cForm" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="id" id="s80c_id">
                            <input type="hidden" name="section" value="80C">
                            <div class="form-group">
                                <label>{{ __('Description') }}</label>
                                <input type="text" name="description" id="s80c_description" class="form-control"
                                    required>
                            </div>
                            <div class="form-group">
                                <label>{{ __('Amount') }}</label>
                                <input type="number" step="0.01" name="amount" id="s80c_amount"
                                    class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>{{ __('Document Number') }}</label>
                                <input type="text" name="document_number" id="s80c_document_number"
                                    class="form-control">
                            </div>
                            <div class="form-group">
                                <label>{{ __('Attachment') }}</label>
                                <input type="file" name="attachment" id="s80c_attachment" class="form-control">
                            </div>

                            @can('modify-details-employee')
                                <div class="row s80c-hr-only mt-2" style="display:none;">
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Approved Amount') }}</label>
                                        <input type="number" step="0.01" name="approved_amount"
                                            id="s80c_approved_amount" class="form-control">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Status') }}</label>
                                        <select name="status" id="s80c_status" class="form-control">
                                            <option value="draft">Draft</option>
                                            <option value="pending">Pending</option>
                                            <option value="approved">Approved</option>
                                            <option value="rejected">Rejected</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('HR Remark') }}</label>
                                        <input type="text" name="hr_remark" id="s80c_hr_remark" class="form-control">
                                    </div>
                                </div>
                            @endcan

                            <div class="form-group mt-2 text-right">
                                <button type="submit" class="btn btn-primary"
                                    id="section80cSubmitBtn">{{ __('Save') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 80G (100% / 50% / Other 50%) Add/Edit Modal -->
        <div id="section80gModal" tabindex="-1" role="dialog" aria-hidden="true" class="modal fade text-left">
            <div role="document" class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 id="section80gModalLabel" class="modal-title">{{ __('80G Donation') }}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span
                                aria-hidden="true">×</span></button>
                    </div>
                    <div class="modal-body">
                        <form id="section80gForm" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="id" id="s80g_id">
                            <input type="hidden" name="section" id="s80g_section">
                            <div class="row">
                                <div class="col-md-12 form-group">
                                    <label>{{ __('Name of Donee') }}</label>
                                    <input type="text" name="donee_name" id="s80g_donee_name"
                                        class="form-control" required
                                        placeholder="{{ __('Enter name of charity or fund') }}">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12 form-group">
                                    <label>{{ __('Address') }}</label>
                                    <input type="text" name="donee_address" id="s80g_donee_address"
                                        class="form-control" required>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('City') }}</label>
                                    <input type="text" name="donee_city" id="s80g_donee_city"
                                        class="form-control" required>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('PIN') }}</label>
                                    <input type="text" name="donee_pin" id="s80g_donee_pin" class="form-control"
                                        required>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('State') }}</label>
                                    <input type="text" name="donee_state" id="s80g_donee_state"
                                        class="form-control" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Amount') }}</label>
                                    <input type="number" step="0.01" name="amount" id="s80g_amount"
                                        class="form-control" required>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Donation in Other Mode') }}</label>
                                    <input type="number" step="0.01" name="donation_other_mode"
                                        id="s80g_donation_other_mode" class="form-control">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Donation in Cash') }} <small
                                            class="text-muted">({{ __('max ₹2,000') }})</small></label>
                                    <input type="number" step="0.01" max="2000" name="donation_cash"
                                        id="s80g_donation_cash" class="form-control">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>{{ __('PAN of Donee') }}</label>
                                    <input type="text" name="pan_of_donee" id="s80g_pan_of_donee"
                                        class="form-control">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Transaction Reference Number') }}</label>
                                    <input type="text" name="transaction_reference_number"
                                        id="s80g_transaction_reference_number" class="form-control">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('IFSC Code') }}</label>
                                    <input type="text" name="ifsc_code" id="s80g_ifsc_code"
                                        class="form-control">
                                </div>
                            </div>

                            @can('modify-details-employee')
                                <div class="row s80g-hr-only mt-2" style="display:none;">
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Approved Amount') }}</label>
                                        <input type="number" step="0.01" name="approved_amount"
                                            id="s80g_approved_amount" class="form-control">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Status') }}</label>
                                        <select name="status" id="s80g_status" class="form-control">
                                            <option value="draft">Draft</option>
                                            <option value="pending">Pending</option>
                                            <option value="approved">Approved</option>
                                            <option value="rejected">Rejected</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('HR Remark') }}</label>
                                        <input type="text" name="hr_remark" id="s80g_hr_remark"
                                            class="form-control">
                                    </div>
                                </div>
                            @endcan

                            <div class="form-group mt-2 text-right">
                                <button type="submit" class="btn btn-primary"
                                    id="section80gSubmitBtn">{{ __('Save') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 126 (80D) Add/Edit Modal -->
        <div id="section80dModal" tabindex="-1" role="dialog" aria-hidden="true"
            class="modal fade text-left">
            <div role="document" class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('80D(Medical Insurance Premium)') }}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span
                                aria-hidden="true">×</span></button>
                    </div>
                    <div class="modal-body">
                        <form id="section80dForm" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="id" id="s80d_id">
                            <input type="hidden" name="section" value="80D">
                            <div class="form-group">
                                <label>{{ __('Name of the Insurer (Insurance company)') }}</label>
                                <input type="text" name="description" id="s80d_description"
                                    class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>{{ __('Policy Number') }}</label>
                                <input type="text" name="document_number" id="s80d_document_number"
                                    class="form-control">
                            </div>
                            <div class="form-group">
                                <label>{{ __('Health Insurance Amount') }}</label>
                                <input type="number" step="0.01" name="amount" id="s80d_amount"
                                    class="form-control" required>
                            </div>

                            <div class="form-group">
                                <label>{{ __('Category') }}</label><br>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="policy_category"
                                        id="cat_self" value="self_family" checked>
                                    <label class="form-check-label"
                                        for="cat_self">{{ __('Self / Spouse / Child') }}</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="policy_category"
                                        id="cat_parents" value="parents">
                                    <label class="form-check-label" for="cat_parents">{{ __('Parents') }}</label>
                                </div>
                            </div>
                            <div class="form-group form-check mt-2">
                                <input type="checkbox" class="form-check-input" id="s80d_is_senior_ui"
                                    value="1">
                                <label class="form-check-label"
                                    for="s80d_is_senior_ui">{{ __('Is Senior Citizen (Above 60 years)?') }}
                                    <br><small
                                        class="text-muted">{{ __('If checked, limit capped at ₹50,000; otherwise ₹25,000') }}</small></label>
                            </div>

                            <!-- Hidden fields to maintain backend compatibility -->
                            <input type="hidden" name="is_senior_citizen" id="s80d_is_senior_citizen"
                                value="0">
                            <input type="hidden" name="is_family_senior_citizen"
                                id="s80d_is_family_senior_citizen" value="0">

                            <div class="form-group">
                                <label>{{ __('Attachment') }}</label>
                                <input type="file" name="attachment" id="s80d_attachment"
                                    class="form-control">
                            </div>

                            @can('modify-details-employee')
                                <div class="row s80d-hr-only mt-2" style="display:none;">
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Approved Amount') }}</label>
                                        <input type="number" step="0.01" name="approved_amount"
                                            id="s80d_approved_amount" class="form-control">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Status') }}</label>
                                        <select name="status" id="s80d_status" class="form-control">
                                            <option value="draft">Draft</option>
                                            <option value="pending">Pending</option>
                                            <option value="approved">Approved</option>
                                            <option value="rejected">Rejected</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('HR Remark') }}</label>
                                        <input type="text" name="hr_remark" id="s80d_hr_remark"
                                            class="form-control">
                                    </div>
                                </div>
                            @endcan

                            <div class="form-group mt-2 text-right">
                                <button type="submit" class="btn btn-primary"
                                    id="section80dSubmitBtn">{{ __('Save') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 129 (80E) Add/Edit Modal -->
        <div id="section80eModal" tabindex="-1" role="dialog" aria-hidden="true"
            class="modal fade text-left">
            <div role="document" class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('80E(Education Loan Interest)') }}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span
                                aria-hidden="true">×</span></button>
                    </div>
                    <div class="modal-body">
                        <form id="section80eForm" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="id" id="s80e_id">
                            <input type="hidden" name="section" value="80E">
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Loan Taken From') }}</label>
                                    <select name="user_type" id="s80e_user_type" class="form-control" required>
                                        <option value="">{{ __('Select') }}</option>
                                        <option value="bank">{{ __('Bank') }}</option>
                                        <option value="institution">{{ __('Institution') }}</option>
                                        <option value="person">{{ __('Person') }}</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Name of the bank / Institution / Person') }}</label>
                                    <input type="text" name="loan_from" id="s80e_loan_from"
                                        class="form-control" required>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>{{ __('Loan Account Number') }}</label>
                                    <input type="text" name="loan_account_no" id="s80e_loan_account_no"
                                        class="form-control" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-3 form-group">
                                    <label>{{ __('Date of sanction of loan') }}</label>
                                    <input type="date" name="loan_date" id="s80e_loan_date"
                                        class="form-control" required>
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>{{ __('Total amount of loan') }}</label>
                                    <input type="number" step="0.01" name="total_loan_amount"
                                        id="s80e_total_loan_amount" class="form-control" required>
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>{{ __('Loan outstanding as on last date of FY') }}</label>
                                    <input type="number" step="0.01" name="loan_outstanding_amount"
                                        id="s80e_loan_outstanding_amount" class="form-control" required>
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>{{ __('Interest Amount') }}</label>
                                    <input type="number" step="0.01" name="amount" id="s80e_amount"
                                        class="form-control" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12 form-group">
                                    <label>{{ __('Attachment') }}</label>
                                    <input type="file" name="attachment" id="s80e_attachment"
                                        class="form-control">
                                </div>
                            </div>

                            @can('modify-details-employee')
                                <div class="row s80e-hr-only mt-2" style="display:none;">
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Approved Amount') }}</label>
                                        <input type="number" step="0.01" name="approved_amount"
                                            id="s80e_approved_amount" class="form-control">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('Status') }}</label>
                                        <select name="status" id="s80e_status" class="form-control">
                                            <option value="draft">Draft</option>
                                            <option value="pending">Pending</option>
                                            <option value="approved">Approved</option>
                                            <option value="rejected">Rejected</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>{{ __('HR Remark') }}</label>
                                        <input type="text" name="hr_remark" id="s80e_hr_remark"
                                            class="form-control">
                                    </div>
                                </div>
                            @endcan

                            <div class="form-group mt-2 text-right">
                                <button type="submit" class="btn btn-primary"
                                    id="section80eSubmitBtn">{{ __('Save') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <script>
            $(document).ready(function() {
                var ttaReliefAmount = {{ $tta_relief ?? 0 }};
                var ttbReliefAmount = {{ $ttb_relief ?? 0 }};
                var canModify =
                    @can('modify-details-employee')
                        true
                    @else
                        false
                    @endcan ;
                var isSelf = {{ auth()->user()->id == $employee->id ? 'true' : 'false' }};
                var oldRegimeData = [];

                function statusBadge(status) {
                    var cls = {
                        draft: 'secondary',
                        pending: 'warning',
                        approved: 'success',
                        rejected: 'danger'
                    } [status] || 'secondary';
                    return '<span class="badge badge-' + cls + '">' + status + '</span>';
                }

                function attachmentLink(item) {
                    if (!item.attachment) return 'N/A';
                    return '<a href="{{ url('staff/old_regime_declaration/download') }}/' + item.id +
                        '" target="_blank">{{ __('View') }}</a>';
                }

                function isEditable(item) {
                    if (canModify) return true;
                    return item.status === 'draft' || item.status === 'pending';
                }

                function loadOldRegimeDeclarations() {
                    $.ajax({
                        url: "{{ route('old_regime_declaration.index', $employee->id) }}",
                        type: "GET",
                        success: function(response) {
                            oldRegimeData = response.data || [];
                            renderSection80C();
                            renderSection80G('80G100', 'section80g100-table');
                            renderSection80G('80G50', 'section80g50-table');
                            renderSection80G('80G50OTHER', 'section80g50other-table');
                            renderSection80G('80G100OTHER', 'section80g100other-table');
                            renderSingle('80CCD1', 'ccd1');
                            renderSingle('80CCD1B', 'ccd1b');
                            renderSingle('80CCD2', 'ccd2');
                            renderSection80D();
                            renderSection80E();
                            renderSingle('80DD', 'dd');
                            renderSingle('80DDB', 'ddb');
                            renderSingle('LTA', 'lta');
                            renderSingle('24B', 'hl');
                            renderCombinedTotal();
                            renderOverallRelief();
                            calculateSection80DD();
                        }
                    });
                }

                // ---- Section 80C (multiple records) ----
                function renderSection80C() {
                    var rows = oldRegimeData.filter(function(i) {
                        return i.section === '80C';
                    });
                    var $tbody = $('#section80c-table tbody');
                    $tbody.empty();

                    rows.forEach(function(item) {
                        var actionBtns = '';
                        if (isEditable(item)) {
                            actionBtns += '<button class="btn btn-sm btn-info edit-80c" data-id="' + item.id +
                                '"><i class="fa fa-edit"></i></button> ';
                        }
                        if (item.status === 'draft' || item.status === 'pending') {
                            actionBtns += '<button class="btn btn-sm btn-danger delete-80c" data-id="' + item
                                .id + '"><i class="fa fa-trash"></i></button>';
                        }

                        var row = '<tr>' +
                            '<td>' + (item.description || '') + '</td>' +
                            '<td>' + (item.document_number || '') + '</td>' +
                            '<td>' + item.amount + '</td>' +
                            '<td>' + attachmentLink(item) + '</td>' +
                            '<td>' + statusBadge(item.status) + (item.hr_remark ? '<br><small>' + item
                                .hr_remark + '</small>' : '') + '</td>' +
                            '<td>' + actionBtns + '</td>' +
                            '</tr>';
                        $tbody.append(row);
                    });
                }

                $('#add80cBtn').on('click', function() {
                    $('#section80cForm')[0].reset();
                    $('#section80cForm :input').prop('disabled', false);
                    $('#s80c_id').val('');
                    $('.s80c-hr-only').hide();
                    $('#section80cSubmitBtn').show();
                    $('#section80cModal').modal('show');
                });

                $(document).on('click', '.edit-80c', function() {
                    var id = $(this).data('id');
                    var item = oldRegimeData.find(function(i) {
                        return i.id == id;
                    });
                    if (!item) return;

                    $('#section80cForm')[0].reset();
                    $('#section80cForm :input').prop('disabled', false);
                    $('#s80c_id').val(item.id);
                    $('#s80c_description').val(item.description);
                    $('#s80c_amount').val(item.amount);
                    $('#s80c_document_number').val(item.document_number);

                    if (canModify) {
                        $('.s80c-hr-only').show();
                        $('#s80c_approved_amount').val(item.approved_amount);
                        $('#s80c_status').val(item.status);
                        $('#s80c_hr_remark').val(item.hr_remark);
                    } else {
                        $('.s80c-hr-only').hide();
                    }

                    if (!isEditable(item)) {
                        $('#section80cForm :input').prop('disabled', true);
                    }
                    $('#section80cSubmitBtn').toggle(isEditable(item));

                    $('#section80cModal').modal('show');
                });

                $(document).on('click', '.delete-80c', function() {
                    if (!confirm("{{ __('Are you sure?') }}")) return;
                    var id = $(this).data('id');
                    $.ajax({
                        url: "{{ url('staff/old_regime_declaration/delete') }}/" + id,
                        type: "DELETE",
                        data: {
                            _token: "{{ csrf_token() }}"
                        },
                        success: function(response) {
                            if (response.success) {
                                loadOldRegimeDeclarations();
                            } else {
                                alert(response.error);
                            }
                        }
                    });
                });

                $('#section80cForm').on('submit', function(e) {
                    e.preventDefault();
                    var id = $('#s80c_id').val();
                    var url = id ? "{{ url('staff/old_regime_declaration/update') }}/" + id :
                        "{{ route('old_regime_declaration.store', $employee->id) }}";
                    var formData = new FormData(this);

                    $.ajax({
                        url: url,
                        type: "POST",
                        data: formData,
                        contentType: false,
                        processData: false,
                        success: function(response) {
                            if (response.success) {
                                $('#section80cModal').modal('hide');
                                loadOldRegimeDeclarations();
                            } else if (response.errors) {
                                alert(response.errors.join("\n"));
                            } else {
                                alert(response.error);
                            }
                        }
                    });
                });

                // ---- Section 80G (100% / 50% / Other 50% / Other 100%, multiple records each) ----
                var donationLabels = {
                    family_planning: "{{ __('Family Planning') }}",
                    sports_infra: "{{ __('Sports Infrastructure') }}"
                };

                function renderSection80G(section, tableId) {
                    var rows = oldRegimeData.filter(function(i) {
                        return i.section === section;
                    });
                    var $tbody = $('#' + tableId + ' tbody');
                    $tbody.empty();

                    rows.forEach(function(item) {
                        var actionBtns = '';
                        if (isEditable(item)) {
                            actionBtns += '<button class="btn btn-sm btn-info edit-80g" data-id="' + item.id +
                                '"><i class="fa fa-edit"></i></button> ';
                        }
                        if (item.status === 'draft' || item.status === 'pending') {
                            actionBtns += '<button class="btn btn-sm btn-danger delete-80g" data-id="' + item
                                .id + '"><i class="fa fa-trash"></i></button>';
                        }

                        var totalDonation = parseFloat(item.donation_cash || 0) + parseFloat(item
                            .donation_other_mode || 0);
                        var reliefPercent = (section === '80G100' || section === '80G100OTHER') ? 1 : 0.5;
                        var reliefAmount = totalDonation * reliefPercent;

                        var row = '<tr>' +
                            '<td>' + (item.donee_name || '') + '</td>' +
                            '<td>' + (item.donee_address || '') + ', ' + (item.donee_city || '') + '</td>' +
                            '<td>' + totalDonation.toFixed(2) + '</td>' +
                            '<td>' + reliefAmount.toFixed(2) + '</td>' +
                            '<td>' + statusBadge(item.status) + (item.hr_remark ? '<br><small>' + item
                                .hr_remark + '</small>' : '') + '</td>' +
                            '<td>' + actionBtns + '</td>' +
                            '</tr>';
                        $tbody.append(row);
                    });
                }

                $(document).on('click', '.add-80g', function() {
                    var section = $(this).data('section');
                    $('#section80gForm')[0].reset();
                    $('#section80gForm :input').prop('disabled', false);
                    $('#s80g_id').val('');
                    $('#s80g_section').val(section);
                    $('.s80g-hr-only').hide();
                    $('#section80gSubmitBtn').show();
                    $('#section80gModalLabel').text('{{ __('80G Donation') }} - ' + section);
                    $('#section80gModal').modal('show');
                });

                $(document).on('click', '.edit-80g', function() {
                    var id = $(this).data('id');
                    var item = oldRegimeData.find(function(i) {
                        return i.id == id;
                    });
                    if (!item) return;

                    $('#section80gForm')[0].reset();
                    $('#section80gForm :input').prop('disabled', false);
                    $('#s80g_id').val(item.id);
                    $('#s80g_section').val(item.section);
                    $('#s80g_donee_name').val(item.donee_name);
                    $('#s80g_donee_address').val(item.donee_address);
                    $('#s80g_donee_city').val(item.donee_city);
                    $('#s80g_donee_pin').val(item.donee_pin);
                    $('#s80g_donee_state').val(item.donee_state);
                    $('#s80g_amount').val(item.amount);
                    $('#s80g_donation_other_mode').val(item.donation_other_mode);
                    $('#s80g_donation_cash').val(item.donation_cash);
                    $('#s80g_pan_of_donee').val(item.pan_of_donee);
                    $('#s80g_transaction_reference_number').val(item.transaction_reference_number);
                    $('#s80g_ifsc_code').val(item.ifsc_code);

                    if (canModify) {
                        $('.s80g-hr-only').show();
                        $('#s80g_approved_amount').val(item.approved_amount);
                        $('#s80g_status').val(item.status);
                        $('#s80g_hr_remark').val(item.hr_remark);
                    } else {
                        $('.s80g-hr-only').hide();
                    }

                    if (!isEditable(item)) {
                        $('#section80gForm :input').prop('disabled', true);
                    }
                    $('#section80gSubmitBtn').toggle(isEditable(item));

                    $('#section80gModalLabel').text('{{ __('80G Donation') }} - ' + item.section);
                    $('#section80gModal').modal('show');
                });

                $(document).on('click', '.delete-80g', function() {
                    if (!confirm("{{ __('Are you sure?') }}")) return;
                    var id = $(this).data('id');
                    $.ajax({
                        url: "{{ url('staff/old_regime_declaration/delete') }}/" + id,
                        type: "DELETE",
                        data: {
                            _token: "{{ csrf_token() }}"
                        },
                        success: function(response) {
                            if (response.success) {
                                loadOldRegimeDeclarations();
                            } else {
                                alert(response.error);
                            }
                        }
                    });
                });

                $('#section80gForm').on('submit', function(e) {
                    e.preventDefault();
                    var id = $('#s80g_id').val();
                    var url = id ? "{{ url('staff/old_regime_declaration/update') }}/" + id :
                        "{{ route('old_regime_declaration.store', $employee->id) }}";
                    var formData = new FormData(this);

                    $.ajax({
                        url: url,
                        type: "POST",
                        data: formData,
                        contentType: false,
                        processData: false,
                        success: function(response) {
                            if (response.success) {
                                $('#section80gModal').modal('hide');
                                loadOldRegimeDeclarations();
                            } else if (response.errors) {
                                alert(response.errors.join("\n"));
                            } else {
                                alert(response.error);
                            }
                        }
                    });
                });

                // ---- Single-record sections: 80CCD1 / 80CCD1B / 80D / 80DD / 80DDB / 80E / LTA ----
                var singleFieldMap = {
                    ccd1: ['pran_number', 'amount'],
                    ccd1b: ['pran_number', 'amount'],
                    ccd2: ['pran_number', 'amount'],
                    dd: ['nature_of_disability', 'type_of_disability', 'dependent_type', 'dependent_pan',
                        'dependent_aadhar',
                        'form_10ia_date', 'form_10ia_ack_no', 'udid_number'
                    ],
                    ddb: ['user_type', 'disease_name', 'amount'],
                    lta: ['lta_excess_fair_amount', 'lta_excess_frequency_amount', 'lta_recovered_amount',
                        'lta_exempt_amount'
                    ],
                    hl: ['description', 'user_type', 'loan_from', 'loan_account_no', 'loan_date',
                        'total_loan_amount', 'loan_outstanding_amount', 'amount'
                    ]
                };

                function renderSingle(section, prefix) {
                    var item = oldRegimeData.find(function(i) {
                        return i.section === section;
                    });
                    var fields = singleFieldMap[prefix];

                    $('#' + prefix + '_id').val(item ? item.id : '');
                    fields.forEach(function(field) {
                        $('#' + prefix + '_' + field).val(item ? item[field] : '');
                    });

                    if (prefix === 'd') {
                        $('#d_is_senior_citizen').prop('checked', item ? !!item.is_senior_citizen : false);
                        $('#d_is_family_senior_citizen').prop('checked', item ? !!item.is_family_senior_citizen :
                            false);
                    }
                    if (prefix === 'ddb') {
                        $('#s80ddb_is_senior_ui').prop('checked', item ? !!item.is_senior_citizen : false);
                        $('#ddb_is_senior_citizen').val(item && item.is_senior_citizen ? 1 : 0);
                    }

                    $('#' + prefix + '_attachment_link').html(item ? attachmentLink(item) : '');
                    $('#' + prefix + '_status_badge').html(item ? statusBadge(item.status) + (item.hr_remark ?
                        ' <small>' + item.hr_remark + '</small>' : '') : '');

                    var editable = !item || isEditable(item);
                    $('#' + prefix + 'Form :input').prop('disabled', !editable);
                    $('#' + prefix + 'SubmitBtn').toggle(editable);

                    if (canModify) {
                        $('.' + prefix + '-hr-only').show();
                        $('#' + prefix + 'Form :input').prop('disabled', false);
                        $('#' + prefix + 'SubmitBtn').show();
                        if (item) {
                            $('#' + prefix + '_approved_amount').val(item.approved_amount);
                            $('#' + prefix + '_status').val(item.status);
                            $('#' + prefix + '_hr_remark').val(item.hr_remark);
                        }
                    }

                    // Render table for the single record
                    var $tbody = $('#' + prefix + '-table tbody');
                    if ($tbody.length) {
                        $tbody.empty();
                        if (item) {
                            var row = '';
                            if (prefix === 'lta') {
                                row = '<tr>' +
                                    '<td>' + (item.lta_excess_fair_amount || '0.00') + '</td>' +
                                    '<td>' + (item.lta_excess_frequency_amount || '0.00') + '</td>' +
                                    '<td>' + (item.lta_recovered_amount || '0.00') + '</td>' +
                                    '<td>' + (item.lta_exempt_amount || '0.00') + '</td>' +
                                    '<td>' + attachmentLink(item) + '</td>' +
                                    '<td>' + statusBadge(item.status) + (item.hr_remark ? '<br><small>' + item
                                        .hr_remark + '</small>' : '') + '</td>' +
                                    '</tr>';
                            } else if (prefix === 'hl') {
                                row = '<tr>' +
                                    '<td>1</td>' +
                                    '<td class="text-capitalize">' + (item.description === "self_occupied" ?
                                        "Self Occupied" : (item.description === "let_out" ? "Let Out" : "N/A")) +
                                    '</td>' +
                                    '<td class="text-capitalize">' + (item.user_type || 'N/A') + ' - ' + (item
                                        .loan_from || 'N/A') + '</td>' +
                                    '<td>' + (item.loan_account_no || 'N/A') + '</td>' +
                                    '<td>' + (item.loan_date || 'N/A') + '</td>' +
                                    '<td>' + (item.loan_outstanding_amount || '0.00') + '</td>' +
                                    '<td>' + item.amount + '</td>' +
                                    '<td>' + (item.approved_amount !== null && item.approved_amount !== undefined ? item
                                        .approved_amount : 'N/A') + '</td>' +
                                    '<td>' + attachmentLink(item) + '</td>' +
                                    '<td>' + statusBadge(item.status) + (item.hr_remark ? '<br><small>' + item
                                        .hr_remark + '</small>' : '') + '</td>' +
                                    '</tr>';
                            } else {
                                row = '<tr>' +
                                    '<td>' + (item.pran_number || 'N/A') + '</td>' +
                                    '<td>' + item.amount + '</td>' +
                                    '<td>' + (item.approved_amount !== null && item.approved_amount !== undefined ? item
                                        .approved_amount : 'N/A') + '</td>' +
                                    '<td>' + attachmentLink(item) + '</td>' +
                                    '<td>' + statusBadge(item.status) + (item.hr_remark ? '<br><small>' + item
                                        .hr_remark + '</small>' : '') + '</td>' +
                                    '</tr>';
                            }
                            $tbody.append(row);
                            $('#' + prefix + '-table').show();
                        } else {
                            $('#' + prefix + '-table').hide();
                        }
                    }
                }

                function bindSingleFormSubmit(prefix) {
                    $('#' + prefix + 'Form').on('submit', function(e) {
                        e.preventDefault();

                        if (prefix === 'ddb') {
                            $('#ddb_is_senior_citizen').val($('#s80ddb_is_senior_ui').is(':checked') ? 1 : 0);
                        }

                        var id = $('#' + prefix + '_id').val();
                        var url = id ? "{{ url('staff/old_regime_declaration/update') }}/" + id :
                            "{{ route('old_regime_declaration.store', $employee->id) }}";
                        var formData = new FormData(this);

                        $.ajax({
                            url: url,
                            type: "POST",
                            data: formData,
                            contentType: false,
                            processData: false,
                            success: function(response) {
                                if (response.success) {
                                    loadOldRegimeDeclarations();
                                    alert(response.success);
                                } else if (response.errors) {
                                    alert(response.errors.join("\n"));
                                } else {
                                    alert(response.error);
                                }
                            }
                        });
                    });
                }

                bindSingleFormSubmit('ccd1');
                bindSingleFormSubmit('ccd1b');
                bindSingleFormSubmit('ccd2');
                bindSingleFormSubmit('dd');
                bindSingleFormSubmit('ddb');
                bindSingleFormSubmit('lta');
                bindSingleFormSubmit('hl');

                // ---- Section 80D (multiple records) ----
                function renderSection80D() {
                    var rows = oldRegimeData.filter(function(i) {
                        return i.section === '80D';
                    });
                    var $tbody = $('#section80d-table tbody');
                    $tbody.empty();

                    rows.forEach(function(item) {
                        var actionBtns = '';
                        if (isEditable(item)) {
                            actionBtns += '<button class="btn btn-sm btn-info edit-80d" data-id="' + item.id +
                                '"><i class="fa fa-edit"></i></button> ';
                        }
                        if (item.status === 'draft' || item.status === 'pending') {
                            actionBtns += '<button class="btn btn-sm btn-danger delete-80d" data-id="' + item
                                .id + '"><i class="fa fa-trash"></i></button>';
                        }

                        var row = '<tr>' +
                            '<td>' + (item.description || '') + '</td>' +
                            '<td>' + (item.document_number || '') + '</td>' +
                            '<td>' + item.amount + '</td>' +
                            '<td>' + attachmentLink(item) + '</td>' +
                            '<td>' + statusBadge(item.status) + (item.hr_remark ? '<br><small>' + item
                                .hr_remark + '</small>' : '') + '</td>' +
                            '<td>' + actionBtns + '</td>' +
                            '</tr>';
                        $tbody.append(row);
                    });
                }

                $('#add80dBtn').on('click', function() {
                    $('#section80dForm')[0].reset();
                    $('#section80dForm :input').prop('disabled', false);
                    $('#s80d_id').val('');
                    $('.s80d-hr-only').hide();
                    $('#section80dSubmitBtn').show();
                    $('#section80dModal').modal('show');
                });

                $(document).on('click', '.edit-80d', function() {
                    var id = $(this).data('id');
                    var item = oldRegimeData.find(function(i) {
                        return i.id == id;
                    });
                    if (!item) return;

                    $('#section80dForm')[0].reset();
                    $('#section80dForm :input').prop('disabled', false);
                    $('#s80d_id').val(item.id);
                    $('#s80d_description').val(item.description);
                    $('#s80d_amount').val(item.amount);
                    $('#s80d_document_number').val(item.document_number);

                    // Populate radio and checkbox based on hidden values
                    if (item.is_family_senior_citizen) {
                        $('#cat_parents').prop('checked', true);
                        $('#s80d_is_senior_ui').prop('checked', true);
                    } else if (item.is_senior_citizen) {
                        $('#cat_self').prop('checked', true);
                        $('#s80d_is_senior_ui').prop('checked', true);
                    } else {
                        $('#cat_self').prop('checked', true);
                        $('#s80d_is_senior_ui').prop('checked', false);
                    }

                    if (canModify) {
                        $('.s80d-hr-only').show();
                        $('#s80d_approved_amount').val(item.approved_amount);
                        $('#s80d_status').val(item.status);
                        $('#s80d_hr_remark').val(item.hr_remark);
                    } else {
                        $('.s80d-hr-only').hide();
                    }

                    if (!isEditable(item)) {
                        $('#section80dForm :input').prop('disabled', true);
                    }
                    $('#section80dSubmitBtn').toggle(isEditable(item));

                    $('#section80dModal').modal('show');
                });

                $(document).on('click', '.delete-80d', function() {
                    if (!confirm("{{ __('Are you sure?') }}")) return;
                    var id = $(this).data('id');
                    $.ajax({
                        url: "{{ url('staff/old_regime_declaration/delete') }}/" + id,
                        type: "DELETE",
                        data: {
                            _token: "{{ csrf_token() }}"
                        },
                        success: function(response) {
                            if (response.success) {
                                loadOldRegimeDeclarations();
                            } else {
                                alert(response.error);
                            }
                        }
                    });
                });

                $('#section80dForm').on('submit', function(e) {
                    e.preventDefault();
                    var id = $('#s80d_id').val();
                    var url = id ? "{{ url('staff/old_regime_declaration/update') }}/" + id :
                        "{{ route('old_regime_declaration.store', $employee->id) }}";

                    // Map UI inputs to hidden fields for backend
                    var isSenior = $('#s80d_is_senior_ui').is(':checked') ? 1 : 0;
                    var cat = $('input[name="policy_category"]:checked').val();

                    $('#s80d_is_senior_citizen').val(cat === 'self_family' ? isSenior : 0);
                    $('#s80d_is_family_senior_citizen').val(cat === 'parents' ? isSenior : 0);

                    var formData = new FormData(this);

                    $.ajax({
                        url: url,
                        type: "POST",
                        data: formData,
                        contentType: false,
                        processData: false,
                        success: function(response) {
                            if (response.success) {
                                $('#section80dModal').modal('hide');
                                loadOldRegimeDeclarations();
                            } else if (response.errors) {
                                alert(response.errors.join("\n"));
                            } else {
                                alert(response.error);
                            }
                        }
                    });
                });

                // ---- Section 80E (multiple records) ----
                function renderSection80E() {
                    var rows = oldRegimeData.filter(function(i) {
                        return i.section === '80E';
                    });
                    var $tbody = $('#section80e-table tbody');
                    $tbody.empty();

                    rows.forEach(function(item) {
                        var actionBtns = '';
                        if (isEditable(item)) {
                            actionBtns += '<button class="btn btn-sm btn-info edit-80e" data-id="' + item.id +
                                '"><i class="fa fa-edit"></i></button> ';
                        }
                        if (item.status === 'draft' || item.status === 'pending') {
                            actionBtns += '<button class="btn btn-sm btn-danger delete-80e" data-id="' + item
                                .id + '"><i class="fa fa-trash"></i></button>';
                        }

                        var row = '<tr>' +
                            '<td class="text-capitalize">' + (item.user_type || '') + '</td>' +
                            '<td>' + (item.loan_from || '') + '</td>' +
                            '<td>' + (item.loan_account_no || '') + '</td>' +
                            '<td>' + (item.loan_date || '') + '</td>' +
                            '<td>' + (item.total_loan_amount || '') + '</td>' +
                            '<td>' + (item.loan_outstanding_amount || '') + '</td>' +
                            '<td>' + item.amount + '</td>' +
                            '<td>' + statusBadge(item.status) + (item.hr_remark ? '<br><small>' + item
                                .hr_remark + '</small>' : '') + '</td>' +
                            '<td>' + actionBtns + '</td>' +
                            '</tr>';
                        $tbody.append(row);
                    });
                }

                $('#add80eBtn').on('click', function() {
                    $('#section80eForm')[0].reset();
                    $('#section80eForm :input').prop('disabled', false);
                    $('#s80e_id').val('');
                    $('.s80e-hr-only').hide();
                    $('#section80eSubmitBtn').show();
                    $('#section80eModal').modal('show');
                });

                $(document).on('click', '.edit-80e', function() {
                    var id = $(this).data('id');
                    var item = oldRegimeData.find(function(i) {
                        return i.id == id;
                    });
                    if (!item) return;

                    $('#section80eForm')[0].reset();
                    $('#section80eForm :input').prop('disabled', false);
                    $('#s80e_id').val(item.id);
                    $('#s80e_user_type').val(item.user_type);
                    $('#s80e_loan_from').val(item.loan_from);
                    $('#s80e_loan_account_no').val(item.loan_account_no);
                    $('#s80e_loan_date').val(item.loan_date);
                    $('#s80e_total_loan_amount').val(item.total_loan_amount);
                    $('#s80e_loan_outstanding_amount').val(item.loan_outstanding_amount);
                    $('#s80e_amount').val(item.amount);

                    if (canModify) {
                        $('.s80e-hr-only').show();
                        $('#s80e_approved_amount').val(item.approved_amount);
                        $('#s80e_status').val(item.status);
                        $('#s80e_hr_remark').val(item.hr_remark);
                    } else {
                        $('.s80e-hr-only').hide();
                    }

                    if (!isEditable(item)) {
                        $('#section80eForm :input').prop('disabled', true);
                    }
                    $('#section80eSubmitBtn').toggle(isEditable(item));

                    $('#section80eModal').modal('show');
                });

                $(document).on('click', '.delete-80e', function() {
                    if (!confirm("{{ __('Are you sure?') }}")) return;
                    var id = $(this).data('id');
                    $.ajax({
                        url: "{{ url('staff/old_regime_declaration/delete') }}/" + id,
                        type: "DELETE",
                        data: {
                            _token: "{{ csrf_token() }}"
                        },
                        success: function(response) {
                            if (response.success) {
                                loadOldRegimeDeclarations();
                            } else {
                                alert(response.error);
                            }
                        }
                    });
                });

                $('#section80eForm').on('submit', function(e) {
                    e.preventDefault();

                    // Validate Sanction Date is within 8 years
                    var loanDate = $('#s80e_loan_date').val();
                    if (loanDate) {
                        var loanMoment = moment(loanDate);
                        if (moment().diff(loanMoment, 'years', true) > 8) {
                            alert(
                                "{{ __('The loan sanction date cannot be more than 8 years ago for Section 80E deduction.') }}"
                            );
                            return;
                        }
                    }

                    var id = $('#s80e_id').val();
                    var url = id ? "{{ url('staff/old_regime_declaration/update') }}/" + id :
                        "{{ route('old_regime_declaration.store', $employee->id) }}";
                    var formData = new FormData(this);

                    $.ajax({
                        url: url,
                        type: "POST",
                        data: formData,
                        contentType: false,
                        processData: false,
                        success: function(response) {
                            if (response.success) {
                                $('#section80eModal').modal('hide');
                                loadOldRegimeDeclarations();
                            } else if (response.errors) {
                                alert(response.errors.join("\n"));
                            } else {
                                alert(response.error);
                            }
                        }
                    });
                });

                // ---- Section 80DD: flat deduction based on nature of disability ----
                function calculateSection80DD() {
                    var nature = $('#dd_nature_of_disability').val();
                    $('#dd_amount').val(nature === 'severe' ? 125000 : 75000);
                }

                $('#dd_nature_of_disability').on('change', calculateSection80DD);

                // ---- Combined 80C + 80CCD1 total (₹1,50,000 limit) ----
                function renderCombinedTotal() {
                    var LIMIT = 150000;
                    var total80c = oldRegimeData.filter(function(i) {
                            return i.section === '80C';
                        })
                        .reduce(function(sum, i) {
                            return sum + parseFloat(i.amount || 0);
                        }, 0);
                    var ccd1 = oldRegimeData.find(function(i) {
                        return i.section === '80CCD1';
                    });
                    var totalCcd1 = ccd1 ? parseFloat(ccd1.amount || 0) : 0;
                    var combined = total80c + totalCcd1;
                    var pct = Math.min(100, (combined / LIMIT) * 100);

                    $('#combined_80c_total').text('₹' + combined.toFixed(2));
                    $('#combined_80c_progress').css('width', pct + '%').toggleClass('bg-danger', combined > LIMIT);
                }

                // ---- Overall Tax Relief Summary ----
                function renderOverallRelief() {
                    var $tbody = $('#overall-relief-table tbody');
                    $tbody.empty();
                    var totalRelief = 0;

                    function addRow(sectionName, declared, limitStr, computedRelief) {
                        var row = '<tr>' +
                            '<td>' + sectionName + '</td>' +
                            '<td>₹' + parseFloat(declared).toFixed(2) + '</td>' +
                            '<td>' + limitStr + '</td>' +
                            '<td>₹' + parseFloat(computedRelief).toFixed(2) + '</td>' +
                            '</tr>';
                        $tbody.append(row);
                        totalRelief += parseFloat(computedRelief);
                    }

                    var total80c = oldRegimeData.filter(function(i) {
                        return i.section === '80C';
                    }).reduce(function(sum, i) {
                        return sum + parseFloat(i.amount || 0);
                    }, 0);
                    var ccd1 = oldRegimeData.find(function(i) {
                        return i.section === '80CCD1';
                    });
                    var totalCcd1 = ccd1 ? parseFloat(ccd1.amount || 0) : 0;
                    var combined80c = total80c + totalCcd1;
                    if (combined80c > 0) addRow('Section 80C & 80CCD(1)', combined80c, '₹1,50,000', Math.min(
                        combined80c, 150000));

                    var ccd1b = oldRegimeData.find(function(i) {
                        return i.section === '80CCD1B';
                    });
                    if (ccd1b && ccd1b.amount > 0) addRow('Section 80CCD(1B)', ccd1b.amount, '₹50,000', Math.min(ccd1b
                        .amount, 50000));

                    var ccd2 = oldRegimeData.find(function(i) {
                        return i.section === '80CCD2';
                    });
                    if (ccd2 && ccd2.amount > 0) addRow('Section 80CCD(2)', ccd2.amount, '10% or 14% of Basic', ccd2
                        .amount);

                    var old80dRecords = oldRegimeData.filter(function(i) {
                        return i.section === '80D';
                    });
                    var total80d = old80dRecords.reduce(function(sum, i) {
                        return sum + parseFloat(i.amount || 0);
                    }, 0);
                    if (total80d > 0) {
                        var isSenior = old80dRecords.some(function(i) {
                            return i.is_senior_citizen == 1 || i.is_family_senior_citizen == 1;
                        });
                        var limit80d = isSenior ? 50000 : 25000;
                        addRow('Section 80D', total80d, isSenior ? '₹50,000' : '₹25,000', Math.min(total80d, limit80d));
                    }

                    var dd = oldRegimeData.find(function(i) {
                        return i.section === '80DD';
                    });
                    if (dd && dd.amount > 0) addRow('Section 80DD', dd.amount, '₹75,000 or ₹1,25,000', dd.amount);

                    var ddb = oldRegimeData.find(function(i) {
                        return i.section === '80DDB';
                    });
                    if (ddb && ddb.amount > 0) addRow('Section 80DDB', ddb.amount, '₹40,000 or ₹1,00,000', Math.min(ddb
                        .amount, ddb.is_senior_citizen ? 100000 : 40000));

                    var total80e = oldRegimeData.filter(function(i) {
                        return i.section === '80E';
                    }).reduce(function(sum, i) {
                        return sum + parseFloat(i.amount || 0);
                    }, 0);
                    if (total80e > 0) addRow('Section 80E', total80e, 'No Limit', total80e);

                    var total80g = oldRegimeData.filter(function(i) {
                        return i.section.startsWith('80G');
                    }).reduce(function(sum, item) {
                        var amt = parseFloat(item.donation_cash || 0) + parseFloat(item.donation_other_mode ||
                            0);
                        var pct = (item.section === '80G100' || item.section === '80G100OTHER') ? 1 : 0.5;
                        return sum + (amt * pct);
                    }, 0);
                    if (total80g > 0) addRow('Section 80G', total80g, 'Subj to 10% AGI cap', total80g);

                    var hl = oldRegimeData.find(function(i) {
                        return i.section === '24B';
                    });
                    if (hl && hl.amount > 0) {
                        var isSelf = hl.description === 'self_occupied';
                        addRow('Section 24(b) Home Loan', hl.amount, isSelf ? '₹2,00,000' : 'No Limit', isSelf ? Math
                            .min(hl.amount, 200000) : hl.amount);
                    }

                    if (ttaReliefAmount > 0) addRow('Section 80TTA', ttaReliefAmount, '₹10,000', ttaReliefAmount);
                    if (ttbReliefAmount > 0) addRow('Section 80TTB', ttbReliefAmount, '₹50,000', ttbReliefAmount);

                    $('#total_estimated_relief').text('₹' + totalRelief.toFixed(2));
                }

                if (canModify || isSelf) {
                    loadOldRegimeDeclarations();
                }
            });
        </script>
