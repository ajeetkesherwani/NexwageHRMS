<div class="row">
    <div class="col-md-3">
        @can('view-details-employee')
            <ul class="nav nav-tabs vertical" id="salarySubTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="salary-tab" data-toggle="tab" href="#Salary" role="tab"
                       aria-controls="Salary" aria-selected="true">{{ __('Basic Salary') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#Payroll_allowances" id="payroll_allowances-tab"
                       data-toggle="tab" data-target="#Payroll_allowances" role="tab"
                       aria-controls="Payroll_allowances" aria-selected="false">{{ __('Allowances') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#Payroll_perquisites" id="payroll_perquisites-tab"
                       data-toggle="tab" data-target="#Payroll_perquisites" role="tab"
                       aria-controls="Payroll_perquisites" aria-selected="false">{{ __('Perquisites') }}</a>
                </li>
            </ul>
        @endcan
    </div>

    <div class="col-md-9">
        <div class="tab-content" id="myTabContent">
            @can('set-salary')
            <div class="tab-pane fade show active" id="Salary" role="tabpanel" aria-labelledby="salary-tab">
                {{ __('All Basic Salary') }}
                <hr>
                @include('employee.salary.basic.index')
            </div>
            @endcan

            <div class="tab-pane fade" id="Payroll_allowances" role="tabpanel" aria-labelledby="payroll_allowances-tab">
                {{ __('Allowances') }}
                <hr>
                @include('employee.salary.payroll_allowances')
            </div>

            <div class="tab-pane fade" id="Payroll_perquisites" role="tabpanel" aria-labelledby="payroll_perquisites-tab">
                {{ __('Perquisites') }}
                <hr>
                @include('employee.salary.payroll_perquisites')
            </div>
        </div>
    </div>
</div>
