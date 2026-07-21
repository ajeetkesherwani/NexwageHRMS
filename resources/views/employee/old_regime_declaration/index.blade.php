<div class="row">
    <div class="col-md-3">
        <ul class="nav nav-tabs vertical" id="oldRegimeTab" role="tablist">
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
                    aria-controls="Old_80CCD1B" aria-selected="false">Section 124(1B) – Extra NPS (was 80CCD(1B))</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="old-80ccd2-tab" data-toggle="tab" href="#Old_80CCD2" role="tab"
                    aria-controls="Old_80CCD2" aria-selected="false">Section 124(2) – Employer NPS (was 80CCD(2))</a>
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
                <a class="nav-link" id="old-80g-tab" data-toggle="tab" href="#Old_80G" role="tab"
                    aria-controls="Old_80G" aria-selected="false">Section 133 (was 80G)</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="old-80tta-tab" data-toggle="tab" href="#Old_80TTA" role="tab"
                    aria-controls="Old_80TTA" aria-selected="false">Section 80TTA (Savings Interest)</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="old-80ttb-tab" data-toggle="tab" href="#Old_80TTB" role="tab"
                    aria-controls="Old_80TTB" aria-selected="false">Section 80TTB – Senior Citizens (was 80TTB) ✦
                    Updated</a>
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
                <a class="nav-link" id="old-standard-deduction-tab" data-toggle="tab" href="#Old_StandardDeduction"
                    role="tab" aria-controls="Old_StandardDeduction" aria-selected="false">Standard Deduction</a>
            </li>
        </ul>
    </div>
    <div class="col-md-9">
        <div class="tab-content" id="oldRegimeTabContent">

            <!-- HRA -->
            <div class="tab-pane fade show active" id="Old_HRA" role="tabpanel" aria-labelledby="old-hra-tab">
                <h4>HRA – Schedule II (Income Tax Act 2025) <small class="text-muted">/ Section 10(13A) [1961
                        Act]</small></h4>
                <hr>
                <div class="alert alert-warning">
                    <strong>⚡ Updated (2026):</strong> Metro city HRA exemption expanded. Bengaluru, Hyderabad, Pune &
                    Ahmedabad now qualify for <strong>50% HRA</strong> (was 40%), matching Delhi, Mumbai, Kolkata &
                    Chennai.
                </div>
                <div class="alert alert-info">Rent allowance exemption for salaried individuals. Coming soon!</div>
            </div>

            <!-- 80C & 80CCD(1) → Section 123 & 124(1) -->
            <div class="tab-pane fade" id="Old_80C" role="tabpanel" aria-labelledby="old-80c-tab">
                <h4>Section 123 & 124(1) – Income Tax Act 2025 <small class="text-muted">(was Section 80C, 80CCC, 80CCD(1) – 1961
                        Act)</small></h4>
                <hr>
                <div class="alert alert-info mb-2">
                    <strong>Section 123:</strong> Investment deductions (PPF, ELSS, LIC, EPF, SSY, tuition fees, home loan principal, etc.).<br>
                    <strong>Section 124(1):</strong> Employee contribution to NPS. All NPS deductions are now consolidated under Section 124.<br>
                    Combined Limit: <strong>₹1,50,000</strong> (unchanged).
                </div>

                <div class="alert alert-secondary">
                    {{__('Combined Section 123 + 124(1) Declared')}}: <strong id="combined_80c_total">0</strong> / ₹1,50,000
                    <div class="progress mt-1" style="height:8px;">
                        <div id="combined_80c_progress" class="progress-bar" role="progressbar" style="width:0%"></div>
                    </div>
                </div>

                <h5 class="mt-3">{{__('Section 123 (80C) Investments')}}</h5>
                <div class="mb-2">
                    @if(auth()->user()->can('store-details-employee') || auth()->user()->id == $employee->id)
                        <button class="btn btn-primary btn-sm" id="add80cBtn">
                            <i class="fa fa-plus"></i> {{__('Add Investment')}}
                        </button>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="section80c-table">
                        <thead>
                            <tr>
                                <th>{{__('Description')}}</th>
                                <th>{{__('Document Number')}}</th>
                                <th>{{__('Amount')}}</th>
                                <th>{{__('Attachment')}}</th>
                                <th>{{__('Status')}}</th>
                                <th>{{__('Action')}}</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <hr>
                <h5>{{__('Section 124(1) – Employee NPS Contribution')}} <small class="text-muted">({{__('was 80CCD(1)')}})</small></h5>
                <form id="ccd1Form" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id" id="ccd1_id">
                    <input type="hidden" name="section" value="80CCD1">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>{{__('Amount')}}</label>
                            <input type="number" step="0.01" name="amount" id="ccd1_amount" class="form-control" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('Attachment')}}</label>
                            <input type="file" name="attachment" id="ccd1_attachment" class="form-control">
                            <div id="ccd1_attachment_link" class="mt-1 small"></div>
                        </div>
                    </div>
                    <div id="ccd1_status_badge" class="mb-2"></div>

                    @can('modify-details-employee')
                        <div class="row ccd1-hr-only mt-2" style="display:none;">
                            <div class="col-md-4 form-group">
                                <label>{{__('Approved Amount')}}</label>
                                <input type="number" step="0.01" name="approved_amount" id="ccd1_approved_amount" class="form-control">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('Status')}}</label>
                                <select name="status" id="ccd1_status" class="form-control">
                                    <option value="draft">Draft</option>
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('HR Remark')}}</label>
                                <input type="text" name="hr_remark" id="ccd1_hr_remark" class="form-control">
                            </div>
                        </div>
                    @endcan

                    <button type="submit" class="btn btn-primary btn-sm" id="ccd1SubmitBtn">{{__('Save')}}</button>
                </form>
            </div>

            <!-- 80CCD(1B) → Section 124(1B) -->
            <div class="tab-pane fade" id="Old_80CCD1B" role="tabpanel" aria-labelledby="old-80ccd1b-tab">
                <h4>Section 124(1B) – Income Tax Act 2025 <small class="text-muted">(was Section 80CCD(1B) – 1961
                        Act)</small></h4>
                <hr>
                <div class="alert alert-info">Extra NPS deduction over and above Section 123 limit. Additional
                    deduction: <strong>₹50,000</strong> (unchanged).</div>

                <form id="ccd1bForm" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id" id="ccd1b_id">
                    <input type="hidden" name="section" value="80CCD1B">
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>{{__('PRAN Number')}}</label>
                            <input type="text" name="pran_number" id="ccd1b_pran_number" class="form-control" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('Amount')}} <small class="text-muted">({{__('max ₹50,000')}})</small></label>
                            <input type="number" step="0.01" max="50000" name="amount" id="ccd1b_amount" class="form-control" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('Attachment')}}</label>
                            <input type="file" name="attachment" id="ccd1b_attachment" class="form-control">
                            <div id="ccd1b_attachment_link" class="mt-1 small"></div>
                        </div>
                    </div>
                    <div id="ccd1b_status_badge" class="mb-2"></div>

                    @can('modify-details-employee')
                        <div class="row ccd1b-hr-only mt-2" style="display:none;">
                            <div class="col-md-4 form-group">
                                <label>{{__('Approved Amount')}}</label>
                                <input type="number" step="0.01" name="approved_amount" id="ccd1b_approved_amount" class="form-control">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('Status')}}</label>
                                <select name="status" id="ccd1b_status" class="form-control">
                                    <option value="draft">Draft</option>
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('HR Remark')}}</label>
                                <input type="text" name="hr_remark" id="ccd1b_hr_remark" class="form-control">
                            </div>
                        </div>
                    @endcan

                    <button type="submit" class="btn btn-primary btn-sm" id="ccd1bSubmitBtn">{{__('Save')}}</button>
                </form>
            </div>

            <!-- 80CCD(2) → Section 124(2) -->
            <div class="tab-pane fade" id="Old_80CCD2" role="tabpanel" aria-labelledby="old-80ccd2-tab">
                <h4>Section 124(2) – Income Tax Act 2025 <small class="text-muted">(was Section 80CCD(2) – 1961
                        Act)</small></h4>
                <hr>
                <div class="alert alert-info">Employer contribution to NPS. Available in <strong>both regimes</strong>.
                    Limit: 10% of basic salary under old regime. No fixed ₹ cap. Coming soon!</div>
            </div>

            <!-- 80D → Section 126 -->
            <div class="tab-pane fade" id="Old_80D" role="tabpanel" aria-labelledby="old-80d-tab">
                <h4>Section 126 – Income Tax Act 2025 <small class="text-muted">(was Section 80D – 1961 Act)</small>
                </h4>
                <hr>
                <div class="alert alert-info">Health insurance premiums. Limit: <strong>₹25,000</strong> (self/family) +
                    up to <strong>₹50,000</strong> for senior citizen parents. Unchanged.</div>

                <form id="dForm" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id" id="d_id">
                    <input type="hidden" name="section" value="80D">
                    <input type="hidden" name="amount" id="d_amount">

                    <h6>{{__('Premium Amount')}}</h6>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>{{__('Self / Spouse / Child')}}</label>
                            <input type="number" step="0.01" name="premium_self_amount" id="d_premium_self_amount" class="form-control d-calc" value="0">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('Parents')}}</label>
                            <input type="number" step="0.01" name="premium_parent_amount" id="d_premium_parent_amount" class="form-control d-calc" value="0">
                        </div>
                    </div>

                    <h6>{{__('Health Checkup Amount')}}</h6>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>{{__('Self / Spouse / Child')}}</label>
                            <input type="number" step="0.01" name="checkup_self_amount" id="d_checkup_self_amount" class="form-control d-calc" value="0">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('Parents')}}</label>
                            <input type="number" step="0.01" name="checkup_parent_amount" id="d_checkup_parent_amount" class="form-control d-calc" value="0">
                        </div>
                    </div>

                    <h6>{{__('Medical Expenditure')}} <small class="text-muted">({{__('Super Senior Citizen, where no mediclaim policy taken')}})</small></h6>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>{{__('Self (Super Senior Citizen)')}}</label>
                            <input type="number" step="0.01" name="medical_exp_self_amount" id="d_medical_exp_self_amount" class="form-control d-calc" value="0">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('Parent (Super Senior Citizen)')}}</label>
                            <input type="number" step="0.01" name="medical_exp_parent_amount" id="d_medical_exp_parent_amount" class="form-control d-calc" value="0">
                        </div>
                    </div>

                    <div class="form-group form-check">
                        <input type="checkbox" class="form-check-input" name="is_senior_citizen" id="d_is_senior_citizen" value="1">
                        <label class="form-check-label" for="d_is_senior_citizen">{{__('Self / Spouse / Child is a Senior / Super Senior Citizen')}}</label>
                    </div>
                    <div class="form-group form-check">
                        <input type="checkbox" class="form-check-input" name="is_family_senior_citizen" id="d_is_family_senior_citizen" value="1">
                        <label class="form-check-label" for="d_is_family_senior_citizen">{{__('I confirm that I or any of my family member (excluding parents) is a Senior Citizen')}}</label>
                    </div>

                    <div class="form-group">
                        <label>{{__('Total Declared Amount')}}</label>
                        <input type="text" id="d_amount_display" class="form-control" value="0" readonly tabindex="-1">
                    </div>
                    <div id="d_status_badge" class="mb-2"></div>

                    @can('modify-details-employee')
                        <div class="row d-hr-only mt-2" style="display:none;">
                            <div class="col-md-4 form-group">
                                <label>{{__('Approved Amount')}}</label>
                                <input type="number" step="0.01" name="approved_amount" id="d_approved_amount" class="form-control">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('Status')}}</label>
                                <select name="status" id="d_status" class="form-control">
                                    <option value="draft">Draft</option>
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('HR Remark')}}</label>
                                <input type="text" name="hr_remark" id="d_hr_remark" class="form-control">
                            </div>
                        </div>
                    @endcan

                    <button type="submit" class="btn btn-primary btn-sm" id="dSubmitBtn">{{__('Save')}}</button>
                </form>
            </div>

            <!-- 80DD → Section 127 -->
            <div class="tab-pane fade" id="Old_80DD" role="tabpanel" aria-labelledby="old-80dd-tab">
                <h4>Section 127 – Income Tax Act 2025 <small class="text-muted">(was Section 80DD – 1961 Act)</small>
                </h4>
                <hr>
                <div class="alert alert-info">Disabled dependent maintenance/medical care. Flat deduction:
                    <strong>₹75,000</strong> (normal disability) or <strong>₹1,25,000</strong> (severe disability).</div>

                <form id="ddForm" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id" id="dd_id">
                    <input type="hidden" name="section" value="80DD">
                    <input type="hidden" name="amount" id="dd_amount">

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>{{__('Nature of Disability')}}</label>
                            <select name="nature_of_disability" id="dd_nature_of_disability" class="form-control" required>
                                <option value="normal">{{__('Normal Disability (₹75,000)')}}</option>
                                <option value="severe">{{__('Severe Disability (₹1,25,000)')}}</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('Type of Disability')}}</label>
                            <input type="text" name="type_of_disability" id="dd_type_of_disability" class="form-control" required>
                        </div>
                    </div>

                    <h6>{{__('Dependent Details')}}</h6>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>{{__('Dependent Type')}}</label>
                            <select name="dependent_type" id="dd_dependent_type" class="form-control" required>
                                <option value="spouse">{{__('Spouse')}}</option>
                                <option value="child">{{__('Child')}}</option>
                                <option value="parent">{{__('Parent')}}</option>
                                <option value="sibling">{{__('Sibling')}}</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('Dependent PAN')}}</label>
                            <input type="text" name="dependent_pan" id="dd_dependent_pan" class="form-control">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('Dependent Aadhar')}}</label>
                            <input type="text" name="dependent_aadhar" id="dd_dependent_aadhar" class="form-control">
                        </div>
                    </div>

                    <h6>{{__('Form 10-IA Details')}}</h6>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>{{__('Date of Filing')}}</label>
                            <input type="date" name="form_10ia_date" id="dd_form_10ia_date" class="form-control">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('Acknowledgement Number')}}</label>
                            <input type="text" name="form_10ia_ack_no" id="dd_form_10ia_ack_no" class="form-control">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>{{__('UDID Number')}}</label>
                            <input type="text" name="udid_number" id="dd_udid_number" class="form-control">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('Form as per Rule (Attachment)')}}</label>
                            <input type="file" name="attachment" id="dd_attachment" class="form-control">
                            <div id="dd_attachment_link" class="mt-1 small"></div>
                        </div>
                    </div>
                    <div id="dd_status_badge" class="mb-2"></div>

                    @can('modify-details-employee')
                        <div class="row dd-hr-only mt-2" style="display:none;">
                            <div class="col-md-4 form-group">
                                <label>{{__('Approved Amount')}}</label>
                                <input type="number" step="0.01" name="approved_amount" id="dd_approved_amount" class="form-control">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('Status')}}</label>
                                <select name="status" id="dd_status" class="form-control">
                                    <option value="draft">Draft</option>
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('HR Remark')}}</label>
                                <input type="text" name="hr_remark" id="dd_hr_remark" class="form-control">
                            </div>
                        </div>
                    @endcan

                    <button type="submit" class="btn btn-primary btn-sm" id="ddSubmitBtn">{{__('Save')}}</button>
                </form>
            </div>

            <!-- 80DDB → Section 128 -->
            <div class="tab-pane fade" id="Old_80DDB" role="tabpanel" aria-labelledby="old-80ddb-tab">
                <h4>Section 128 – Income Tax Act 2025 <small class="text-muted">(was Section 80DDB – 1961 Act)</small>
                </h4>
                <hr>
                <div class="alert alert-info">Treatment of specified diseases (cancer, dementia, etc.). Limit:
                    <strong>₹40,000</strong> (or ₹1,00,000 for senior citizens).</div>

                <form id="ddbForm" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id" id="ddb_id">
                    <input type="hidden" name="section" value="80DDB">
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>{{__('User Type')}}</label>
                            <select name="user_type" id="ddb_user_type" class="form-control" required>
                                <option value="self">{{__('Self')}}</option>
                                <option value="dependent">{{__('Dependent')}}</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('Name of Specified Disease')}}</label>
                            <select name="disease_name" id="ddb_disease_name" class="form-control" required>
                                <option value="dementia">{{__('Dementia')}}</option>
                                <option value="dystonia_musculorum_deformans">{{__('Dystonia Musculorum Deformans')}}</option>
                                <option value="motor_neuron_disease">{{__('Motor Neuron Disease')}}</option>
                                <option value="ataxia">{{__('Ataxia')}}</option>
                                <option value="chorea">{{__('Chorea')}}</option>
                                <option value="hemiballismus">{{__('Hemiballismus')}}</option>
                                <option value="aphasia">{{__('Aphasia')}}</option>
                                <option value="parkinsons_disease">{{__("Parkinson's Disease")}}</option>
                                <option value="malignant_cancers">{{__('Malignant Cancers')}}</option>
                                <option value="aids">{{__('Full Blown Acquired Immuno-Deficiency Syndrome (AIDS)')}}</option>
                                <option value="chronic_renal_failure">{{__('Chronic Renal Failure')}}</option>
                                <option value="hematological_disorders">{{__('Hematological Disorders')}}</option>
                                <option value="hemophilia">{{__('Hemophilia')}}</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('Amount')}}</label>
                            <input type="number" step="0.01" name="amount" id="ddb_amount" class="form-control" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>{{__('Attachment')}}</label>
                            <input type="file" name="attachment" id="ddb_attachment" class="form-control">
                            <div id="ddb_attachment_link" class="mt-1 small"></div>
                        </div>
                    </div>
                    <div id="ddb_status_badge" class="mb-2"></div>

                    @can('modify-details-employee')
                        <div class="row ddb-hr-only mt-2" style="display:none;">
                            <div class="col-md-4 form-group">
                                <label>{{__('Approved Amount')}}</label>
                                <input type="number" step="0.01" name="approved_amount" id="ddb_approved_amount" class="form-control">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('Status')}}</label>
                                <select name="status" id="ddb_status" class="form-control">
                                    <option value="draft">Draft</option>
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('HR Remark')}}</label>
                                <input type="text" name="hr_remark" id="ddb_hr_remark" class="form-control">
                            </div>
                        </div>
                    @endcan

                    <button type="submit" class="btn btn-primary btn-sm" id="ddbSubmitBtn">{{__('Save')}}</button>
                </form>
            </div>

            <!-- 80E → Section 129 -->
            <div class="tab-pane fade" id="Old_80E" role="tabpanel" aria-labelledby="old-80e-tab">
                <h4>Section 129 – Income Tax Act 2025 <small class="text-muted">(was Section 80E – 1961 Act)</small>
                </h4>
                <hr>
                <div class="alert alert-info">Education loan interest. <strong>No upper limit</strong>. Available for 8
                    years or until interest is fully repaid.</div>

                <form id="eForm" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id" id="e_id">
                    <input type="hidden" name="section" value="80E">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>{{__('Loan Taken From (Bank / Institution Name)')}}</label>
                            <input type="text" name="loan_from" id="e_loan_from" class="form-control" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{__('Loan Account No. / Institution Reference No.')}}</label>
                            <input type="text" name="loan_account_no" id="e_loan_account_no" class="form-control" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>{{__('Date of Loan')}}</label>
                            <input type="date" name="loan_date" id="e_loan_date" class="form-control" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('Total Loan Amount')}}</label>
                            <input type="number" step="0.01" name="total_loan_amount" id="e_total_loan_amount" class="form-control" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('Loan Outstanding Amount')}}</label>
                            <input type="number" step="0.01" name="loan_outstanding_amount" id="e_loan_outstanding_amount" class="form-control">
                        </div>
                    </div>
                    <div id="e_status_badge" class="mb-2"></div>

                    @can('modify-details-employee')
                        <div class="row e-hr-only mt-2" style="display:none;">
                            <div class="col-md-4 form-group">
                                <label>{{__('Approved Amount')}}</label>
                                <input type="number" step="0.01" name="approved_amount" id="e_approved_amount" class="form-control">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('Status')}}</label>
                                <select name="status" id="e_status" class="form-control">
                                    <option value="draft">Draft</option>
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('HR Remark')}}</label>
                                <input type="text" name="hr_remark" id="e_hr_remark" class="form-control">
                            </div>
                        </div>
                    @endcan

                    <button type="submit" class="btn btn-primary btn-sm" id="eSubmitBtn">{{__('Save')}}</button>
                </form>
            </div>

            <!-- 80G → Section 133 -->
            <div class="tab-pane fade" id="Old_80G" role="tabpanel" aria-labelledby="old-80g-tab">
                <h4>Section 133 – Income Tax Act 2025 <small class="text-muted">(was Section 80G – 1961 Act)</small>
                </h4>
                <hr>
                <div class="alert alert-info">Donations to approved charities/funds. 50% or 100% deduction depending on
                    the fund. Cash limit capped at <strong>₹2,000</strong> per donation.</div>

                @php
                    $donationCategories = [
                        '80G100' => ['label' => __('80G (100%)'), 'table' => 'section80g100-table'],
                        '80G50' => ['label' => __('80G (50%)'), 'table' => 'section80g50-table'],
                        '80G50OTHER' => ['label' => __('80G (Other 50%)'), 'table' => 'section80g50other-table'],
                    ];
                @endphp

                @foreach($donationCategories as $sectionKey => $category)
                    <h5 class="mt-3">{{ $category['label'] }}</h5>
                    <div class="mb-2">
                        @if(auth()->user()->can('store-details-employee') || auth()->user()->id == $employee->id)
                            <button class="btn btn-primary btn-sm add-80g" data-section="{{ $sectionKey }}">
                                <i class="fa fa-plus"></i> {{__('Add Donation')}}
                            </button>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="{{ $category['table'] }}">
                            <thead>
                                <tr>
                                    <th>{{__('Name of Donee')}}</th>
                                    <th>{{__('City')}}</th>
                                    <th>{{__('State')}}</th>
                                    <th>{{__('Amount')}}</th>
                                    <th>{{__('Don. in Cash')}}</th>
                                    <th>{{__('Don. in Other Mode')}}</th>
                                    <th>{{__('Status')}}</th>
                                    <th>{{__('Action')}}</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                @endforeach
            </div>

            <!-- 80TTA (section number not yet mapped; retaining old reference) -->
            <div class="tab-pane fade" id="Old_80TTA" role="tabpanel" aria-labelledby="old-80tta-tab">
                <h4>Section 80TTA – Savings Account Interest <small class="text-muted">(1961 Act reference retained for
                        FY 2025-26 filing)</small></h4>
                <hr>
                <div class="alert alert-info">Savings bank account interest deduction. Limit: <strong>₹10,000</strong>.
                    For individuals below 60 years. Senior citizens should use Section 80TTB instead. Coming soon!</div>
            </div>

            <!-- 80TTB — UPDATED limit ₹1L -->
            <div class="tab-pane fade" id="Old_80TTB" role="tabpanel" aria-labelledby="old-80ttb-tab">
                <h4>Section 80TTB – Senior Citizens' Interest Income</h4>
                <hr>
                <div class="alert alert-warning">
                    <strong>⚡ Budget 2026 Update:</strong> Limit raised from <strong>₹50,000 → ₹1,00,000</strong> per
                    year. Covers savings accounts, FDs, RDs, and post office deposits. Old regime only.
                </div>
                <div class="alert alert-info">Interest income deduction for senior citizens (60+). Limit:
                    <strong>₹1,00,000</strong> (effective FY 2026-27). Coming soon!</div>
            </div>

            <!-- 24(b) -->
            <div class="tab-pane fade" id="Old_24B" role="tabpanel" aria-labelledby="old-24b-tab">
                <h4>Section 24(b) – Home Loan Interest <small class="text-muted">(1961 Act / equivalent in IT Act
                        2025)</small></h4>
                <hr>
                <div class="alert alert-info">Home loan interest deduction. Up to <strong>₹2 lakh</strong> per year for
                    self-occupied property. Unchanged. Let-out property: actual interest (no cap). Coming soon!</div>
            </div>

            <!-- LTA -->
            <div class="tab-pane fade" id="Old_LTA" role="tabpanel" aria-labelledby="old-lta-tab">
                <h4>LTA – Leave Travel Allowance <small class="text-muted">(Schedule II, Income Tax Act 2025)</small>
                </h4>
                <hr>
                <div class="alert alert-info">Travel exemption for domestic trips within salary structure. Claimable
                    twice in a block of 4 years. Old regime only. Coming soon!</div>
            </div>

            <!-- Standard Deduction -->
            <div class="tab-pane fade" id="Old_StandardDeduction" role="tabpanel"
                aria-labelledby="old-standard-deduction-tab">
                <h4>Standard Deduction – Salaried &amp; Pensioners</h4>
                <hr>
                <div class="alert alert-warning">
                    <strong>Note:</strong> Standard deduction is <strong>₹50,000</strong> under the Old Regime and
                    <strong>₹75,000</strong> under the New Regime (FY 2025-26 onwards).
                </div>
                <div class="alert alert-info">Flat deduction on salary/pension income. No bills or proofs required.
                    Coming soon!</div>
            </div>

        </div>
    </div>
</div>

<!-- Section 123 (80C) Add/Edit Modal -->
<div id="section80cModal" tabindex="-1" role="dialog" aria-hidden="true" class="modal fade text-left">
    <div role="document" class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{__('Section 123 (80C) Investment')}}</h5>
                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span
                        aria-hidden="true">×</span></button>
            </div>
            <div class="modal-body">
                <form id="section80cForm" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id" id="s80c_id">
                    <input type="hidden" name="section" value="80C">
                    <div class="form-group">
                        <label>{{__('Description')}}</label>
                        <input type="text" name="description" id="s80c_description" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>{{__('Amount')}}</label>
                        <input type="number" step="0.01" name="amount" id="s80c_amount" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>{{__('Document Number')}}</label>
                        <input type="text" name="document_number" id="s80c_document_number" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>{{__('Attachment')}}</label>
                        <input type="file" name="attachment" id="s80c_attachment" class="form-control">
                    </div>

                    @can('modify-details-employee')
                        <div class="row s80c-hr-only mt-2" style="display:none;">
                            <div class="col-md-4 form-group">
                                <label>{{__('Approved Amount')}}</label>
                                <input type="number" step="0.01" name="approved_amount" id="s80c_approved_amount"
                                    class="form-control">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('Status')}}</label>
                                <select name="status" id="s80c_status" class="form-control">
                                    <option value="draft">Draft</option>
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('HR Remark')}}</label>
                                <input type="text" name="hr_remark" id="s80c_hr_remark" class="form-control">
                            </div>
                        </div>
                    @endcan

                    <div class="form-group mt-2 text-right">
                        <button type="submit" class="btn btn-primary" id="section80cSubmitBtn">{{__('Save')}}</button>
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
                <h5 id="section80gModalLabel" class="modal-title">{{__('80G Donation')}}</h5>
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
                            <label>{{__('Name of Donee')}}</label>
                            <select name="donee_name" id="s80g_donee_name" class="form-control" required>
                                <option value="family_planning">{{__('Donation for the purpose of promoting family planning')}}</option>
                                <option value="sports_infra">{{__('Donation for sponsorship/development of infrastructure for games to notified institution')}}</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 form-group">
                            <label>{{__('Address')}}</label>
                            <input type="text" name="donee_address" id="s80g_donee_address" class="form-control" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('City')}}</label>
                            <input type="text" name="donee_city" id="s80g_donee_city" class="form-control" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('PIN')}}</label>
                            <input type="text" name="donee_pin" id="s80g_donee_pin" class="form-control" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('State')}}</label>
                            <input type="text" name="donee_state" id="s80g_donee_state" class="form-control" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>{{__('Amount')}}</label>
                            <input type="number" step="0.01" name="amount" id="s80g_amount" class="form-control" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('Donation in Other Mode')}}</label>
                            <input type="number" step="0.01" name="donation_other_mode" id="s80g_donation_other_mode" class="form-control">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('Donation in Cash')}} <small class="text-muted">({{__('max ₹2,000')}})</small></label>
                            <input type="number" step="0.01" max="2000" name="donation_cash" id="s80g_donation_cash" class="form-control">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>{{__('PAN of Donee')}}</label>
                            <input type="text" name="pan_of_donee" id="s80g_pan_of_donee" class="form-control">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('Transaction Reference Number')}}</label>
                            <input type="text" name="transaction_reference_number" id="s80g_transaction_reference_number" class="form-control">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>{{__('IFSC Code')}}</label>
                            <input type="text" name="ifsc_code" id="s80g_ifsc_code" class="form-control">
                        </div>
                    </div>

                    @can('modify-details-employee')
                        <div class="row s80g-hr-only mt-2" style="display:none;">
                            <div class="col-md-4 form-group">
                                <label>{{__('Approved Amount')}}</label>
                                <input type="number" step="0.01" name="approved_amount" id="s80g_approved_amount"
                                    class="form-control">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('Status')}}</label>
                                <select name="status" id="s80g_status" class="form-control">
                                    <option value="draft">Draft</option>
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>{{__('HR Remark')}}</label>
                                <input type="text" name="hr_remark" id="s80g_hr_remark" class="form-control">
                            </div>
                        </div>
                    @endcan

                    <div class="form-group mt-2 text-right">
                        <button type="submit" class="btn btn-primary" id="section80gSubmitBtn">{{__('Save')}}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function () {
        var canModify = @can('modify-details-employee') true @else false @endcan;
        var isSelf = {{ auth()->user()->id == $employee->id ? 'true' : 'false' }};
        var oldRegimeData = [];

        function statusBadge(status) {
            var cls = { draft: 'secondary', pending: 'warning', approved: 'success', rejected: 'danger' }[status] || 'secondary';
            return '<span class="badge badge-' + cls + '">' + status + '</span>';
        }

        function attachmentLink(item) {
            if (!item.attachment) return 'N/A';
            return '<a href="{{ url('staff/old_regime_declaration/download') }}/' + item.id + '" target="_blank">{{__('View')}}</a>';
        }

        function isEditable(item) {
            if (canModify) return true;
            return item.status === 'draft' || item.status === 'pending';
        }

        function loadOldRegimeDeclarations() {
            $.ajax({
                url: "{{ route('old_regime_declaration.index', $employee->id) }}",
                type: "GET",
                success: function (response) {
                    oldRegimeData = response.data || [];
                    renderSection80C();
                    renderSection80G('80G100', 'section80g100-table');
                    renderSection80G('80G50', 'section80g50-table');
                    renderSection80G('80G50OTHER', 'section80g50other-table');
                    renderSingle('80CCD1', 'ccd1');
                    renderSingle('80CCD1B', 'ccd1b');
                    renderSingle('80D', 'd');
                    renderSingle('80DD', 'dd');
                    renderSingle('80DDB', 'ddb');
                    renderSingle('80E', 'e');
                    renderCombinedTotal();
                    calculateSection80D();
                    calculateSection80DD();
                }
            });
        }

        // ---- Section 80C (multiple records) ----
        function renderSection80C() {
            var rows = oldRegimeData.filter(function (i) { return i.section === '80C'; });
            var $tbody = $('#section80c-table tbody');
            $tbody.empty();

            rows.forEach(function (item) {
                var actionBtns = '';
                if (isEditable(item)) {
                    actionBtns += '<button class="btn btn-sm btn-info edit-80c" data-id="' + item.id + '"><i class="fa fa-edit"></i></button> ';
                }
                if (item.status === 'draft' || item.status === 'pending') {
                    actionBtns += '<button class="btn btn-sm btn-danger delete-80c" data-id="' + item.id + '"><i class="fa fa-trash"></i></button>';
                }

                var row = '<tr>' +
                    '<td>' + (item.description || '') + '</td>' +
                    '<td>' + (item.document_number || '') + '</td>' +
                    '<td>' + item.amount + '</td>' +
                    '<td>' + attachmentLink(item) + '</td>' +
                    '<td>' + statusBadge(item.status) + (item.hr_remark ? '<br><small>' + item.hr_remark + '</small>' : '') + '</td>' +
                    '<td>' + actionBtns + '</td>' +
                    '</tr>';
                $tbody.append(row);
            });
        }

        $('#add80cBtn').on('click', function () {
            $('#section80cForm')[0].reset();
            $('#section80cForm :input').prop('disabled', false);
            $('#s80c_id').val('');
            $('.s80c-hr-only').hide();
            $('#section80cSubmitBtn').show();
            $('#section80cModal').modal('show');
        });

        $(document).on('click', '.edit-80c', function () {
            var id = $(this).data('id');
            var item = oldRegimeData.find(function (i) { return i.id == id; });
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

        $(document).on('click', '.delete-80c', function () {
            if (!confirm("{{__('Are you sure?')}}")) return;
            var id = $(this).data('id');
            $.ajax({
                url: "{{ url('staff/old_regime_declaration/delete') }}/" + id,
                type: "DELETE",
                data: { _token: "{{ csrf_token() }}" },
                success: function (response) {
                    if (response.success) {
                        loadOldRegimeDeclarations();
                    } else {
                        alert(response.error);
                    }
                }
            });
        });

        $('#section80cForm').on('submit', function (e) {
            e.preventDefault();
            var id = $('#s80c_id').val();
            var url = id ? "{{ url('staff/old_regime_declaration/update') }}/" + id : "{{ route('old_regime_declaration.store', $employee->id) }}";
            var formData = new FormData(this);

            $.ajax({
                url: url,
                type: "POST",
                data: formData,
                contentType: false,
                processData: false,
                success: function (response) {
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

        // ---- Section 80G (100% / 50% / Other 50%, multiple records each) ----
        var donationLabels = {
            family_planning: "{{__('Family Planning')}}",
            sports_infra: "{{__('Sports Infrastructure')}}"
        };

        function renderSection80G(section, tableId) {
            var rows = oldRegimeData.filter(function (i) { return i.section === section; });
            var $tbody = $('#' + tableId + ' tbody');
            $tbody.empty();

            rows.forEach(function (item) {
                var actionBtns = '';
                if (isEditable(item)) {
                    actionBtns += '<button class="btn btn-sm btn-info edit-80g" data-id="' + item.id + '"><i class="fa fa-edit"></i></button> ';
                }
                if (item.status === 'draft' || item.status === 'pending') {
                    actionBtns += '<button class="btn btn-sm btn-danger delete-80g" data-id="' + item.id + '"><i class="fa fa-trash"></i></button>';
                }

                var row = '<tr>' +
                    '<td>' + (donationLabels[item.donee_name] || item.donee_name || '') + '</td>' +
                    '<td>' + (item.donee_city || '') + '</td>' +
                    '<td>' + (item.donee_state || '') + '</td>' +
                    '<td>' + item.amount + '</td>' +
                    '<td>' + (item.donation_cash || 0) + '</td>' +
                    '<td>' + (item.donation_other_mode || 0) + '</td>' +
                    '<td>' + statusBadge(item.status) + (item.hr_remark ? '<br><small>' + item.hr_remark + '</small>' : '') + '</td>' +
                    '<td>' + actionBtns + '</td>' +
                    '</tr>';
                $tbody.append(row);
            });
        }

        $(document).on('click', '.add-80g', function () {
            var section = $(this).data('section');
            $('#section80gForm')[0].reset();
            $('#section80gForm :input').prop('disabled', false);
            $('#s80g_id').val('');
            $('#s80g_section').val(section);
            $('.s80g-hr-only').hide();
            $('#section80gSubmitBtn').show();
            $('#section80gModalLabel').text('{{__('80G Donation')}} - ' + section);
            $('#section80gModal').modal('show');
        });

        $(document).on('click', '.edit-80g', function () {
            var id = $(this).data('id');
            var item = oldRegimeData.find(function (i) { return i.id == id; });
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

            $('#section80gModalLabel').text('{{__('80G Donation')}} - ' + item.section);
            $('#section80gModal').modal('show');
        });

        $(document).on('click', '.delete-80g', function () {
            if (!confirm("{{__('Are you sure?')}}")) return;
            var id = $(this).data('id');
            $.ajax({
                url: "{{ url('staff/old_regime_declaration/delete') }}/" + id,
                type: "DELETE",
                data: { _token: "{{ csrf_token() }}" },
                success: function (response) {
                    if (response.success) {
                        loadOldRegimeDeclarations();
                    } else {
                        alert(response.error);
                    }
                }
            });
        });

        $('#section80gForm').on('submit', function (e) {
            e.preventDefault();
            var id = $('#s80g_id').val();
            var url = id ? "{{ url('staff/old_regime_declaration/update') }}/" + id : "{{ route('old_regime_declaration.store', $employee->id) }}";
            var formData = new FormData(this);

            $.ajax({
                url: url,
                type: "POST",
                data: formData,
                contentType: false,
                processData: false,
                success: function (response) {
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

        // ---- Single-record sections: 80CCD1 / 80CCD1B / 80D / 80DD / 80DDB / 80E ----
        var singleFieldMap = {
            ccd1: ['amount'],
            ccd1b: ['pran_number', 'amount'],
            d: ['premium_self_amount', 'premium_parent_amount', 'checkup_self_amount', 'checkup_parent_amount',
                'medical_exp_self_amount', 'medical_exp_parent_amount'],
            dd: ['nature_of_disability', 'type_of_disability', 'dependent_type', 'dependent_pan', 'dependent_aadhar',
                'form_10ia_date', 'form_10ia_ack_no', 'udid_number'],
            ddb: ['user_type', 'disease_name', 'amount'],
            e: ['loan_from', 'loan_account_no', 'loan_date', 'total_loan_amount', 'loan_outstanding_amount']
        };

        function renderSingle(section, prefix) {
            var item = oldRegimeData.find(function (i) { return i.section === section; });
            var fields = singleFieldMap[prefix];

            $('#' + prefix + '_id').val(item ? item.id : '');
            fields.forEach(function (field) {
                $('#' + prefix + '_' + field).val(item ? item[field] : '');
            });

            if (prefix === 'd') {
                $('#d_is_senior_citizen').prop('checked', item ? !!item.is_senior_citizen : false);
                $('#d_is_family_senior_citizen').prop('checked', item ? !!item.is_family_senior_citizen : false);
            }

            $('#' + prefix + '_attachment_link').html(item ? attachmentLink(item) : '');
            $('#' + prefix + '_status_badge').html(item ? statusBadge(item.status) + (item.hr_remark ? ' <small>' + item.hr_remark + '</small>' : '') : '');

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
        }

        function bindSingleFormSubmit(prefix) {
            $('#' + prefix + 'Form').on('submit', function (e) {
                e.preventDefault();
                var id = $('#' + prefix + '_id').val();
                var url = id ? "{{ url('staff/old_regime_declaration/update') }}/" + id : "{{ route('old_regime_declaration.store', $employee->id) }}";
                var formData = new FormData(this);

                $.ajax({
                    url: url,
                    type: "POST",
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function (response) {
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
        bindSingleFormSubmit('d');
        bindSingleFormSubmit('dd');
        bindSingleFormSubmit('ddb');
        bindSingleFormSubmit('e');

        // ---- Section 80D: auto-total the declared amount ----
        function calculateSection80D() {
            var total = 0;
            $('.d-calc').each(function () { total += parseFloat($(this).val()) || 0; });
            $('#d_amount').val(total.toFixed(2));
            $('#d_amount_display').val(total.toFixed(2));
        }

        $('.d-calc').on('input change', calculateSection80D);

        // ---- Section 80DD: flat deduction based on nature of disability ----
        function calculateSection80DD() {
            var nature = $('#dd_nature_of_disability').val();
            $('#dd_amount').val(nature === 'severe' ? 125000 : 75000);
        }

        $('#dd_nature_of_disability').on('change', calculateSection80DD);

        // ---- Combined 80C + 80CCD1 total (₹1,50,000 limit) ----
        function renderCombinedTotal() {
            var LIMIT = 150000;
            var total80c = oldRegimeData.filter(function (i) { return i.section === '80C'; })
                .reduce(function (sum, i) { return sum + parseFloat(i.amount || 0); }, 0);
            var ccd1 = oldRegimeData.find(function (i) { return i.section === '80CCD1'; });
            var totalCcd1 = ccd1 ? parseFloat(ccd1.amount || 0) : 0;
            var combined = total80c + totalCcd1;
            var pct = Math.min(100, (combined / LIMIT) * 100);

            $('#combined_80c_total').text('₹' + combined.toFixed(2));
            $('#combined_80c_progress').css('width', pct + '%').toggleClass('bg-danger', combined > LIMIT);
        }

        if (canModify || isSelf) {
            loadOldRegimeDeclarations();
        }
    });
</script>