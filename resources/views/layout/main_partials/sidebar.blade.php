@php
$general_settings = \App\Models\GeneralSetting::where('id', '1')->first();
@endphp
<nav class="side-navbar">
    <div class="sidebar-user-info text-center pt-4 pb-3">
        @if(!empty(auth()->user()->profile_photo))
        <img src="{{ asset('uploads/profile_photos/' . auth()->user()->profile_photo) }}" alt="Profile"
            class="img-fluid " style="width: 90%; height:50px; margin: 0 auto;">
        @else
        <img src="{{ asset('uploads/profile_photos/avatar.jpg') }}" alt="Profile" class="img-fluid "
            style="width: 90%; height:50px; margin: 0 auto;">
        @endif
        <h5 class="mt-2 mb-0">{{ auth()->user()->first_name }}</h5>
    </div>
    <div class="main-menu">
        <ul id="side-main-menu" class="side-menu list-unstyled">

            @if(auth()->user()->role_users_id == 1)
            <li class="{{ (request()->is('admin/dashboard*')) ? 'active' : '' }}"><a
                    href="{{route('admin.dashboard')}}"> <i
                        class="dripicons-meter"></i><span>{{trans('file.Dashboard')}}</span></a>
            </li>
            @else
            <li class="{{ (request()->is('employee/dashboard*')) ? 'active' : '' }}"><a
                    href="{{url('/employee/dashboard')}}"> <i
                        class="dripicons-meter"></i><span>{{trans('file.Dashboard')}}</span></a>
            </li>
            @endif

            @can('user')
            <li
                class="has-dropdown @if(request()->is('user*')){{ (request()->is('user*')) ? 'active' : '' }}@elseif(request()->is('add-user*')){{ (request()->is('add-user*')) ? 'active' : '' }}@endif">
                @if(auth()->user()->can('view-user'))
                <a href="#users" aria-expanded="false" data-toggle="collapse">
                    <i class="dripicons-user"></i>
                    <span>{{trans('file.User')}}</span>
                </a>
                @endif
                <ul id="users" class="collapse list-unstyled ">
                    @can('view-user')
                    <li id="users-menu"><a href="{{route('users-list')}}">{{__('Users List')}}</a></li>
                    @endcan
                    {{-- @can('role-access-user')
                        <li id="user-roles"><a href={{route('user-roles')}}>{{__('User Roles and Access')}}</a>
            </li>
            @endcan --}}
            <!-- @can('role-access-user')
                                                                            <li id="user-roles"><a
                                                                                        href={{route('user-roles')}}>{{__('Assign Role')}}</a></li>
                                                                        @endcan -->
            @can('last-login-user')
            <li id="user-last-login"><a href="{{route('login-info')}}">{{__('Users Last Login')}}</a>
            </li>
            @endcan

        </ul>
        </li>
        @endcan

        @can('view-details-employee')
        <li class="has-dropdown {{ (request()->is('staff*')) ? 'active' : '' }}">
            <a href="#employees" aria-expanded="false" data-toggle="collapse"> <i
                    class="dripicons-user-group"></i><span>{{trans('file.Employees')}}</span></a>
            <ul id="employees" class="collapse list-unstyled ">
                @can('view-details-employee')
                <li id="employee_list"><a href="{{route('employees.index')}}">{{__('Employee Lists')}}</a></li>
                @endcan
                @can('import-employee')
                <li id="user-import"><a href="{{route('employees.import')}}">{{__('Import Employees')}}</a>
                </li>
                @endcan
            </ul>
        </li>
        @endcan

        @can('customize-setting')
        <li class="has-dropdown {{ (request()->is('settings*')) ? 'active' : '' }}">


            @if(auth()->user()->canAny(['view-role', 'view-general-setting', 'access-language', 'access-variable_type', 'access-variable_method', 'view-payroll-components', 'view-allowance-master', 'view-perquisite-master', 'view-attendance-policies', 'view-ot-rules']))
            <a href="#Customize_settings" aria-expanded="false" data-toggle="collapse">
                <i class="dripicons-toggles"></i><span>{{__('Customize Setting')}}</span>
            </a>
            @endif
            {{-- <a href="#Customize_settings" aria-expanded="false" data-toggle="collapse">
                        <i class="dripicons-toggles"></i><span>{{__('Customize Setting')}}</span>
            </a> --}}

            <ul id="Customize_settings" class="collapse list-unstyled ">
                @can('view-role')
                <li id="roles"><a href="{{route('roles.index')}}">{{__('Roles and Access')}}</a></li>
                @endcan
                @can('view-general-setting')
                <li id="general_settings"><a
                        href="{{route('general_settings.index')}}">{{__('General Settings')}}</a>
                </li>
                @endcan

                <!-- @can('view-mail-setting')
                                                                            <li id="mail_setting"><a
                                                                                        href="{{route('setting.mail')}}">{{__('Mail Setting')}}</a>
                                                                            </li>
                                                                        @endcan -->

                <!-- @can('access-language')
                                                                            <li id="language_switch"><a
                                                                                        href="{{route('languages.translations.index','English')}}">{{__('Language Settings')}}</a>
                                                                            </li>
                                                                        @endcan -->

                @can('access-variable_type')
                <li id="variable_type"><a href="{{route('variables.index')}}">{{__('Variable Type')}}</a>
                </li>
                @endcan
                @can('view-payroll-components')
                <li id="salary_components"><a
                        href="{{ route('salary_components.index') }}">{{ __('Payroll Components') }}</a></li>
                @endcan
                @can('view-allowance-master')
                <li id="allowance_master"><a
                        href="{{ route('allowance_master.index') }}">{{ __('Allowance Master') }}</a></li>
                @endcan
                @can('view-perquisite-master')
                <li id="perquisite_definitions"><a
                        href="{{ route('perquisite_definitions.index') }}">{{ __('Perquisite Master') }}</a></li>
                @endcan
                {{-- <li id="designation_salary_defaults"><a
                                href="{{ route('designation_salary_defaults.index') }}">{{ __('Designation Salary Defaults')
                                }}</a>
        </li> --}}
        {{-- <li id="salary_structures"><a href="{{ route('salary_structures.index') }}">{{ __('Salary
                                Structure') }}</a></li> --}}
        {{-- <li id="employee_salary_assign"><a href="{{ route('employee_salary_assign.index') }}">{{
                                __('Assign Employee Salary') }}</a></li> --}}
        @can('access-variable_method')
        <li id="variable_method"><a href="{{route('variables_method.index')}}">{{__('Variable Method')}}</a>
        </li>
        @endcan
        @can('view-attendance-policies')
        <li id="attendance_policies"><a
                href="{{ route('attendance_policies.index') }}">{{ __('Attendance Policies') }}</a></li>
        @endcan
        @can('view-ot-rules')
        <li id="attendance_policy_ot_rules"><a
                href="{{ route('attendance_policy_ot_rules.index') }}">{{ __('OT Rules') }}</a></li>
        @endcan
        <!-- @can('view-general-setting')
                                                                            <li id="ip_setting"><a href="{{route('ip_setting.index')}}">{{__('IP Settings')}}</a></li>
                                                                        @endcan -->

        </ul>
        </li>
        @endcan

        @can('core_hr')
        <li class="has-dropdown {{ (request()->is('core_hr*')) ? 'active' : '' }}">

            @if(auth()->user()->can('view-promotion')||auth()->user()->can('view-award') || auth()->user()->can('view-travel')||auth()->user()->can('view-transfer')||auth()->user()->can('view-resignation')||auth()->user()->can('view-complaint')||auth()->user()->can('view-warning')||auth()->user()->can('view-termination'))
            <a href="#Core_hr" aria-expanded="false" data-toggle="collapse">
                <i class="dripicons-briefcase"></i><span>{{__('Core HR')}}</span>
            </a>
            @endcan

            <ul id="Core_hr" class="collapse list-unstyled">

                <!-- @can('view-promotion')
                <li id="promotion"><a
                        href="{{route('promotions.index')}}">{{trans('file.Promotion')}}</a>
                </li>
                @endcan -->
                @can('view-award')
                <li id="award"><a href="{{route('awards.index')}}">{{trans('file.Award')}}</a></li>
                <!-- @endcan
                @can('view-travel')
                <li id="travel"><a href="{{route('travels.index')}}">{{trans('file.Travel')}}</a></li>
                @endcan
                @can('view-transfer')
                <li id="transfer"><a href="{{route('transfers.index')}}">{{trans('file.Transfer')}}</a>
                </li>
                @endcan
                @can('view-resignation')
                <li id="resignation"><a
                        href="{{route('resignations.index')}}">{{trans('file.Resignations')}}</a>
                </li>
                @endcan
                @can('view-complaint')
                <li id="complaint"><a
                        href="{{route('complaints.index')}}">{{trans('file.Complaints')}}</a>
                </li>
                @endcan -->
                @can('view-warning')
                <li id="warning"><a href="{{route('warnings.index')}}">{{trans('file.Warnings')}}</a>
                </li>
                @endcan
                <!-- @can('view-termination')
                <li id="termination"><a
                        href="{{route('terminations.index')}}">{{trans('file.Terminations')}}</a>
                </li>
                @endcan -->
                @can('reimbursements')
                <li id="reimbursements"><a href="{{route('reimbursements.index')}}">{{__('Reimbursements')}}</a>
                </li>
                @endcan
                @can('expense-categories')
                <li id="reimbursement_categories"><a
                        href="{{url('reimbursement_categories')}}">{{__('Expense Categories')}}</a></li>
                @endcan

            </ul>
        </li>
        @endcan


        <!-- @if(auth()->user()->role_users_id == 1 || auth()->user()->can('core_hr'))
        <li
            class="has-dropdown {{ (request()->is('reimbursements*') || request()->is('reimbursement_categories*')) ? 'active' : '' }}">
            <a href="#Core_hr_menu" aria-expanded="false" data-toggle="collapse">
                <i class="dripicons-briefcase"></i><span>{{__('Core HR')}}</span>
            </a>
            <ul id="Core_hr_menu" class="collapse list-unstyled">
                <li id="reimbursements"><a href="{{route('reimbursements.index')}}">{{__('Reimbursements')}}</a>
                </li>
                <li id="reimbursement_categories"><a
                        href="{{url('reimbursement_categories')}}">{{__('Expense Categories')}}</a></li>
            </ul>
        </li> -->
        @else
        <li class="has-dropdown {{ (request()->is('employee-reimbursements*')) ? 'active' : '' }}">
            <a href="#Self_Service_menu" aria-expanded="false" data-toggle="collapse">
                <i class="dripicons-user"></i><span>{{__('Self Service')}}</span>
            </a>
            <ul id="Self_Service_menu" class="collapse list-unstyled">
                <li id="employee_reimbursements"><a
                        href="{{url('employee-reimbursements')}}">{{__('Reimbursements')}}</a></li>
            </ul>
        </li>
        @endif

        <li class="has-dropdown {{ (request()->is('organization*')) ? 'active' : '' }}"><a href="#Organization"
                aria-expanded="false" data-toggle="collapse">
                <i class="dripicons-view-thumb"></i><span>{{trans('file.Organization')}}</span></a>
            <ul id="Organization" class="collapse list-unstyled ">
                @can('view-company')
                <li id="company"><a href="{{route('companies.index')}}">{{trans('file.Branch')}}</a></li>
                <li id="financial_year"><a href="{{route('financial-years.index')}}">{{__('Financial Year')}}</a>
                </li>
                @endcan
                <!-- @can('view-sub-branch') -->
                <!-- <li id="sub-branch"><a href="{{route('sub-branches.index')}}">{{trans('file.Sub Branch')}}</a></li> -->
                <!-- @endcan -->
                @can('view-department')
                <li id="department"><a href="{{route('departments.index')}}">{{trans('file.Department')}}</a>
                </li>
                @endcan

                <!-- @if(auth()->user()->canAny(['view-payslip', 'view-automated-payroll-report', 'view-paylist', 'view-payroll-batch', 'view-deduction-preview', 'view-pt-slabs', 'view-tax-configuration']))
                <li class="has-dropdown {{ (request()->is('payroll*')) ? 'active' : '' }}">
                    <a href="#Payroll" aria-expanded="false" data-toggle="collapse">
                        <i class="dripicons-wallet"></i><span>{{ trans('file.Payroll') }}</span>
                    </a>
                    <ul id="Payroll" class="collapse list-unstyled ">
                        @can('view-payslip')
                        <li id="payroll_pay"><a
                                href="{{ route('payroll.index') }}">{{ __('Pay Salary & Generate Payslip') }}</a></li>
                        @endcan
                        @can('view-automated-payroll-report')
                        <li id="payroll_automated_report"><a
                                href="{{ route('payroll.automated-report.index') }}">{{ __('Automated Payroll Report') }}</a>
                        </li>
                        @endcan
                        @can('view-paylist')
                        <li id="payment_history"><a
                                href="{{ route('payment_history.index') }}">{{ __('Payment History') }}</a></li>
                        @endcan
                        @can('view-deduction-preview')
                        <li id="payroll_calculator"><a
                                href="{{ route('payroll.admin.calculator') }}">{{ __('Deduction Preview (PF/ESI/PT)') }}</a>
                        </li>
                        @endcan
                        @can('view-pt-slabs')
                        <li id="payroll_pt_slabs"><a href="{{ route('pt-slabs.index') }}">{{ __('PT Slabs Setup') }}</a>
                        </li>
                        @endcan
                        @can('view-tax-configuration')
                        <li id="payroll_tax_configurations"><a
                                href="{{ route('payroll.admin.tax-configurations.index') }}">{{ __('Tax Configurations') }}</a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endcan -->


                <li id="announcements"><a
                        href="{{route('announcements.index')}}">{{trans('file.Announcements')}}</a></li>



                <li id="company_policy"><a href="{{route('policy.index')}}">{{__('Company Policy')}}</a></li>

            </ul>
        </li>

        @can('timesheet')
        <li class="has-dropdown {{ (request()->is('timesheet*')) ? 'active' : '' }}">
            <a href="#Timesheets" aria-expanded="false" data-toggle="collapse">
                <i class="dripicons-clock"></i><span>{{trans('file.Timesheets')}}</span></a>
            <ul id="Timesheets" class="collapse list-unstyled ">
                @can('view-attendance')
                <li id="attendance"><a href="{{route('attendances.index')}}">{{trans('file.Attendances')}}</a>
                </li>
                <li id="date_wise_attendance"><a href="{{route('date_wise_attendances.index')}}">
                        {{__('Date wise Attendances')}}</a>
                </li>


                <li id="monthly_attendance"><a href="{{route('monthly_attendances.index')}}">
                        {{__('Monthly Attendances')}}</a>
                </li>
                @endcan

                @can('edit-attendance')
                <li id="update_attendance"><a href="{{route('update_attendances.index')}}">
                        {{__('Add/Update Attendances')}}</a>
                </li>
                @endcan

                @can('import-attendance')
                <li id="import_attendance"><a href="{{route('attendances.import')}}">
                        {{__('Import Attendances')}}</a>
                </li>
                @endcan
                @can('view-office_shift')
                <li id="office_shift"><a href="{{route('office_shift.index')}}">{{__('Office Shift')}}</a>
                </li>
                @endcan
                @can('view-holiday')
                <li id="holiday"><a href="{{route('holidays.index')}}">{{__('Manage Holiday')}}</a></li>
                @endcan
                @can('view-leave')
                <li id="leave"><a href="{{route('leaves.index')}}">{{__('Manage Leaves')}}</a></li>
                @endcan
                @can('approve-overtime')
                <li id="overtime_requests"
                    class="{{ (request()->is('timesheet/overtime-requests*')) ? 'active' : '' }}">
                    <a href="{{ route('overtime.index') }}">{{__('Overtime Requests')}}</a>
                </li>
                @endcan
            </ul>
        </li>
        @endcan

        @if(auth()->user()->canAny(['view-payslip', 'view-automated-payroll-report', 'view-paylist', 'view-payroll-batch', 'view-deduction-preview', 'view-pt-slabs', 'view-tax-configuration']))
        <li class="has-dropdown {{ (request()->is('payroll*')) ? 'active' : '' }}">
            <a href="#Payroll" aria-expanded="false" data-toggle="collapse">
                <i class="dripicons-wallet"></i><span>{{ trans('file.Payroll') }}</span>
            </a>
            <ul id="Payroll" class="collapse list-unstyled ">
                @can('view-payslip')
                <li id="payroll_pay"><a
                        href="{{ route('payroll.index') }}">{{ __('Pay Salary & Generate Payslip') }}</a></li>
                @endcan
                @can('view-automated-payroll-report')
                <li id="payroll_automated_report"><a
                        href="{{ route('payroll.automated-report.index') }}">{{ __('Automated Payroll Report') }}</a>
                </li>
                @endcan
                @can('view-paylist')
                <li id="payment_history"><a
                        href="{{ route('payment_history.index') }}">{{ __('Payment History') }}</a></li>
                @endcan
                @can('view-deduction-preview')
                <li id="payroll_calculator"><a
                        href="{{ route('payroll.admin.calculator') }}">{{ __('Deduction Preview (PF/ESI/PT)') }}</a>
                </li>
                @endcan
                @can('view-pt-slabs')
                <li id="payroll_pt_slabs"><a href="{{ route('pt-slabs.index') }}">{{ __('PT Slabs Setup') }}</a>
                </li>
                @endcan
                @can('view-tax-configuration')
                <li id="payroll_tax_configurations"><a
                        href="{{ route('payroll.admin.tax-configurations.index') }}">{{ __('Tax Configurations') }}</a>
                </li>
                @endcan
            </ul>
        </li>
        @endcan

        {{-- ===== Onboarding / Performance / Documents & Assets / Compliance / Admin (hrms_modules) ===== --}}
        @if(auth()->user()->canAny(['manage-onboarding', 'view-form16']))
        <li class="has-dropdown {{ (request()->is('hr/onboarding*') || request()->is('hr/form16*')) ? 'active' : '' }}">
            <a href="#Onboarding_menu" aria-expanded="false" data-toggle="collapse">
                <i class="dripicons-user-id"></i><span>{{ __('Onboarding') }}</span></a>
            <ul id="Onboarding_menu" class="collapse list-unstyled">
                @can('manage-onboarding')
                <li><a href="{{ route('hrms.offers.index') }}">{{ __('Offer Letters') }}</a></li>
                <li><a href="{{ route('hrms.onboarding.index') }}">{{ __('Onboarding & Documents') }}</a></li>
                <li><a href="{{ route('hrms.checklist.index') }}">{{ __('Pre-boarding Checklist') }}</a></li>
                <li><a href="{{ route('hrms.idcards.index') }}">{{ __('Digital ID Cards') }}</a></li>
                <li><a href="{{ route('hrms.probation.index') }}">{{ __('Probation & Confirmation') }}</a></li>
                @endcan
                @can('view-form16')
                <li><a href="{{ route('hrms.form16.index') }}">{{ __('Form 16 (Part B) & 12BA') }}</a></li>
                @endcan
            </ul>
        </li>
        @endif

        <li class="has-dropdown {{ request()->is('hr/performance*') ? 'active' : '' }}">
            <a href="#Performance_mgmt" aria-expanded="false" data-toggle="collapse">
                <i class="fa fa-bar-chart"></i><span>{{ __('Performance') }}</span></a>
            <ul id="Performance_mgmt" class="collapse list-unstyled">
                @can('manage-performance-reviews')
                <li><a href="{{ route('hrms.performance.dashboard') }}">{{ __('Rating Dashboard') }}</a></li>
                <li><a href="{{ route('hrms.performance.cycles') }}">{{ __('Appraisal Workflows') }}</a></li>
                @endcan
                @can('view-goal-tracking')
                <li><a href="{{ route('performance.goal-tracking.index') }}">{{ __('Goal Setting & Tracking') }}</a></li>
                @endcan
                @if(auth()->user()->canAny(['manage-performance-reviews', 'approve-increments']))
                <li><a href="{{ route('hrms.performance.increments') }}">{{ __('Promotions & Increments') }}</a></li>
                @endif
                <li><a href="{{ route('hrms.performance.my') }}">{{ __('Self & Peer Reviews') }}</a></li>
            </ul>
        </li>

        @if(auth()->user()->canAny(['manage-document-templates', 'manage-document-library', 'manage-asset-assignments', 'view-expiry-tracker']))
        <li class="has-dropdown {{ (request()->is('hr/document*') || request()->is('hr/asset*') || request()->is('hr/expiry*')) ? 'active' : '' }}">
            <a href="#Docs_assets_menu" aria-expanded="false" data-toggle="collapse">
                <i class="dripicons-archive"></i><span>{{ __('Documents & Assets') }}</span></a>
            <ul id="Docs_assets_menu" class="collapse list-unstyled">
                @can('manage-document-templates')
                <li><a href="{{ route('hrms.templates.index') }}">{{ __('Document Templates') }}</a></li>
                @endcan
                @can('manage-document-library')
                <li><a href="{{ route('hrms.library.index') }}">{{ __('Document Library (Versions)') }}</a></li>
                @endcan
                @can('manage-asset-assignments')
                <li><a href="{{ route('hrms.asset_assignments.index') }}">{{ __('Asset Assignment & Return') }}</a></li>
                @endcan
                @can('assets')
                <li><a href="{{ route('assets.index') }}">{{ __('Assets') }}</a></li>
                @endcan
                @can('view-expiry-tracker')
                <li><a href="{{ route('hrms.expiry.index') }}">{{ __('Expiry & Renewal Reminders') }}</a></li>
                @endcan
            </ul>
        </li>
        @endif

        @can('manage-compliance')
        <li class="has-dropdown {{ (request()->is('hr/compliance*') || request()->is('hr/policy*')) ? 'active' : '' }}">
            <a href="#Compliance_menu" aria-expanded="false" data-toggle="collapse">
                <i class="dripicons-shield"></i><span>{{ __('Compliance & Security') }}</span></a>
            <ul id="Compliance_menu" class="collapse list-unstyled">
                <li><a href="{{ route('hrms.compliance.index') }}">{{ __('Compliance Calendar') }}</a></li>
                <li><a href="{{ route('hrms.policies.index') }}">{{ __('Policy Management') }}</a></li>
            </ul>
        </li>
        @endcan

        @if(auth()->user()->canAny(['manage-custom-fields', 'manage-approval-workflows', 'manage-notification-templates', 'manage-subscriptions', 'manage-api-access']))
        <li class="has-dropdown {{ request()->is('hr/settings*') ? 'active' : '' }}">
            <a href="#Admin_config_menu" aria-expanded="false" data-toggle="collapse">
                <i class="dripicons-gear"></i><span>{{ __('Admin & Configuration') }}</span></a>
            <ul id="Admin_config_menu" class="collapse list-unstyled">
                <li><a href="{{ route('hrms.masters.index') }}">{{ __('Master Settings') }}</a></li>
                @can('manage-custom-fields')
                <li><a href="{{ route('hrms.custom_fields.index') }}">{{ __('Custom Fields') }}</a></li>
                @endcan
                @can('manage-approval-workflows')
                <li><a href="{{ route('hrms.workflows.index') }}">{{ __('Approval Workflow Designer') }}</a></li>
                @endcan
                @can('manage-notification-templates')
                <li><a href="{{ route('hrms.notification_templates.index') }}">{{ __('Notification Templates') }}</a></li>
                @endcan
                @can('manage-subscriptions')
                <li><a href="{{ route('hrms.subscriptions.index') }}">{{ __('Subscription & Billing') }}</a></li>
                @endcan
                @can('manage-api-access')
                <li><a href="{{ route('hrms.api.index') }}">{{ __('API Access & Integrations') }}</a></li>
                @endcan
            </ul>
        </li>
        @endif

        <li class="has-dropdown {{ request()->is('hr/my*') ? 'active' : '' }}">
            <a href="#My_workspace_menu" aria-expanded="false" data-toggle="collapse">
                <i class="dripicons-user"></i><span>{{ __('My Workspace') }}</span></a>
            <ul id="My_workspace_menu" class="collapse list-unstyled">
                <li><a href="{{ route('hrms.performance.my') }}">{{ __('My Reviews') }}</a></li>
                <li><a href="{{ route('hrms.my.idcard') }}" target="_blank">{{ __('My ID Card') }}</a></li>
                <li><a href="{{ route('hrms.my.form16') }}">{{ __('My Form 16 / 12BA') }}</a></li>
                <li><a href="{{ route('hrms.my.policies') }}">{{ __('Policies & Handbook') }}</a></li>
            </ul>
        </li>
        {{-- ===== end hrms_modules ===== --}}


        <!-- @can('performance')
                        <li class="has-dropdown {{ (request()->is('performance*')) ? 'active' : '' }}">
                            @if(auth()->user()->can('view-goal-type') || auth()->user()->can('view-goal-tracking') || auth()->user()->can('view-indicator') || auth()->user()->can('view-appraisal'))
                                <a href="#performance" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-bar-chart"></i>
                                    <span>Performance</span>
                                </a>
                            @endif
                            <ul id="performance" class="collapse list-unstyled ">
                                @can('view-goal-type')
                                    <li id="goal-type"><a href="{{route('performance.goal-type.index')}}">{{__('Goal type')}}</a></li>
                                @endcan
                                @can('view-goal-tracking')
                                    <li id="goal-tracking"><a href="{{route('performance.goal-tracking.index')}}">{{__('Goal Tracking')}}</a></li>
                                @endcan
                                @can('view-indicator')
                                    <li id="indicator"><a href="{{route('performance.indicator.index')}}">{{__('Indicator')}}</a></li>
                                @endcan
                                @can('view-appraisal')
                                    <li id="appraisal"><a href="{{route('performance.appraisal.index')}}">{{__('Appraisal')}}</a></li>
                                @endcan
                            </ul>
                        </li>
                    @endcan

                @can('view-calendar')
                    <li class="{{ (request()->is('calendar*')) ? 'active' : '' }}"><a
                                href="{{route('calendar.index')}}"> <i
                                    class="dripicons-calendar"></i><span>{{__('HR Calendar')}}</span></a>
                    </li>
                @endcan -->

        @can('hr_report')
        <li class="has-dropdown {{ (request()->is('report*')) ? 'active' : '' }}">
            <a href="#HR_Reports" aria-expanded="false" data-toggle="collapse">
                <i class="dripicons-document"></i><span>{{__('HR Reports')}}</span></a>
            <ul id="HR_Reports" class="collapse list-unstyled ">

                @can('report-payslip')
                <li id="payslip_report"><a href="{{route('report.payslip')}}">{{__('Payslip Report')}}</a>
                </li>
                @endcan

                <!--New added-->
                <li id="attendance"><a href="{{route('attendances.index')}}">{{__('Daily Attendances')}}</a></li>
                <li id="date_wise_attendance"><a href="{{route('date_wise_attendances.index')}}">
                        {{__('Date wise Attendances')}}</a></li>
                <li id="monthly_attendance"><a href="{{route('monthly_attendances.index')}}">
                        {{__('Monthly Attendances')}}</a></li>
                <!--New added End-->

                @can('report-attendance')
                <li id="attendance_report"><a href="{{route('report.attendance')}}">{{__('Attendance Report')}}</a>
                </li>
                @endcan

                <!-- @can('report-training')
                                            <li id="training_report"><a href="{{route('report.training')}}">{{__('Training Report')}}</a>
                                            </li>
                                        @endcan -->
                <!-- @can('report-project')
                                            <li id="project_report"><a href="{{route('report.project')}}">{{__('Project Report')}}</a>
                                            </li>
                                        @endcan -->
                @can('report-task')
                <li id="task_report"><a href="{{route('report.task')}}">{{__('Task Report')}}</a></li>
                @endcan
                @can('report-employee')
                <li id="employees_report"><a href="{{route('report.employees')}}">{{__('Employees Report')}}</a>
                </li>
                @endcan
                <!-- @can('report-account')
                                                                            <li id="account_report"><a
                                                                                        href="{{route('report.account')}}">{{__('Account Report')}}</a>
                                                                            </li>
                                                                        @endcan -->
                <!-- @can('report-expense')
                                                                            <li id="expense_report"><a
                                                                                        href="{{route('report.expense')}}">{{__('Expense Report')}}</a>
                                                                            </li>
                                                                        @endcan -->
                <!-- @can('report-deposit')
                                                                            <li id="deposit_report"><a
                                                                                        href="{{route('report.deposit')}}">{{__('Deposit Report')}}</a>
                                                                            </li>
                                                                        @endcan -->
                <!-- @can('report-transaction')
                                                                            <li id="transaction_report"><a
                                                                                        href="{{route('report.transaction')}}">{{__('Transaction Report')}}</a>
                                                                            </li>
                                                                        @endcan -->

                <!-- New -->
                <!-- @can('report-pension')
                                                                            <li id="pension_report"><a href="{{route('report.pension')}}">{{__('Pension Report')}}</a></li>
                                                                        @endcan -->
            </ul>
        </li>
        @endcan

        <!-- @can('recruitment')
                    <li class="has-dropdown {{ (request()->is('recruitment*')) ? 'active' : '' }}">

                        @if(auth()->user()->can('view-job_post') || auth()->user()->can('view-job_candidate')|| auth()->user()->can('view-job_interview') || auth()->user()->can('view-cms'))
                            <a href="#Recruitment" aria-expanded="false" data-toggle="collapse">
                                <i class="dripicons-user-id"></i><span>{{trans('file.Recruitment')}}</span>
                            </a>
                        @endif

                        <ul id="Recruitment" class="collapse list-unstyled ">

                            @can('view-job_post')
                                <li id="job_post"><a
                                            href="{{route('job_posts.index')}}">{{__('Job Post')}}</a></li>
                            @endcan
                            @can('view-job_candidate')
                                <li id="job_candidate"><a
                                            href="{{route('job_candidates.index')}}">{{__('Job Candidates')}}</a>
                                </li>
                            @endcan
                            @can('view-job_interview')
                                <li id="job_interview"><a
                                            href="{{route('job_interviews.index')}}">{{__('Job Interview')}}</a>
                                </li>
                            @endcan
                            @can('view-cms')
                                <li id="cms"><a
                                            href="{{route('cms.index')}}">{{__('CMS')}}</a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endcan -->

        <!-- @can('training_module')
                    <li class="has-dropdown @if(request()->is('training*')){{ (request()->is('training*')) ? 'active' : '' }}@elseif(request()->is('dynamic_variable/training_type*')){{ (request()->is('dynamic_variable/training_type*')) ? 'active' : '' }}@endif">
                        @if(auth()->user()->can('view-training') || auth()->user()->can('access-variable_type')|| auth()->user()->can('access-trainer'))
                            <a href="#Training" aria-expanded="false" data-toggle="collapse"> <i
                                        class="dripicons-trophy"></i><span>{{trans('file.Training')}}</span>
                            </a>
                        @endcan
                        <ul id="Training" class="collapse list-unstyled ">
                            @can('view-training')
                                <li id="training_list"><a
                                            href="{{route('training_lists.index')}}">{{__('Training List')}}</a>
                                </li>
                            @endcan
                            @can('access-variable_type')
                                <li id="training_type"><a
                                            href="{{route('training_type.index')}}">{{__('Training Type')}}</a>
                                </li>
                            @endcan
                            @can('view-trainer')
                                <li id="trainers"><a
                                            href="{{route('trainers.index')}}">{{trans('file.Trainers')}}</a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endcan -->

        <!-- @can('event-meeting')
                    <li class="has-dropdown @if(request()->is('events*')){{ (request()->is('events*')) ? 'active' : '' }}@elseif(request()->is('meetings*')){{ (request()->is('meetings*')) ? 'active' : '' }}@endif">

                        @if(auth()->user()->can('view-event') || auth()->user()->can('view-meeting'))
                            <a href="#Events_Meetings" aria-expanded="false" data-toggle="collapse"> <i
                                        class="dripicons-to-do"></i><span>{{trans('file.Events')}} & {{trans('file.Meetings')}}</span>
                            </a>
                        @endcan
                        <ul id="Events_Meetings" class="collapse list-unstyled ">
                            @can('view-event')
                                <li id="events"><a
                                            href="{{route('events.index')}}">{{trans('file.Events')}}</a>
                                </li>
                            @endcan
                            @can('view-meeting')
                                <li id="meetings"><a
                                            href="{{route('meetings.index')}}">{{trans('file.Meetings')}}</a>
                                </li>
                            @endcan
                        </ul>
                        @endcan
                    </li> -->

        @can('project-management')
        <li class="has-dropdown {{ (request()->is('project-management*')) ? 'active' : '' }}">
            @if(auth()->user()->can('view-project') || auth()->user()->can('view-task') || auth()->user()->can('client') || auth()->user()->can('view-invoice'))
            <a href="#Project_Management" aria-expanded="false" data-toggle="collapse">
                <i class="dripicons-checklist"></i><span>{{__('Project Management')}}</span>
            </a>
            @endcan
            <ul id="Project_Management" class="collapse list-unstyled ">
                @can('view-project')
                <li id="projects"><a
                        href="{{route('projects.index')}}">{{trans(('file.Projects'))}}</a>
                </li>
                @endcan
                @can('view-task')
                <li id="tasks"><a
                        href="{{route('tasks.index')}}">{{trans(('file.Tasks'))}}</a>
                </li>
                @endcan
                <!-- @can('client')
                            <li id="clients"><a
                                        href="{{route('clients.index')}}">{{trans(('file.Client'))}}</a>
                            </li>
                        @endcan -->
                <!-- @can('view-invoice')
                            <li id="invoices"><a
                                        href="{{route('invoices.index')}}">{{trans(('file.Invoice'))}}</a>
                            </li>
                        @endcan -->
                <!-- @can('access-variable_type')
                            <li id="tax_type"><a
                                        href="{{route('tax_type.index')}}">{{__('Tax Type')}}</a>
                            </li>
                        @endcan -->
            </ul>
        </li>
        @endcan

        @can('view-ticket')
        <li class="{{ (request()->is('tickets*')) ? 'active' : '' }}">
            <a href="{{route('tickets.index')}}"> <i
                    class="dripicons-ticket"></i><span>{{__('Support Tickets')}}</span>
            </a>
        </li>
        @endcan

        <!-- @can('finance')
                        <li class="has-dropdown {{ (request()->is('accounting*')) ? 'active' : '' }}">

                            @if(auth()->user()->can('view-account') || auth()->user()->can('view-payee') || auth()->user()->can('view-payer') ||auth()->user()->can('view-deposit')||auth()->user()->can('view-expense')||auth()->user()->can('view-transaction')||auth()->user()->can('view-balance_transfer'))
                                <a href="#Finance" aria-expanded="false" data-toggle="collapse">
                                    <i class="dripicons-graph-pie"></i><span>{{trans('file.Finance')}}</span>
                                </a>
                            @endcan

                            <ul id="Finance" class="collapse list-unstyled ">
                                @can('view-account')
                                    <li id="accounting_list"><a
                                                href="{{route('accounting_list.index')}}">{{__('Accounts List')}}</a>
                                    </li>
                                @endcan
                                @can('view-account')
                                    <li id="account_balances"><a
                                                href="{{route('account_balances')}}">{{__('Account Balances')}}</a>
                                    </li>
                                @endcan
                                @can('view-payee')
                                    <li id="payees"><a
                                                href="{{route('payees.index')}}">{{trans(('file.Payee'))}}</a>
                                    </li>
                                @endcan
                                @can('view-payer')
                                    <li id="payers"><a
                                                href="{{route('payers.index')}}">{{trans(('file.Payer'))}}</a>
                                    </li>
                                @endcan
                                @can('view-deposit')
                                    <li id="deposit"><a
                                                href="{{route('deposit.index')}}">{{trans(('file.Deposit'))}}</a>
                                    </li>
                                @endcan
                                @can('view-expense')
                                    <li id="expense"><a
                                                href="{{route('expense.index')}}">{{trans(('file.Expense'))}}</a>
                                    </li>
                                @endcan
                                @can('view-transaction')
                                    <li id="transactions"><a
                                                href="{{route('transactions.index')}}">{{trans(('file.Transaction'))}}</a>
                                    </li>
                                @endcan
                                @can('view-balance_transfer')
                                    <li id="finance_transfer"><a
                                                href="{{route('finance_transfer.index')}}">{{trans(('file.Transfer'))}}</a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endcan -->

        <!-- @can('assets-and-category')
                        <li class="has-dropdown @if(request()->is('assets*')){{ (request()->is('assets*')) ? 'active' : '' }}@elseif(request()->is('dynamic_variable/assets_category*')){{ (request()->is('dynamic_variable/assets_category*')) ? 'active' : '' }}@endif">
                            @if(auth()->user()->can('category') || auth()->user()->can('assets'))
                                <a href="#assets" aria-expanded="false" data-toggle="collapse"> <i
                                            class="dripicons-box"></i><span>{{trans(('file.Assets'))}}</span>
                                </a>
                            @endcan
                            <ul id="assets" class="collapse list-unstyled ">
                                @can('category')
                                    <li id="assets_category"><a
                                        href="{{route('assets_category.index')}}">{{trans(('file.Category'))}}</a>
                                    </li>
                                @endcan

                                @can('assets')
                                    <li id="assets"><a href="{{route('assets.index')}}">{{trans(('file.Assets'))}}</a></li>
                                @endcan
                            </ul>
                        </li>
                    @endcan -->

        <!-- @if (config('auto_update.product_mode') === "DEVELOPER")
                        <li class="{{ (request()->is('developer-section*')) ? 'active' : '' }}"><a
                            href="{{route('admin.developer-section.index')}}">
                            <i class="dripicons-calendar"></i><span> {{__('Auto Update Setting')}}</span></a>
                        </li>
                    @endif -->

        <!-- @can('file_module')
                        <li class="has-dropdown {{ (request()->is('file_manager*')) ? 'active' : '' }}">

                            @if(auth()->user()->can('view-file_manager') || auth()->user()->can('view-official_documents'))
                                <a href="#file_manager" aria-expanded="false" data-toggle="collapse"> <i
                                            class="dripicons-archive"></i><span>{{__('File Manager')}}</span>
                                </a>
                            @endcan

                            <ul id="file_manager" class="collapse list-unstyled ">

                                @can('view-file_manager')
                                    <li id="files"><a
                                                href="{{route('files.index')}}">{{__('File Manager')}}</a>
                                    </li>
                                @endcan

                                @can('view-official_documents')
                                    <li id="official_documents"><a
                                                href="{{route('official_documents.index')}}">{{__('Official Documents')}}</a>
                                    </li>
                                @endcan

                                @can('view-file_config')
                                    <li id="file_config"><a
                                                href="{{route('file_config.index')}}">{{__('File Configuration')}}</a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endcan -->
        </ul>
    </div>
    </div>
</nav>