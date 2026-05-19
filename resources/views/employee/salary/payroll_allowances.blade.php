<section id="employee-payroll-allowances-root">
    <div class="alert alert-info py-2">
        <strong>{{ __('Company') }}:</strong> <span id="ps_allow_company">—</span> &nbsp;|&nbsp;
        <strong>{{ __('Employee branch') }}:</strong> <span id="ps_allow_branch">—</span> &nbsp;|&nbsp;
        <strong>{{ __('Designation') }}:</strong> <span id="ps_allow_designation">—</span>
        <br>
        <span id="ps_hra_context" class="d-block mt-1 small"></span>
        <small>{{ __('Map branch allowances with amount and duration (from–to month-year). Amount must be > 0 and cannot exceed branch max.') }}</small>
    </div>

    <div class="row mb-3">
        <div class="col-md-5">
            <label>{{ __('Salary structure') }}</label>
            <select id="ps_structure_id" class="form-control">
                <option value="">{{ __('None') }}</option>
            </select>
        </div>
        <div class="col-md-7 d-flex align-items-end">
            <button type="button" id="ps_allow_reload" class="btn btn-outline-primary btn-sm">{{ __('Reload from branch masters') }}</button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-bordered" id="ps_allowance_table">
            <thead class="thead-light">
                <tr>
                    <th width="40"><input type="checkbox" id="ps_all_allowances" title="{{ __('Assign') }}"></th>
                    <th>{{ __('Component') }}</th>
                    <th>{{ __('Frequency') }}</th>
                    <th>{{ __('Branch max') }}</th>
                    <th style="min-width:110px">{{ __('Duration from') }} *</th>
                    <th style="min-width:110px">{{ __('Duration to') }} *</th>
                    <th style="min-width:130px">{{ __('Assigned amount') }}</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    @can('modify-details-employee')
    <button type="button" id="ps_save_allowances" class="btn btn-success mt-3">{{ __('Save allowances') }}</button>
    @endcan
    <span id="ps_allow_result" class="d-block mt-2"></span>
</section>

@include('employee.salary.partials.payroll_mapping_script', ['psSection' => 'allowances'])
