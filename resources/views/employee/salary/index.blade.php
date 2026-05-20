<div class="row">
    <div class="col-md-3">
        @can('view-details-employee')
            <ul class="nav nav-tabs vertical" id="salarySubTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="set_salary-tab" data-toggle="tab" href="#Salary" role="tab"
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
                <li class="nav-item">
                    <a class="nav-link" href="#Salary_bonus" id="other_payment-tab" data-toggle="tab" role="tab"
                       aria-controls="Salary_bonus" aria-selected="false">{{ __('Bonus') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#Salary_arrear" id="salary_arrear-tab" data-toggle="tab" role="tab"
                       aria-controls="Salary_arrear" aria-selected="false">{{ __('Arrear') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#Salary_commission" id="salary_commission-tab" data-toggle="tab" role="tab"
                       aria-controls="Salary_commission" aria-selected="false">{{ __('Commission') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#Salary_deduction" id="salary_deduction-tab" data-toggle="tab" role="tab"
                       aria-controls="Salary_deduction" aria-selected="false">{{ __('Leave Deduction') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#Salary_overtime" id="salary_overtime-tab" data-toggle="tab" role="tab"
                       aria-controls="Salary_overtime" aria-selected="false">{{ __('OT Earning Component') }}</a>
                </li>
            </ul>
        @endcan
    </div>

    <div class="col-md-9">
        <div class="tab-content" id="myTabContent">
            @can('set-salary')
            <div class="tab-pane fade show active" id="Salary" role="tabpanel" aria-labelledby="set_salary-tab">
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

            <div class="tab-pane fade" id="Salary_bonus" role="tabpanel" aria-labelledby="other_payment-tab">
                {{ __('Monthly Bonus') }}
                <hr>
                @include('employee.salary.other_payment.index')
            </div>

            <div class="tab-pane fade" id="Salary_arrear" role="tabpanel" aria-labelledby="salary_arrear-tab">
                {{ __('Arrear') }}
                <hr>
                @include('employee.salary.arrear.index')
            </div>

            <div class="tab-pane fade" id="Salary_commission" role="tabpanel" aria-labelledby="salary_commission-tab">
                {{ __('Commission') }}
                <hr>
                @include('employee.salary.commission.index')
            </div>

            <div class="tab-pane fade" id="Salary_deduction" role="tabpanel" aria-labelledby="salary_deduction-tab">
                {{ __('Leave Deduction') }}
                <hr>
                @include('employee.salary.deduction.index')
            </div>

            <div class="tab-pane fade" id="Salary_overtime" role="tabpanel" aria-labelledby="salary_overtime-tab">
                {{ __('OT Earning Component') }}
                <hr>
                @include('employee.salary.overtime.index')
            </div>
        </div>
    </div>
</div>
