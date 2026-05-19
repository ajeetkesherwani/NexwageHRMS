<section id="employee-payroll-perquisites-root">
    <div class="alert alert-info py-2">
        <strong>{{ __('Company') }}:</strong> <span id="ps_perq_company">—</span> &nbsp;|&nbsp;
        <strong>{{ __('Employee branch') }}:</strong> <span id="ps_perq_branch">—</span>
        <br><small>{{ __('Map perquisites with amount and duration (from–to month-year).') }}</small>
    </div>

    <div class="mb-2">
        <button type="button" id="ps_perq_reload" class="btn btn-outline-primary btn-sm">{{ __('Reload from branch masters') }}</button>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-bordered" id="ps_perquisite_table">
            <thead class="thead-light">
                <tr>
                    <th width="40"><input type="checkbox" id="ps_all_perquisites"></th>
                    <th>{{ __('Perquisite') }}</th>
                    <th>{{ __('Category') }}</th>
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
    <button type="button" id="ps_save_perquisites" class="btn btn-success mt-3">{{ __('Save perquisites') }}</button>
    @endcan
    <span id="ps_perq_result" class="d-block mt-2"></span>
</section>

@include('employee.salary.partials.payroll_mapping_script', ['psSection' => 'perquisites'])
