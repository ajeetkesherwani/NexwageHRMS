@php
    $general_settings = \App\Models\GeneralSetting::where('id', '1')->first();
@endphp

<style>
    /* ==========================================================
       ADVANCED MODERN SIDEBAR DESIGN (Nexwage HRMS)
       ========================================================== */
    :root {
        --sidebar-width: 265px;
    }

    nav.side-navbar {
        background: #0f172a !important;
        /* Deep modern slate */
        width: var(--sidebar-width) !important;
        box-shadow: 4px 0 25px -3px rgba(0, 0, 0, 0.18) !important;
        border-right: 1px solid rgba(255, 255, 255, 0.06) !important;
        padding: 0 !important;
        display: flex;
        flex-direction: column;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
        scrollbar-width: thin;
        scrollbar-color: rgba(255, 255, 255, 0.12) transparent;
        z-index: 999;
        position: fixed !important;
        top: 0;
        bottom: 0;
        left: 0;
        height: 100vh !important;
        overflow-y: auto !important;
        overflow-x: hidden !important;
    }

    /* Keep right container (.page) properly spaced beside the sidebar */
    @media (min-width: 1200px) {
        .page {
            margin-left: var(--sidebar-width) !important;
            width: calc(100% - var(--sidebar-width)) !important;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
            padding-left: 18px !important;
            padding-right: 18px !important;
        }

        .page.active {
            margin-left: 0 !important;
            width: 100% !important;
            padding-left: 15px !important;
            padding-right: 15px !important;
        }
    }

    @media (max-width: 1199.98px) {
        .page {
            margin-left: 0 !important;
            width: 100% !important;
            padding-left: 15px !important;
            padding-right: 15px !important;
        }

        nav.side-navbar {
            left: -265px !important;
        }

        nav.side-navbar.show-sm {
            left: 0 !important;
        }
    }

    nav.side-navbar::-webkit-scrollbar {
        width: 5px;
    }

    nav.side-navbar::-webkit-scrollbar-track {
        background: transparent;
    }

    nav.side-navbar::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.12);
        border-radius: 4px;
    }

    nav.side-navbar::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.25);
    }

    /* Shrink state */
    nav.side-navbar.shrink {
        width: 0 !important;
        opacity: 0 !important;
        pointer-events: none;
    }

    /* Enhanced User Profile Badge */
    .sidebar-user-card {
        padding: 22px 18px 18px;
        margin: 12px 14px 14px;
        background: linear-gradient(145deg, rgba(30, 41, 59, 0.7) 0%, rgba(15, 23, 42, 0.85) 100%);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 14px;
        backdrop-filter: blur(10px);
        display: flex;
        align-items: center;
        gap: 12px;
        position: relative;
        overflow: hidden;
    }

    .sidebar-user-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 3px;
        height: 100%;
        background: linear-gradient(180deg, #6366f1 0%, #3b82f6 100%);
    }

    .sidebar-avatar-wrapper {
        position: relative;
        width: 44px;
        height: 44px;
        border-radius: 12px;
        overflow: hidden;
        flex-shrink: 0;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.25);
        border: 2px solid rgba(255, 255, 255, 0.15);
        background: #1e293b;
    }

    .sidebar-avatar-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .sidebar-user-meta {
        flex: 1;
        min-width: 0;
    }

    .sidebar-user-name {
        color: #f8fafc;
        font-size: 0.95rem;
        font-weight: 700;
        margin: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        letter-spacing: -0.01em;
    }

    .sidebar-user-role {
        display: inline-block;
        color: #94a3b8;
        font-size: 0.72rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-top: 2px;
    }

    .sidebar-status-indicator {
        display: inline-block;
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background-color: #10b981;
        margin-right: 4px;
        box-shadow: 0 0 8px rgba(16, 185, 129, 0.8);
    }

    /* Main Menu Wrapper */
    .side-navbar .main-menu {
        padding: 0 10px 24px;
        flex: 1;
    }

    .side-navbar ul.side-menu {
        margin: 0;
        padding: 0;
    }

    .side-navbar ul.side-menu>li {
        margin-bottom: 4px;
    }

    /* Top Level Links */
    .side-navbar ul.side-menu>li>a {
        display: flex !important;
        align-items: center;
        padding: 10px 14px !important;
        border-radius: 10px !important;
        color: #94a3b8 !important;
        font-size: 0.88rem !important;
        font-weight: 500 !important;
        line-height: 1.4 !important;
        letter-spacing: -0.01em;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
        background: transparent !important;
        box-shadow: none !important;
        position: relative;
        text-decoration: none !important;
    }

    .side-navbar ul.side-menu>li>a i {
        font-size: 1.1rem !important;
        width: 24px !important;
        height: 24px !important;
        line-height: 24px !important;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        margin-right: 12px !important;
        color: #64748b !important;
        transition: all 0.2s ease !important;
        flex-shrink: 0;
    }

    .side-navbar ul.side-menu>li>a span {
        flex: 1;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Hover State */
    .side-navbar ul.side-menu>li>a:hover {
        background: rgba(255, 255, 255, 0.05) !important;
        color: #f1f5f9 !important;
        transform: translateX(3px);
    }

    .side-navbar ul.side-menu>li>a:hover i {
        color: #818cf8 !important;
        transform: scale(1.1);
    }

    /* Active State */
    .side-navbar ul.side-menu>li.active>a,
    .side-navbar ul.side-menu>li>a[aria-expanded="true"] {
        background: linear-gradient(90deg, rgba(99, 102, 241, 0.15) 0%, rgba(59, 130, 246, 0.06) 100%) !important;
        color: #ffffff !important;
        font-weight: 600 !important;
        border: 1px solid rgba(99, 102, 241, 0.25);
    }

    .side-navbar ul.side-menu>li.active>a i,
    .side-navbar ul.side-menu>li>a[aria-expanded="true"] i {
        color: #60a5fa !important;
    }

    .side-navbar ul.side-menu>li.active>a::after {
        content: '';
        position: absolute;
        right: 10px;
        width: 5px;
        height: 5px;
        border-radius: 50%;
        background: #3b82f6;
        box-shadow: 0 0 10px #3b82f6;
    }

    /* Chevron Dropdown Arrow */
    .side-navbar li a[data-toggle="collapse"]::before {
        display: none !important;
        /* Hide old fontawesome chevron */
    }

    .side-navbar li a[data-toggle="collapse"]::after {
        content: '';
        display: inline-block;
        width: 6px;
        height: 6px;
        border-right: 2px solid #64748b;
        border-bottom: 2px solid #64748b;
        transform: rotate(-45deg);
        transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        margin-left: auto;
        flex-shrink: 0;
    }

    .side-navbar li a[data-toggle="collapse"][aria-expanded="true"]::after {
        transform: rotate(45deg);
        border-color: #60a5fa;
    }

    /* Universal override for submenus to prevent white flash during bootstrap collapse transition */
    .side-navbar li ul,
    .side-navbar li ul.collapse,
    .side-navbar li ul.collapsing,
    .side-navbar li ul.collapse.show {
        background: #0b1120 !important;
        background-color: #0b1120 !important;
        border-radius: 0 8px 8px 0 !important;
        box-shadow: none !important;
    }

    /* Submenu styling (Level 1) */
    .side-navbar ul.side-menu li ul.collapse,
    .side-navbar ul.side-menu li ul.collapsing,
    .side-navbar ul.side-menu li ul.collapse.show {
        background: #0b1120 !important;
        background-color: #0b1120 !important;
        border-left: 2px solid rgba(255, 255, 255, 0.08) !important;
        border-radius: 0 8px 8px 0 !important;
        margin: 4px 0 8px 24px !important;
        padding: 4px 0 4px 6px !important;
        list-style: none;
    }

    .side-navbar ul.side-menu li ul li a,
    .side-navbar ul.side-menu li ul.collapse li a,
    .side-navbar ul.side-menu li ul.collapsing li a,
    .side-navbar ul.side-menu li ul.collapse.show li a {
        display: flex !important;
        align-items: center;
        padding: 7px 12px !important;
        color: #94a3b8 !important;
        font-size: 0.82rem !important;
        font-weight: 400 !important;
        border-radius: 6px !important;
        background: transparent !important;
        box-shadow: none !important;
        transition: all 0.18s ease !important;
        text-decoration: none !important;
        position: relative;
    }

    .side-navbar ul.side-menu li ul li a::before,
    .side-navbar ul.side-menu li ul.collapse li a::before,
    .side-navbar ul.side-menu li ul.collapsing li a::before,
    .side-navbar ul.side-menu li ul.collapse.show li a::before {
        content: '';
        width: 4px;
        height: 4px;
        border-radius: 50%;
        background: #475569;
        margin-right: 10px;
        transition: all 0.2s ease;
        flex-shrink: 0;
    }

    .side-navbar ul.side-menu li ul li a:hover,
    .side-navbar ul.side-menu li ul.collapse li a:hover,
    .side-navbar ul.side-menu li ul.collapsing li a:hover,
    .side-navbar ul.side-menu li ul.collapse.show li a:hover {
        color: #f8fafc !important;
        background: rgba(255, 255, 255, 0.05) !important;
        transform: translateX(4px);
    }

    .side-navbar ul.side-menu li ul li a:hover::before,
    .side-navbar ul.side-menu li ul.collapse li a:hover::before,
    .side-navbar ul.side-menu li ul.collapsing li a:hover::before,
    .side-navbar ul.side-menu li ul.collapse.show li a:hover::before {
        background: #38bdf8;
        transform: scale(1.5);
    }

    .side-navbar ul.side-menu li ul li.active>a,
    .side-navbar ul.side-menu li ul li a.active,
    .side-navbar ul.side-menu li ul.collapse li.active>a,
    .side-navbar ul.side-menu li ul.collapse li a.active,
    .side-navbar ul.side-menu li ul.collapsing li.active>a,
    .side-navbar ul.side-menu li ul.collapsing li a.active,
    .side-navbar ul.side-menu li ul.collapse.show li.active>a,
    .side-navbar ul.side-menu li ul.collapse.show li a.active {
        color: #38bdf8 !important;
        font-weight: 600 !important;
        background: rgba(56, 189, 248, 0.08) !important;
    }

    .side-navbar ul.side-menu li ul li.active>a::before,
    .side-navbar ul.side-menu li ul li a.active::before,
    .side-navbar ul.side-menu li ul.collapse li.active>a::before,
    .side-navbar ul.side-menu li ul.collapse li a.active::before,
    .side-navbar ul.side-menu li ul.collapsing li.active>a::before,
    .side-navbar ul.side-menu li ul.collapsing li a.active::before,
    .side-navbar ul.side-menu li ul.collapse.show li.active>a::before,
    .side-navbar ul.side-menu li ul.collapse.show li a.active::before {
        background: #38bdf8;
        box-shadow: 0 0 8px rgba(56, 189, 248, 0.8);
    }

    /* Sub-submenu (nested collapse) */
    .side-navbar ul.side-menu li ul.collapse ul.collapse,
    .side-navbar ul.side-menu li ul.collapse ul.collapsing,
    .side-navbar ul.side-menu li ul.collapse ul.collapse.show {
        margin: 2px 0 4px 14px !important;
        border-left: 1px dashed rgba(255, 255, 255, 0.1) !important;
        padding-left: 4px !important;
        background: #070c18 !important;
        background-color: #070c18 !important;
    }

    /* Hide any custom scrollbar background that clashes */
    .side-navbar .mCSB_inside>.mCSB_container {
        margin-right: 0 !important;
    }
</style>

@php
    $loggedUser = auth()->user();
    $roleUsersId = (int) ($loggedUser->role_users_id ?? 0);
    $isSuperAdmin = $roleUsersId === 1;
    $isBranchAdmin = $roleUsersId === 11;
    $isClient = $roleUsersId === 3;
    $isAdmin = $isSuperAdmin || $isBranchAdmin;
    $isEmployee = !$isAdmin && !$isClient;
    $hasEmployeeRecord = $isEmployee || \App\Models\Employee::where('id', $loggedUser->id)->exists();
@endphp

<nav class="side-navbar">
    <div class="sidebar-user-card">
        <div class="sidebar-avatar-wrapper">
            @if (!empty($loggedUser->profile_photo))
                <img src="{{ asset('uploads/profile_photos/' . $loggedUser->profile_photo) }}" alt="Profile">
            @else
                <img src="{{ asset('uploads/profile_photos/avatar.jpg') }}" alt="Profile">
            @endif
        </div>
        <div class="sidebar-user-meta">
            <h5 class="sidebar-user-name">{{ $loggedUser->first_name }}</h5>
            <div class="sidebar-user-role">
                <span class="sidebar-status-indicator"></span>
                @if ($isSuperAdmin)
                    {{ __('Super Admin') }}
                @elseif ($loggedUser->userType === 'company')
                    {{ __('Company') }}
                @elseif ($isBranchAdmin)
                    {{ __('Branch Admin') }}
                @elseif ($roleUsersId === 2)
                    {{ __('Employee') }}
                @elseif ($isClient)
                    {{ __('Client') }}
                @else
                    {{ __('Staff') }}
                @endif
            </div>
        </div>
    </div>
    <div class="main-menu">
        <ul id="side-main-menu" class="side-menu list-unstyled">

            @if ($isSuperAdmin)
                <li class="{{ request()->is('admin/dashboard*') ? 'active' : '' }}"><a
                        href="{{ route('admin.dashboard') }}"> <i
                            class="dripicons-meter"></i><span>{{ trans('file.Dashboard') }}</span></a>
                </li>
            @elseif ($isBranchAdmin)
                <li class="{{ request()->is('company/dashboard*') ? 'active' : '' }}"><a
                        href="{{ route('company.dashboard') }}"> <i
                            class="dripicons-meter"></i><span>{{ trans('file.Dashboard') }}</span></a>
                </li>
            @elseif ($isClient)
                <li class="{{ request()->is('client/dashboard*') ? 'active' : '' }}"><a
                        href="{{ route('client.ClientDashboard') }}"> <i
                            class="dripicons-meter"></i><span>{{ trans('file.Dashboard') }}</span></a>
                </li>
            @else
                <li class="{{ request()->is('employee/dashboard*') ? 'active' : '' }}"><a
                        href="{{ url('/employee/dashboard') }}"> <i
                            class="dripicons-meter"></i><span>{{ trans('file.Dashboard') }}</span></a>
                </li>
            @endif

            @if (!$isSuperAdmin)
                @if (
                    $loggedUser->canAny(['user', 'view-user', 'last-login-user']) &&
                        \App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'users'))
                    @if ($loggedUser->canAny(['view-user', 'last-login-user']))
                        <li
                            class="has-dropdown @if (request()->is('user*')) {{ request()->is('user*') ? 'active' : '' }}@elseif(request()->is('add-user*')){{ request()->is('add-user*') ? 'active' : '' }} @endif">
                            <a href="#users" aria-expanded="false" data-toggle="collapse">
                                <i class="dripicons-user"></i>
                                <span>{{ trans('file.User') }}</span>
                            </a>
                            <ul id="users" class="collapse list-unstyled ">
                                @can('view-user')
                                    <li id="users-menu"><a href="{{ route('users-list') }}">{{ __('Users List') }}</a>
                                    </li>
                                @endcan
                                @can('last-login-user')
                                    <li id="user-last-login"><a
                                            href="{{ route('login-info') }}">{{ __('Users Last Login') }}</a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endif
                @endif

                @if (
                    $isSuperAdmin ||
                        (\App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'employees') &&
                            $loggedUser->canAny(['details-employee', 'view-details-employee', 'import-employee'])))
                    @if ($isSuperAdmin || $loggedUser->canAny(['view-details-employee', 'import-employee']))
                        <li class="has-dropdown {{ request()->is('staff*') ? 'active' : '' }}">
                            <a href="#employees" aria-expanded="false" data-toggle="collapse"> <i
                                    class="dripicons-user-group"></i><span>{{ trans('file.Employees') }}</span></a>
                            <ul id="employees" class="collapse list-unstyled ">
                                @can('view-details-employee')
                                    <li id="employee_list"><a
                                            href="{{ route('employees.index') }}">{{ __('Employee Lists') }}</a>
                                    </li>
                                @endcan
                                @can('import-employee')
                                    <li id="user-import"><a
                                            href="{{ route('employees.import') }}">{{ __('Import Employees') }}</a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endif
                @endif

                @if (
                    $isSuperAdmin ||
                        (\App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'customize_setting') &&
                            $loggedUser->canAny([
                                'view-role',
                                'view-general-setting',
                                'access-language',
                                'access-variable_type',
                                'access-variable_method',
                                'view-payroll-components',
                                'view-allowance-master',
                                'view-perquisite-master',
                                'view-attendance-policies',
                                'view-ot-rules',
                            ])))
                    <li class="has-dropdown {{ request()->is('settings*') ? 'active' : '' }}">
                        <a href="#Customize_settings" aria-expanded="false" data-toggle="collapse">
                            <i class="dripicons-toggles"></i><span>{{ __('Customize Setting') }}</span>
                        </a>

                        <ul id="Customize_settings" class="collapse list-unstyled ">
                            @can('view-role')
                                <li id="roles"><a href="{{ route('roles.index') }}">{{ __('Roles and Access') }}</a>
                                </li>
                            @endcan
                            @can('view-general-setting')
                                <li id="general_settings"><a
                                        href="{{ route('general_settings.index') }}">{{ __('General Settings') }}</a>
                                </li>
                            @endcan

                            <!-- @can('view-mail-setting')
    <li id="mail_setting"><a
                                                                                                                                                                                                            href="{{ route('setting.mail') }}">{{ __('Mail Setting') }}</a>
                                                                                                                                                                                                </li>
@endcan -->

                            <!-- @can('access-language')
    <li id="language_switch"><a
                                                                                                                                                                                                            href="{{ route('languages.translations.index', 'English') }}">{{ __('Language Settings') }}</a>
                                                                                                                                                                                                </li>
@endcan -->

                            @can('access-variable_type')
                                <li id="variable_type"><a
                                        href="{{ route('variables.index') }}">{{ __('Variable Type') }}</a>
                                </li>
                            @endcan
                            @can('view-payroll-components')
                                <li id="salary_components"><a
                                        href="{{ route('salary_components.index') }}">{{ __('Payroll Components') }}</a>
                                </li>
                            @endcan
                            @can('view-allowance-master')
                                <li id="allowance_master"><a
                                        href="{{ route('allowance_master.index') }}">{{ __('Allowance Master') }}</a></li>
                            @endcan
                            @can('view-perquisite-master')
                                <li id="perquisite_definitions"><a
                                        href="{{ route('perquisite_definitions.index') }}">{{ __('Perquisite Master') }}</a>
                                </li>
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
                                <li id="variable_method"><a
                                        href="{{ route('variables_method.index') }}">{{ __('Payment Type / Qualification') }}</a>
                                </li>
                            @endcan
                            @can('view-attendance-policies')
                                <li id="attendance_policies"><a
                                        href="{{ route('attendance_policies.index') }}">{{ __('Attendance Policies') }}</a>
                                </li>
                            @endcan
                            @can('view-ot-rules')
                                <li id="attendance_policy_ot_rules"><a
                                        href="{{ route('attendance_policy_ot_rules.index') }}">{{ __('OT Rules') }}</a>
                                </li>
                            @endcan
                            <!-- @can('view-general-setting')
    <li id="ip_setting"><a href="{{ route('ip_setting.index') }}">{{ __('IP Settings') }}</a></li>
@endcan -->

                        </ul>
                    </li>
                @endif

                @if (
                    $isSuperAdmin ||
                        (\App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'core_hr') &&
                            $loggedUser->canAny([
                                'view-award',
                                'view-warning',
                                'view-reimbursements',
                                'reimbursements',
                                'view-expense_categories',
                                'expense-categories',
                            ])))
                    <li
                        class="has-dropdown {{ request()->is('core_hr*') || request()->is('reimbursements*') || request()->is('reimbursement_categories*') ? 'active' : '' }}">
                        <a href="#Core_hr" aria-expanded="false" data-toggle="collapse">
                            <i class="dripicons-briefcase"></i><span>{{ __('Core HR') }}</span>
                        </a>

                        <ul id="Core_hr" class="collapse list-unstyled">
                            @can('view-award')
                                <li id="award"><a href="{{ route('awards.index') }}">{{ trans('file.Award') }}</a>
                                </li>
                            @endcan
                            @can('view-warning')
                                <li id="warning"><a
                                        href="{{ route('warnings.index') }}">{{ trans('file.Warnings') }}</a>
                                </li>
                            @endcan
                            @if ($isSuperAdmin || $loggedUser->canAny(['view-expense_categories', 'expense-categories']))
                                <li id="reimbursement_categories"><a
                                        href="{{ url('reimbursement_categories') }}">{{ __('Reimbursements Categories') }}</a>
                                </li>
                            @endif
                            @if ($isSuperAdmin || $loggedUser->canAny(['view-reimbursements', 'reimbursements']))
                                <li id="reimbursements"><a
                                        href="{{ route('reimbursements.index') }}">{{ __('Reimbursements') }}</a>
                                </li>
                            @endif

                        </ul>
                    </li>
                @endif

                @if ($isEmployee && !$loggedUser->canAny(['view-reimbursements', 'reimbursements']))
                    <li class="has-dropdown {{ request()->is('employee-reimbursements*') ? 'active' : '' }}">
                        <a href="#Self_Service_menu" aria-expanded="false" data-toggle="collapse">
                            <i class="dripicons-user"></i><span>{{ __('Self Service') }}</span>
                        </a>
                        <ul id="Self_Service_menu" class="collapse list-unstyled">
                            <li id="employee_reimbursements"><a
                                    href="{{ url('employee-reimbursements') }}">{{ __('Reimbursements') }}</a></li>
                        </ul>
                    </li>
                @endif

                @if ($isEmployee)
                    <li
                        class="has-dropdown {{ request()->is('hr/my/offer-letters*') || request()->is('hr/my/onboarding-documents*') || request()->is('hr/my/probation*') ? 'active' : '' }}">
                        <a href="#Employee_Onboarding_menu" aria-expanded="false" data-toggle="collapse">
                            <i class="dripicons-user-id"></i><span>{{ __('My Onboarding') }}</span>
                        </a>
                        <ul id="Employee_Onboarding_menu"
                            class="collapse list-unstyled {{ request()->is('hr/my/offer-letters*') || request()->is('hr/my/onboarding-documents*') || request()->is('hr/my/probation*') ? 'show' : '' }}">
                            <li class="{{ request()->is('hr/my/offer-letters*') ? 'active' : '' }}">
                                <a href="{{ route('hrms.my.offers') }}">{{ __('Offer Letter') }}</a>
                            </li>
                            <li class="{{ request()->is('hr/my/onboarding-documents*') ? 'active' : '' }}">
                                <a href="{{ route('hrms.my.onboarding') }}">{{ __('Onboarding Documents') }}</a>
                            </li>
                            <li class="{{ request()->is('hr/my/probation*') ? 'active' : '' }}">
                                <a href="{{ route('hrms.my.probation') }}">{{ __('Probation & Confirmation') }}</a>
                            </li>
                            <li class="{{ request()->is('hr/my/increments*') ? 'active' : '' }}">
                                <a href="{{ route('hrms.my.increments') }}">{{ __('Promotions & Increments') }}</a>
                            </li>
                        </ul>
                    </li>
                    <li class="{{ request()->is('my-payslips*') ? 'active' : '' }}">
                        <a href="{{ route('employee.my_payslips') }}">
                            <i class="dripicons-wallet"></i><span>{{ __('My Payslips') }}</span>
                        </a>
                    </li>
                    <li class="{{ request()->is('my-warnings*') ? 'active' : '' }}">
                        <a href="{{ route('employee.my_warnings') }}">
                            <i class="dripicons-warning"></i><span>{{ __('My Warnings') }}</span>
                        </a>
                    </li>
                @endif

                @if (
                    $isSuperAdmin ||
                        (\App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'organization') &&
                            $loggedUser->canAny([
                                'view-company',
                                'view-department',
                                'view-designation',
                                'view-location',
                                'announcement',
                                'policy',
                            ])))
                    <li class="has-dropdown {{ request()->is('organization*') ? 'active' : '' }}"><a
                            href="#Organization" aria-expanded="false" data-toggle="collapse">
                            <i class="dripicons-view-thumb"></i><span>{{ trans('file.Organization') }}</span></a>
                        <ul id="Organization" class="collapse list-unstyled ">
                            @can('view-company')
                                <li id="company"><a
                                        href="{{ route('companies.index') }}">{{ trans('file.Branch') }}</a></li>
                                <li id="financial_year"><a
                                        href="{{ route('financial-years.index') }}">{{ __('Financial Year') }}</a>
                                </li>
                            @endcan
                            @can('view-department')
                                <li id="department"><a
                                        href="{{ route('departments.index') }}">{{ trans('file.Department') }}</a>
                                </li>
                            @endcan
                            @can('view-designation')
                                <li id="designation"><a
                                        href="{{ route('designations.index') }}">{{ trans('file.Designation') }}</a>
                                </li>
                            @endcan
                            @can('view-location')
                                <li id="location"><a
                                        href="{{ route('locations.index') }}">{{ trans('file.Location') }}</a>
                                </li>
                            @endcan
                            @can('announcement')
                                <li id="announcements"><a
                                        href="{{ route('announcements.index') }}">{{ trans('file.Announcements') }}</a>
                                </li>
                            @endcan
                            @can('policy')
                                <li id="company_policy"><a
                                        href="{{ route('policy.index') }}">{{ __('Company Policy') }}</a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endif

                @if (
                    $isSuperAdmin ||
                        $loggedUser->canAny([
                            'timesheet',
                            'view-attendance',
                            'edit-attendance',
                            'import-attendance',
                            'view-office_shift',
                            'view-holiday',
                            'view-leave',
                            'approve-overtime',
                        ]))
                    @if (
                        $isSuperAdmin ||
                            ((\App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'attendance') ||
                                \App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'leave')) &&
                                $loggedUser->canAny([
                                    'view-attendance',
                                    'edit-attendance',
                                    'import-attendance',
                                    'view-office_shift',
                                    'view-holiday',
                                    'view-leave',
                                    'approve-overtime',
                                ])))
                        <li class="has-dropdown {{ request()->is('timesheet*') ? 'active' : '' }}">
                            <a href="#Timesheets" aria-expanded="false" data-toggle="collapse">
                                <i class="dripicons-clock"></i><span>{{ trans('file.Timesheets') }}</span></a>
                            <ul id="Timesheets" class="collapse list-unstyled ">
                                {{-- @can('view-attendance')
                                    <li id="attendance"><a
                                            href="{{ route('attendances.index') }}">{{ trans('file.Attendances') }}</a>
                                    </li>
                                    <li id="date_wise_attendance"><a href="{{ route('date_wise_attendances.index') }}">
                                            {{ __('Date wise Attendances') }}</a>
                                    </li>
                                    <li id="monthly_attendance"><a href="{{ route('monthly_attendances.index') }}">
                                            {{ __('Monthly Attendances') }}</a>
                                    </li>
                                @endcan --}}

                                @can('edit-attendance')
                                    <li id="update_attendance"><a href="{{ route('update_attendances.index') }}">
                                            {{ __('Add/Update Attendances') }}</a>
                                    </li>
                                @endcan

                                @can('import-attendance')
                                    <li id="import_attendance"><a href="{{ route('attendances.import') }}">
                                            {{ __('Import Attendances') }}</a>
                                    </li>
                                @endcan
                                @can('view-office_shift')
                                    <li id="office_shift"><a
                                            href="{{ route('office_shift.index') }}">{{ __('Office Shift') }}</a>
                                    </li>
                                @endcan
                                @can('view-holiday')
                                    <li id="holiday"><a
                                            href="{{ route('holidays.index') }}">{{ __('Manage Holiday') }}</a></li>
                                @endcan
                                @can('view-leave')
                                    <li id="leave"><a
                                            href="{{ route('leaves.index') }}">{{ __('Manage Leaves') }}</a></li>
                                @endcan
                                @can('approve-overtime')
                                    <li id="overtime_requests"
                                        class="{{ request()->is('timesheet/overtime-requests*') ? 'active' : '' }}">
                                        <a href="{{ route('overtime.index') }}">{{ __('Overtime Requests') }}</a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endif
                @endif

                @if (
                    $isSuperAdmin ||
                        (\App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'payroll') &&
                            $loggedUser->canAny([
                                'view-payslip',
                                'view-automated-payroll-report',
                                'view-paylist',
                                'view-payroll-batch',
                                'view-deduction-preview',
                                'view-pt-slabs',
                                'view-tax-configuration',
                            ])))
                    <li class="has-dropdown {{ request()->is('payroll*') ? 'active' : '' }}">
                        <a href="#Payroll" aria-expanded="false" data-toggle="collapse">
                            <i class="dripicons-wallet"></i><span>{{ trans('file.Payroll') }}</span>
                        </a>
                        <ul id="Payroll" class="collapse list-unstyled ">
                            @can('view-payslip')
                                <li id="payroll_pay"><a
                                        href="{{ route('payroll.index') }}">{{ __('Pay Salary & Generate Payslip') }}</a>
                                </li>
                            @endcan
                            @if ($isSuperAdmin || $loggedUser->company_id || $loggedUser->canAny(['view-payroll-batch', 'customize-setting']))
                                <li id="payroll_batches"
                                    class="{{ request()->is('payroll/admin/batches*') ? 'active' : '' }}">
                                    <a
                                        href="{{ route('payroll.admin.batches.index') }}">{{ __('Payroll Batches') }}</a>
                                </li>
                            @endif
                            @can('view-automated-payroll-report')
                                <li id="payroll_automated_report"><a
                                        href="{{ route('payroll.automated-report.index') }}">{{ __('Automated Payroll Report') }}</a>
                                </li>
                            @endcan
                            @can('view-paylist')
                                <li id="payment_history"><a
                                        href="{{ route('payment_history.index') }}">{{ __('Payment History') }}</a>
                                </li>
                            @endcan
                            @can('view-deduction-preview')
                                <li id="payroll_calculator"><a
                                        href="{{ route('payroll.admin.calculator') }}">{{ __('Deduction Preview (PF/ESI/PT)') }}</a>
                                </li>
                            @endcan
                            @can('view-pt-slabs')
                                <li id="payroll_pt_slabs"><a
                                        href="{{ route('pt-slabs.index') }}">{{ __('PT Slabs Setup') }}</a>
                                </li>
                            @endcan
                            @can('view-tax-configuration')
                                <li id="payroll_tax_configurations"><a
                                        href="{{ route('payroll.admin.tax-configurations.index') }}">{{ __('Tax Configurations') }}</a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endif

                {{-- ===== Onboarding / Performance / Documents & Assets / Compliance / Admin (hrms_modules) ===== --}}
                @if (
                    $isSuperAdmin ||
                        (\App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'onboarding') &&
                            $loggedUser->canAny(['manage-onboarding', 'view-form16'])))
                    <li
                        class="has-dropdown {{ request()->is('hr/onboarding*') || request()->is('hr/form16*') ? 'active' : '' }}">
                        <a href="#Onboarding_menu" aria-expanded="false" data-toggle="collapse">
                            <i class="dripicons-user-id"></i><span>{{ __('Onboarding') }}</span></a>
                        <ul id="Onboarding_menu" class="collapse list-unstyled">
                            @can('manage-onboarding')
                                <li><a href="{{ route('hrms.offers.index') }}">{{ __('Offer Letters') }}</a></li>
                                <li><a
                                        href="{{ route('hrms.onboarding.index') }}">{{ __('Onboarding & Documents') }}</a>
                                </li>
                                <li><a
                                        href="{{ route('hrms.checklist.index') }}">{{ __('Pre-boarding Checklist') }}</a>
                                </li>
                                <li><a href="{{ route('hrms.idcards.index') }}">{{ __('Digital ID Cards') }}</a></li>
                                <li><a
                                        href="{{ route('hrms.probation.index') }}">{{ __('Probation & Confirmation') }}</a>
                                </li>
                            @endcan
                            {{-- @can('view-form16')
                                <li><a href="{{ route('hrms.form16.index') }}">{{ __('Form 16 (Part B) & 12BA') }}</a>
                                </li>
                            @endcan --}}
                        </ul>
                    </li>
                @endif

                @if (
                    $isSuperAdmin ||
                        (\App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'performance') &&
                            $loggedUser->canAny([
                                'performance',
                                'view-goal-type',
                                'view-goal-tracking',
                                'view-indicator',
                                'view-appraisal',
                            ])))
                    @if ($isSuperAdmin || $loggedUser->canAny(['view-goal-type', 'view-goal-tracking', 'view-indicator', 'view-appraisal']))
                        <li class="has-dropdown {{ request()->is('performance*') ? 'active' : '' }}">
                            <a href="#performance" aria-expanded="false" data-toggle="collapse"> <i
                                    class="fa fa-bar-chart"></i>
                                <span>Performance Type</span>
                            </a>
                            <ul id="performance" class="collapse list-unstyled ">
                                @can('view-goal-type')
                                    <li id="goal-type"><a
                                            href="{{ route('performance.goal-type.index') }}">{{ __('Goal type') }}</a>
                                    </li>
                                @endcan
                                @can('view-goal-tracking')
                                    <li id="goal-tracking"><a
                                            href="{{ route('performance.goal-tracking.index') }}">{{ __('Goal Tracking') }}</a>
                                    </li>
                                @endcan
                                @can('view-indicator')
                                    <li id="indicator"><a
                                            href="{{ route('performance.indicator.index') }}">{{ __('Indicator') }}</a>
                                    </li>
                                @endcan
                                @can('view-appraisal')
                                    <li id="appraisal"><a
                                            href="{{ route('performance.appraisal.index') }}">{{ __('Appraisal') }}</a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endif
                @endif

                @if (
                    $isSuperAdmin ||
                        (\App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'performance') &&
                            ($loggedUser->canAny(['manage-performance-reviews', 'view-goal-tracking', 'approve-increments']) ||
                                $hasEmployeeRecord)))
                    <li class="has-dropdown {{ request()->is('hr/performance*') ? 'active' : '' }}">
                        <a href="#Performance_mgmt" aria-expanded="false" data-toggle="collapse">
                            <i class="fa fa-bar-chart"></i><span>{{ __('Performance') }}</span></a>
                        <ul id="Performance_mgmt" class="collapse list-unstyled">
                            @can('manage-performance-reviews')
                                <li><a
                                        href="{{ route('hrms.performance.dashboard') }}">{{ __('Rating Dashboard') }}</a>
                                </li>
                                <li><a
                                        href="{{ route('hrms.performance.cycles') }}">{{ __('Appraisal Workflows') }}</a>
                                </li>
                            @endcan
                            @can('view-goal-tracking')
                                <li><a
                                        href="{{ route('performance.goal-tracking.index') }}">{{ __('Goal Setting & Tracking') }}</a>
                                </li>
                            @endcan
                            @if ($isSuperAdmin || $loggedUser->canAny(['manage-performance-reviews', 'approve-increments']))
                                <li><a
                                        href="{{ route('hrms.performance.increments') }}">{{ __('Promotions & Increments') }}</a>
                                </li>
                            @endif
                            @if ($hasEmployeeRecord)
                                <li><a
                                        href="{{ route('hrms.performance.my') }}">{{ __('Self & Peer Reviews') }}</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif

                @if (
                    $isSuperAdmin ||
                        (\App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'documents_assets') &&
                            $loggedUser->canAny([
                                'manage-document-templates',
                                'manage-document-library',
                                'manage-asset-assignments',
                                'assets',
                                'view-expiry-tracker',
                            ])))
                    <li
                        class="has-dropdown {{ request()->is('hr/document*') || request()->is('hr/asset*') || request()->is('hr/expiry*') || request()->is('assets*') ? 'active' : '' }}">
                        <a href="#Docs_assets_menu" aria-expanded="false" data-toggle="collapse">
                            <i class="dripicons-archive"></i><span>{{ __('Documents & Assets') }}</span></a>
                        <ul id="Docs_assets_menu" class="collapse list-unstyled">
                            @can('manage-document-templates')
                                <li><a href="{{ route('hrms.templates.index') }}">{{ __('Document Templates') }}</a>
                                </li>
                            @endcan
                            @can('manage-document-library')
                                <li><a
                                        href="{{ route('hrms.library.index') }}">{{ __('Document Library (Versions)') }}</a>
                                </li>
                            @endcan
                            @can('assets')
                                <li><a href="{{ route('assets.index') }}">{{ __('Assets') }}</a></li>
                            @endcan
                            @can('manage-asset-assignments')
                                <li><a
                                        href="{{ route('hrms.asset_assignments.index') }}">{{ __('Asset Assignment & Return') }}</a>
                                </li>
                            @endcan

                            @can('view-expiry-tracker')
                                <li><a
                                        href="{{ route('hrms.expiry.index') }}">{{ __('Expiry & Renewal Reminders') }}</a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endif

                @can('manage-compliance')
                    <li
                        class="has-dropdown {{ request()->is('hr/compliance*') || request()->is('hr/policy*') ? 'active' : '' }}">
                        <a href="#Compliance_menu" aria-expanded="false" data-toggle="collapse">
                            <i class="dripicons-shield"></i><span>{{ __('Compliance & Security') }}</span></a>
                        <ul id="Compliance_menu" class="collapse list-unstyled">
                            <li><a href="{{ route('hrms.compliance.index') }}">{{ __('Compliance Calendar') }}</a></li>
                            <li><a href="{{ route('hrms.policies.index') }}">{{ __('Policy Management') }}</a></li>
                        </ul>
                    </li>
                @endcan

            @endif
            @if (
                $isSuperAdmin ||
                    $loggedUser->canAny([
                        'manage-custom-fields',
                        'manage-approval-workflows',
                        'manage-notification-templates',
                        'manage-subscriptions',
                        'manage-api-access',
                    ]))
                <li class="has-dropdown {{ request()->is('hr/settings*') ? 'active' : '' }}">
                    <a href="#Admin_config_menu" aria-expanded="false" data-toggle="collapse">
                        <i class="dripicons-gear"></i><span>{{ __('Admin & Configuration') }}</span></a>
                    <ul id="Admin_config_menu" class="collapse list-unstyled">
                        @if (!$isSuperAdmin)
                            <li><a href="{{ route('hrms.masters.index') }}">{{ __('Master Settings') }}</a></li>
                        @endif
                        @if ($isSuperAdmin)
                            <li><a
                                    href="{{ route('hrms.subscriptions.index') }}">{{ __('Subscription & Billing') }}</a>
                            </li>
                            <li><a href="{{ route('hrms.companies.index') }}">{{ __('Manage Companies') }}</a></li>
                        @endif
                    </ul>
                </li>
            @endif

            @if (!$isSuperAdmin)
                @if ($hasEmployeeRecord)
                    <li class="has-dropdown {{ request()->is('hr/my*') ? 'active' : '' }}">
                        <a href="#My_workspace_menu" aria-expanded="false" data-toggle="collapse">
                            <i class="dripicons-user"></i><span>{{ __('My Workspace') }}</span></a>
                        <ul id="My_workspace_menu" class="collapse list-unstyled">
                            <li><a href="{{ route('hrms.performance.my') }}">{{ __('My Reviews') }}</a></li>
                            <li><a href="{{ route('hrms.my.idcard') }}" target="_blank">{{ __('My ID Card') }}</a>
                            </li>
                            <li><a href="{{ route('hrms.my.form16') }}">{{ __('My Form 16 / 12BA') }}</a></li>
                            <li><a href="{{ route('hrms.my.policies') }}">{{ __('Policies & Handbook') }}</a></li>
                        </ul>
                    </li>
                @endif
                {{-- ===== end hrms_modules ===== --}}

                @can('view-calendar')
                    <li class="{{ request()->is('calendar*') ? 'active' : '' }}"><a
                            href="{{ route('calendar.index') }}"> <i
                                class="dripicons-calendar"></i><span>{{ __('HR Calendar') }}</span></a>
                    </li>
                @endcan

                @if (
                    $isSuperAdmin ||
                        $loggedUser->canAny([
                            'hr_report',
                            'report-payslip',
                            'view-attendance',
                            'report-attendance',
                            'report-task',
                            'report-employee',
                        ]))
                    @if (
                        $isSuperAdmin ||
                            (\App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'reports') &&
                                $loggedUser->canAny([
                                    'report-payslip',
                                    'view-attendance',
                                    'report-attendance',
                                    'report-task',
                                    'report-employee',
                                ])))
                        <li class="has-dropdown {{ request()->is('report*') ? 'active' : '' }}">
                            <a href="#HR_Reports" aria-expanded="false" data-toggle="collapse">
                                <i class="dripicons-document"></i><span>{{ __('HR Reports') }}</span></a>
                            <ul id="HR_Reports" class="collapse list-unstyled ">

                                @can('report-payslip')
                                    <li id="payslip_report"><a
                                            href="{{ route('report.payslip') }}">{{ __('Payslip Report') }}</a>
                                    </li>
                                @endcan

                                @can('view-attendance')
                                    <li id="report_daily_attendance"><a
                                            href="{{ route('attendances.index') }}">{{ __('Daily Attendances') }}</a>
                                    </li>
                                    <li id="report_date_wise_attendance"><a
                                            href="{{ route('date_wise_attendances.index') }}">
                                            {{ __('Date wise Attendances') }}</a></li>
                                    <li id="report_monthly_attendance"><a
                                            href="{{ route('monthly_attendances.index') }}">
                                            {{ __('Monthly Attendances') }}</a></li>
                                @endcan

                                @can('report-attendance')
                                    <li id="attendance_report"><a
                                            href="{{ route('report.attendance') }}">{{ __('Attendance Report') }}</a>
                                    </li>
                                @endcan

                                @can('report-task')
                                    <li id="task_report"><a
                                            href="{{ route('report.task') }}">{{ __('Task Report') }}</a></li>
                                @endcan
                                @can('report-employee')
                                    <li id="employees_report"><a
                                            href="{{ route('report.employees') }}">{{ __('Employees Report') }}</a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endif
                @endif

                @if ($isSuperAdmin || $loggedUser->canAny(['project-management', 'view-project', 'view-task']))
                    @if (
                        $isSuperAdmin ||
                            ((\App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'project') &&
                                $loggedUser->can('view-project')) ||
                                (\App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'task') &&
                                    $loggedUser->can('view-task'))))
                        <li class="has-dropdown {{ request()->is('project-management*') ? 'active' : '' }}">
                            <a href="#Project_Management" aria-expanded="false" data-toggle="collapse">
                                <i class="dripicons-checklist"></i><span>{{ __('Project Management') }}</span>
                            </a>
                            <ul id="Project_Management" class="collapse list-unstyled ">
                                @can('view-client')
                                    <li id="clients"><a href="{{ route('clients.index') }}">{{ __('Clients') }}</a>
                                    </li>
                                @endcan
                                @if ($isSuperAdmin || \App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'project'))
                                    @can('view-project')
                                        <li id="projects"><a
                                                href="{{ route('projects.index') }}">{{ trans('file.Projects') }}</a>
                                        </li>
                                    @endcan
                                @endif
                                @if ($isSuperAdmin || \App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'task'))
                                    @can('view-task')
                                        <li id="tasks"><a
                                                href="{{ route('tasks.index') }}">{{ trans('file.Tasks') }}</a>
                                        </li>
                                    @endcan
                                @endif
                            </ul>
                        </li>
                    @endif
                @endif

            @endif
            @can('view-ticket')
                @if (\App\Services\SubscriptionService::hasModule($loggedUser->company_id, 'tickets'))
                    <li class="{{ request()->is('tickets*') ? 'active' : '' }}">
                        <a href="{{ route('tickets.index') }}"> <i
                                class="dripicons-ticket"></i><span>{{ __('Support Tickets') }}</span>
                        </a>
                    </li>
                @endif
            @endcan
        </ul>
    </div>
</nav>
