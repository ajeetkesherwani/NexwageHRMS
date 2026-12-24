@extends('layout.main')
@push('css')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <style>
        #employee-location-map {
            height: 480px;
            min-height: 360px;
            border-radius: 8px;
            z-index: 1;
        }

        .employee-location-summary {
            min-height: 48px;
        }
    </style>
@endpush
@section('content')
    <style>
        /* Modernized Dashboard UI Styles */
        body {
            background-color: #f4f7f6;
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
            margin-bottom: 24px;
        }

        .card-body {
            /* padding: 2rem; */
        }

        h2,
        h3,
        h4 {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 1.5rem;
        }

        /* Form Improvements */
        label {
            font-weight: 600;
            color: #6c757d;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .form-control,
        .bootstrap-select>.dropdown-toggle {
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background-color: #f8fafc;
            padding: 0.6rem 1rem;
            transition: all 0.2s ease;
        }

        .form-control:focus,
        .bootstrap-select>.dropdown-toggle:focus {
            background-color: #ffffff;
            border-color: #4a90e2;
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.15);
        }

        /* Button Improvements */
        .btn {
            border-radius: 8px;
            padding: 0.5rem 1.25rem;
            font-weight: 500;
            transition: all 0.2s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #4a90e2 0%, #357abd 100%);
            border: none;
            box-shadow: 0 4px 6px rgba(53, 122, 189, 0.2);
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 12px rgba(53, 122, 189, 0.3);
        }

        /* Horizontal Tabs */
        .nav-tabs {
            border-bottom: 2px solid #edf2f7;
            margin-bottom: 1rem;
        }

        .nav-tabs li a {
            padding: 0.75rem 1.25rem;
            color: #718096;
            font-weight: 600;
            border: none !important;
            border-bottom: 2px solid transparent !important;
            border-radius: 0;
            transition: all 0.2s ease;
        }

        .nav-tabs li a:hover {
            color: #4a90e2;
            background-color: transparent;
        }

        .nav-tabs li a.active {
            color: #4a90e2 !important;
            background-color: transparent !important;
            border-bottom: 2px solid #4a90e2 !important;
        }

        /* Vertical Tabs (Sidebar) */
        .nav-tabs.vertical {
            border-bottom: none;
            border-right: 1px solid #edf2f7;
            padding-right: 1rem;
        }

        .nav-tabs.vertical li {
            border: none;
            display: block;
            width: 100%;
            margin-bottom: 0.5rem;
        }

        .nav-tabs.vertical li a {
            border-bottom: none !important;
            border-radius: 8px;
            padding: 0.85rem 1.25rem;
            text-align: left;
        }

        .nav-tabs.vertical li a:hover {
            background-color: #f7fafc;
        }

        .nav-tabs.vertical li a.active {
            background-color: #4a90e2 !important;
            color: white !important;
            box-shadow: 0 4px 10px rgba(74, 144, 226, 0.3);
        }

        .tab-pane {
            padding: 1rem 0;
        }

        hr {
            border-top: 1px solid #edf2f7;
            margin-top: 0;
        }
    </style>
    <section>
        @can('view-details-employee')
            <div class="container-fluid">
                <div class="card">
                    <div class="card-body">
                        <div class="text-center">
                            <h2>{{ $employee->user->username }}</h2>
                        </div>
                        <ul class="nav nav-tabs d-flex justify-content-between" id="myTab" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="general-tab" data-toggle="tab" href="#General" role="tab"
                                    aria-controls="General" aria-selected="true">{{ trans('file.General') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="profile-tab" data-toggle="tab" href="#Profile" role="tab"
                                    aria-controls="Profile" aria-selected="false">{{ trans('file.Profile') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="set_salary-tab" data-toggle="tab" href="#Set_salary" role="tab"
                                    aria-controls="Set_salary" aria-selected="false">{{ __('Set Salary') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="leave-tab" data-toggle="tab" href="#Leave" role="tab"
                                    aria-controls="Leave" aria-selected="false">{{ trans('file.Leave') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="employee_core_hr-tab" data-toggle="tab" href="#Employee_Core_hr"
                                    role="tab" aria-controls="Employee_Core_hr"
                                    aria-selected="false">{{ __('Core HR') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="employee_project_task-tab" data-toggle="tab"
                                    href="#Employee_project_task" role="tab" aria-controls="Employee_project_task"
                                    aria-selected="false">{{ trans('file.Project') }} & {{ trans('file.Task') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="employee_payslip-tab" data-toggle="tab" href="#Employee_Payslip"
                                    role="tab" aria-controls="Employee_Payslip"
                                    aria-selected="false">{{ trans('file.Payslip') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="attendancePolicyLogs-tab" data-toggle="tab" href="#AttendancePolicyLogs"
                                    role="tab" aria-controls="AttendancePolicyLogs"
                                    aria-selected="false">{{ __('Attendance LOP / Leave Log') }}</a>
                            </li>
                            <!-- <li class="nav-item">
                                                    <a class="nav-link" id="employee-location-tab" data-toggle="tab" href="#Employee_location"
                                                       role="tab" aria-controls="Employee_location" aria-selected="false">{{ __('Employee Location') }}</a>
                                                </li> -->
                            <li class="nav-item">
                                <a class="nav-link" id="remainingLeaveType-tab" data-toggle="tab" href="#remainingLeaveType"
                                    role="tab" aria-controls="remainingLeaveType"
                                    aria-selected="false">{{ trans('file.Remaining Leave') }}
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="taxDeclaration-tab" data-toggle="tab" href="#TaxDeclaration"
                                    role="tab" aria-controls="TaxDeclaration"
                                    aria-selected="false">{{ __('Income Declaration') }}
                                </a>
                            </li>
                            @if (strtolower($employee->tax_regime) === 'old')
                                <li class="nav-item">
                                    <a class="nav-link" id="oldRegimeDeclaration-tab" data-toggle="tab"
                                        href="#OldRegimeDeclaration" role="tab" aria-controls="OldRegimeDeclaration"
                                        aria-selected="false">{{ __('Old Regime Declaration') }}
                                    </a>
                                </li>
                            @endif
                        </ul>
                        <div class="tab-content" id="myTabContent">
                            <div class="tab-pane fade show active" id="General" role="tabpanel"
                                aria-labelledby="general-tab">
                                <!--Contents for General starts here-->
                                {{ __('General Info') }}
                                <hr>
                                <div class="row">
                                    <div class="col-md-2">
                                        <ul class="nav nav-tabs vertical" id="myTab" role="tablist">
                                            <li class="nav-item">
                                                <a class="nav-link active" id="basic-tab" data-toggle="tab" href="#Basic"
                                                    role="tab" aria-controls="Basic"
                                                    aria-selected="true">{{ trans('file.Basic') }}</a>
                                            </li>
                                            <!-- <li class="nav-item">
                                                                    <a class="nav-link" href="{{ route('immigrations.show', $employee) }}"
                                                                       id="immigration-tab" data-toggle="tab" data-table="immigration"
                                                                       data-target="#Immigration" role="tab" aria-controls="Immigration"
                                                                       aria-selected="false">{{ trans('file.Immigration') }}</a>
                                                                </li> -->
                                            <li class="nav-item">
                                                <a class="nav-link" href="{{ route('contacts.show', $employee) }}"
                                                    id="emergency-tab" data-toggle="tab" data-table="emergency"
                                                    data-target="#Emergency" role="tab" aria-controls="Emergency"
                                                    aria-selected="false">{{ __('Emergency Contacts') }}</a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link" href="{{ route('social_profile.show', $employee) }}"
                                                    id="social_profile-tab" data-toggle="tab" data-table="social_profile"
                                                    data-target="#Social_profile" role="tab"
                                                    aria-controls="Social_profile"
                                                    aria-selected="false">{{ __('Social Profile') }}</a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link" href="{{ route('documents.show', $employee) }}"
                                                    id="document-tab" data-toggle="tab" data-table="document"
                                                    data-target="#Document" role="tab" aria-controls="Document"
                                                    aria-selected="false">{{ trans('file.Document') }}</a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link" href="{{ route('qualifications.show', $employee) }}"
                                                    id="qualification-tab" data-toggle="tab" data-table="qualification"
                                                    data-target="#Qualification" role="tab" aria-controls="Qualification"
                                                    aria-selected="false">{{ trans('file.Qualification') }}</a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link" href="{{ route('work_experience.show', $employee) }}"
                                                    id="work_experience-tab" data-toggle="tab" data-table="work_experience"
                                                    data-target="#Work_experience" role="tab"
                                                    aria-controls="Work_experience"
                                                    aria-selected="false">{{ __('Work Experience') }}</a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link" href="{{ route('bank_account.show', $employee) }}"
                                                    id="bank_account-tab" data-toggle="tab" data-table="bank_account"
                                                    data-target="#Bank_account" role="tab" aria-controls="Bank_account"
                                                    aria-selected="false">{{ __('Bank Account') }}</a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link" href="#Change_password" id="change_password-tab"
                                                    data-toggle="tab" data-table="change_password"
                                                    data-target="#Change_password" role="tab"
                                                    aria-controls="Change_password"
                                                    aria-selected="false">{{ __('Change Password') }}</a>
                                            </li>
                                        </ul>
                                    </div>
                                @endcan
                                @can('modify-details-employee')
                                    <div class="col-md-10">
                                        <div class="card">
                                            <div class="card-body">
                                                <div class="tab-content" id="myTabContent">
                                                    <div class="tab-pane fade show active" id="Basic" role="tabpanel"
                                                        aria-labelledby="basic-tab">
                                                        <!--Contents for Basic starts here-->
                                                        <h3>{{ __('Basic Information') }}</h3>
                                                        <hr>
                                                        <span id="form_result"></span>
                                                        <form method="post" id="basic_sample_form" class="form-horizontal"
                                                            enctype="multipart/form-data" autocomplete="off">

                                                            @csrf
                                                            <div class="row">

                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ __('First Name') }} <span
                                                                            class="text-danger">*</span></label>
                                                                    <input type="text" name="first_name" id="first_name"
                                                                        placeholder="{{ __('First Name') }}" required
                                                                        class="form-control"
                                                                        value="{{ $employee->first_name }}">
                                                                </div>

                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ __('Last Name') }} <span
                                                                            class="text-danger">*</span></label>
                                                                    <input type="text" name="last_name" id="last_name"
                                                                        placeholder="{{ __('Last Name') }}" required
                                                                        class="form-control"
                                                                        value="{{ $employee->last_name }}">
                                                                </div>
                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ __('Emp Id') }} <span
                                                                            class="text-danger">*</span></label>
                                                                    <input type="text" name="staff_id" id="staff_id"
                                                                        placeholder="{{ __('Emp Id') }}" required
                                                                        class="form-control"
                                                                        value="{{ $employee->staff_id }}">
                                                                </div>

                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ trans('file.Username') }} <span
                                                                            class="text-danger">*</span></label>
                                                                    <input type="text" name="username" id="username"
                                                                        placeholder="{{ trans('file.Username') }}" required
                                                                        class="form-control"
                                                                        value="{{ $employee->user->username }}">
                                                                </div>

                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ trans('file.Email') }}</label>
                                                                    <input type="text" name="email" id="email"
                                                                        placeholder="{{ trans('file.Email') }}"
                                                                        class="form-control" value="{{ $employee->email }}">
                                                                </div>

                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ trans('file.Phone') }} <span
                                                                            class="text-danger">*</span></label>
                                                                    <input type="text" name="contact_no" id="contact_no"
                                                                        placeholder="{{ trans('file.Phone') }}" required
                                                                        class="form-control"
                                                                        value="{{ $employee->contact_no }}">
                                                                </div>

                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ trans('file.Address') }} </label>
                                                                    <input type="text" name="address" id="address"
                                                                        placeholder="Address"
                                                                        value="{{ $employee->address }}"
                                                                        class="form-control">
                                                                </div>

                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ trans('file.City') }} </label>
                                                                    <input type="text" name="city" id="city"
                                                                        placeholder="{{ trans('file.City') }}"
                                                                        value="{{ $employee->city }}" class="form-control">
                                                                </div>

                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ __('Date Of Birth') }} <span
                                                                            class="text-danger">*</span></label>
                                                                    <input type="text" name="date_of_birth"
                                                                        id="date_of_birth" required autocomplete="off"
                                                                        class="form-control date"
                                                                        value="{{ $employee->date_of_birth }}">
                                                                </div>

                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ trans('file.Pincode') }} </label>
                                                                    <input type="text" name="zip_code" id="zip_code"
                                                                        placeholder="{{ trans('file.Pincode') }}"
                                                                        value="{{ $employee->zip_code }}"
                                                                        class="form-control">
                                                                </div>


                                                                <div class="col-md-4">
                                                                    <div class="form-group">
                                                                        <label>{{ trans('file.Country') }}</label>
                                                                        <x-country-dropdown name="country" id="country"
                                                                            :selected="$employee->country"
                                                                            data-live-search-style="contains" />
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ trans('file.State') }}
                                                                    </label>
                                                                    <input type="hidden" name="state_hidden"
                                                                        value="{{ $employee->state }}" />
                                                                    <x-state-dropdown name="state" id="state"
                                                                        :selected="$employee->state" data-live-search-style="contains" />
                                                                </div>


                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ trans('file.Gender') }}</label>
                                                                    <input type="hidden" name="gender_hidden"
                                                                        value="{{ $employee->gender }}" />
                                                                    <select name="gender" id="gender"
                                                                        class="selectpicker form-control"
                                                                        data-live-search="true"
                                                                        data-live-search-style="contains"
                                                                        title="{{ __('Selecting', ['key' => trans('file.Gender')]) }}...">
                                                                        <option value="Male">{{ trans('file.Male') }}
                                                                        </option>
                                                                        <option value="Female">{{ trans('file.Female') }}
                                                                        </option>
                                                                        <option value="Other">{{ trans('file.Other') }}
                                                                        </option>
                                                                    </select>
                                                                </div>

                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ __('Marital Status') }} </label>
                                                                    <input type="hidden" name="marital_status_hidden"
                                                                        value="{{ $employee->marital_status }}" />
                                                                    <select name="marital_status" id="marital_status"
                                                                        class="selectpicker form-control"
                                                                        data-live-search="true"
                                                                        data-live-search-style="contains"
                                                                        title="{{ __('Selecting', ['key' => __('Marital Status')]) }}...">
                                                                        <option value="single">{{ trans('file.Single') }}
                                                                        </option>
                                                                        <option value="married">{{ trans('file.Married') }}
                                                                        </option>
                                                                        <option value="widowed">{{ trans('file.Widowed') }}
                                                                        </option>
                                                                        <option value="divorced">
                                                                            {{ trans('file.Divorced/Separated') }}</option>
                                                                    </select>
                                                                </div>

                                                                <div class="col-md-4">
                                                                    <div class="form-group">
                                                                        <label>{{ trans('file.Branch') }} <span
                                                                                class="text-danger">*</span></label>
                                                                        <input type="hidden" name="company_id_hidden"
                                                                            value="{{ $employee->company_id }}" />
                                                                        <select name="company_id" id="company_id"
                                                                            class="form-control selectpicker dynamic"
                                                                            data-live-search="true"
                                                                            data-live-search-style="contains"
                                                                            data-dependent="department_name"
                                                                            data-shift_name="shift_name"
                                                                            title="{{ __('Selecting', ['key' => trans('file.Branch')]) }}...">
                                                                            @foreach ($companies as $company)
                                                                                <option value="{{ $company->id }}">
                                                                                    {{ $company->company_name }}</option>
                                                                            @endforeach

                                                                        </select>
                                                                    </div>
                                                                </div>

                                                                <div class="col-md-4">
                                                                    <div class="form-group">
                                                                        <label>{{ trans('file.Department') }} <span
                                                                                class="text-danger">*</span> </label>
                                                                        <input type="hidden" name="department_id_hidden"
                                                                            value="{{ $employee->department_id }}" />
                                                                        <select name="department_id" id="department_id"
                                                                            class="selectpicker form-control designation"
                                                                            data-live-search="true"
                                                                            data-live-search-style="contains"
                                                                            data-designation_name="designation_name"
                                                                            title="{{ __('Selecting', ['key' => trans('file.Department')]) }}...">
                                                                            @foreach ($departments as $department)
                                                                                <option value="{{ $department->id }}">
                                                                                    {{ $department->department_name }}</option>
                                                                            @endforeach
                                                                        </select>
                                                                    </div>
                                                                </div>

                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ trans('file.Designation') }} <span
                                                                            class="text-danger">*</span> </label>
                                                                    <input type="hidden" name="designation_id_hidden"
                                                                        value="{{ $employee->designation_id }}" />
                                                                    <select name="designation_id" id="designation_id"
                                                                        class="selectpicker form-control"
                                                                        data-live-search="true"
                                                                        data-live-search-style="contains"
                                                                        title="{{ __('Selecting', ['key' => trans('file.Designation')]) }}...">
                                                                        @foreach ($designations as $designation)
                                                                            <option value="{{ $designation->id }}">
                                                                                {{ $designation->designation_name }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>

                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ __('Reporting Head') }}</label>
                                                                    <select name="reporting_head_id" id="reporting_head_id"
                                                                        class="selectpicker form-control"
                                                                        data-live-search="true"
                                                                        data-live-search-style="contains"
                                                                        title="{{ __('Select Reporting Head') }}...">
                                                                        <option value="">{{ __('None') }}</option>
                                                                        @php
                                                                            $reportingEmployees = \App\Models\Employee::where(
                                                                                'company_id',
                                                                                $employee->company_id,
                                                                            )
                                                                                ->where('is_active', 1)
                                                                                ->where('id', '!=', $employee->id)
                                                                                ->get([
                                                                                    'id',
                                                                                    'first_name',
                                                                                    'last_name',
                                                                                ]);
                                                                        @endphp
                                                                        @foreach ($reportingEmployees as $rep)
                                                                            <option value="{{ $rep->id }}"
                                                                                {{ $employee->reporting_to == $rep->id ? 'selected' : '' }}>
                                                                                {{ $rep->first_name }} {{ $rep->last_name }}
                                                                            </option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>

                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ trans('file.Role') }} <span
                                                                            class="text-danger">*</span></label>
                                                                    <input type="hidden" name="role_user_hidden"
                                                                        value="{{ $employee->role_users_id }}" />
                                                                    <select name="role_users_id" id="role_users_id" required
                                                                        @if ($employee->role_users_id == 1) disabled @endif
                                                                        class="selectpicker form-control"
                                                                        data-live-search="true"
                                                                        data-live-search-style="contains"
                                                                        title="{{ __('Selecting', ['key' => trans('file.Role')]) }}...">
                                                                        {{-- <option value="1">Admin</option>
                                                            <option value="2">Employee</option> --}}
                                                                        @foreach ($roles as $item)
                                                                            <option value="{{ $item->id }}">
                                                                                {{ $item->name }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>
                                                                {{-- <div class="col-md-4 form-group">
                                                                    <label>{{ __('Reporting Head') }}</label>
                                                                    <select name="reporting_to" id="reporting_to"
                                                                        class="selectpicker form-control"
                                                                        data-live-search="true"
                                                                        data-live-search-style="contains"
                                                                        title="{{ __('Selecting', ['key' => __('Reporting Head')]) }}...">
                                                                        <option value="">{{ __('None') }}</option>
                                                                        @foreach ($reportingHeads as $head)
                                                                            <option value="{{ $head->id }}"
                                                                                @if ((int) $employee->reporting_to === (int) $head->id) selected @endif>
                                                                                {{ $head->full_name }}
                                                                                @if ($head->staff_id)
                                                                                    ({{ $head->staff_id }})
                                                                                @endif
                                                                                @if ($head->role)
                                                                                    - {{ $head->role->name }}
                                                                                @endif
                                                                            </option>
                                                                        @endforeach
                                                                    </select>
                                                                </div> --}}

                                                                <div class="col-md-4">
                                                                    <div class="form-group">
                                                                        <label>{{ trans('file.Status') }} <span
                                                                                class="text-danger">*</span></label>
                                                                        <input type="hidden" name="status_id_hidden"
                                                                            value="{{ $employee->status_id }}" />
                                                                        <select name="status_id" id="status_id" required
                                                                            class="form-control selectpicker"
                                                                            data-live-search="true"
                                                                            data-live-search-style="contains"
                                                                            title="{{ __('Selecting', ['key' => trans('file.Status')]) }}...">
                                                                            @foreach ($statuses as $status)
                                                                                <option value="{{ $status->id }}">
                                                                                    {{ $status->status_title }}</option>
                                                                            @endforeach
                                                                        </select>
                                                                    </div>
                                                                </div>

                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ trans('file.Office_Shift') }} <span
                                                                            class="text-danger">*</span></label>
                                                                    <input type="hidden" name="office_shift_id_hidden"
                                                                        value="{{ $employee->office_shift_id }}" />
                                                                    <select name="office_shift_id" id="office_shift_id"
                                                                        class="selectpicker form-control"
                                                                        data-live-search="true"
                                                                        data-live-search-style="contains"
                                                                        title="{{ __('Selecting', ['key' => trans('file.Office Shift')]) }}...">
                                                                        @foreach ($office_shifts as $office_shift)
                                                                            <option value="{{ $office_shift->id }}">
                                                                                {{ $office_shift->shift_name }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>

                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ __('Date Of Joining') }} <span
                                                                            class="text-danger">*</span> </label>
                                                                    <input type="text" name="joining_date"
                                                                        id="joining_date" autocomplete="off"
                                                                        class="form-control date"
                                                                        value="{{ $employee->joining_date }}">
                                                                </div>

                                                                <div class="col-md-4 form-group">
                                                                    <label>{{ __('Date Of Leaving') }}</label>
                                                                    <input type="text" name="exit_date" id="exit_date"
                                                                        class="form-control date"
                                                                        value="{{ $employee->exit_date }}">
                                                                </div>

                                                                <div class="col-md-4">
                                                                    <label class="text-bold">{{ __('Attendance Type') }}
                                                                        <span class="text-danger">*</span></label>
                                                                    <select name="attendance_type" id="attendance_type"
                                                                        required class="selectpicker form-control"
                                                                        data-live-search="true"
                                                                        data-live-search-style="contains"
                                                                        title="{{ __('Select Login Type...') }}">
                                                                        <option value="general"
                                                                            @if ($employee->attendance_type == 'general') selected @endif>
                                                                            {{ __('General') }}</option>
                                                                        <option value="ip_based"
                                                                            @if ($employee->attendance_type == 'ip_based') selected @endif>
                                                                            {{ __('IP Based') }}</option>
                                                                    </select>
                                                                </div>

                                                                @include(
                                                                    'employee.partials.statutory_payroll_fields',
                                                                    [
                                                                        'pfEnabled' =>
                                                                            $employee->pf_enabled ?? true,
                                                                        'pfWageBasis' =>
                                                                            $employee->pf_wage_basis ??
                                                                            'statutory_ceiling',
                                                                        'pfDeductLop' =>
                                                                            $employee->pf_deduct_lop ?? false,
                                                                        'esiEnabled' =>
                                                                            $employee->esi_enabled ?? true,
                                                                        'esiDeductLop' =>
                                                                            $employee->esi_deduct_lop ?? false,
                                                                        'esiDeductAboveCeiling' =>
                                                                            $employee->esi_deduct_above_ceiling ??
                                                                            false,
                                                                        'indianStates' =>
                                                                            $indianStates ?? collect(),
                                                                        'esicNumber' => $employee->esic_number,
                                                                        'pfNumber' => $employee->pf_number,
                                                                        'uanNumber' => $employee->uan_number,
                                                                        'panNumber' => $employee->pan_number,
                                                                        'aadhaarNumber' =>
                                                                            $employee->aadhaar_number,
                                                                        'taxRegime' => $employee->tax_regime,
                                                                        'hraCityType' =>
                                                                            $employee->hra_residence_city_type ??
                                                                            'non_metro',
                                                                        'professionalTaxState' =>
                                                                            $employee->professional_tax_state,
                                                                        'isPtApplicable' =>
                                                                            $employee->is_pt_applicable ?? true,
                                                                    ]
                                                                )
                                                                <input type="hidden" name="tax_regime_hidden"
                                                                    value="{{ $employee->tax_regime }}" />
                                                                <input type="hidden" name="hra_residence_city_type_hidden"
                                                                    value="{{ $employee->hra_residence_city_type ?? 'non_metro' }}" />

                                                                {{-- <div class="col-md-4 form-group">
                                                        <label>{{__('Total Annual Leave')}}  (Year - {{date('Y')}})</label>
                                                        <input type="number" min="0" name="total_leave" id="total_leave" autocomplete="off" class="form-control" value="{{$employee->total_leave}}">
                                                    </div>
                                                    <div class="col-md-4 form-group">
                                                        <label>{{__('Remaining Leave')}}  (Year - {{date('Y')}})</label>
                                                        <input type="number" readonly name="remaining_leave" id="remaining_leave" autocomplete="off" class="form-control" value="{{$employee->remaining_leave}}">
                                                        <small class="text-danger"><i>(Read Only)</i></small>
                                                    </div> --}}


                                                                {{-- <div class="col-md-4"></div> --}}
                                                                <div class="col-md-4"></div>

                                                                <div class="col-md-12">
                                                                    <hr>
                                                                    <h3>{{ __('Bank Account Information') }}</h3>
                                                                </div>
                                                                <div class="col-md-4 form-group">
                                                                    <label class="text-bold">{{ __('Bank Name') }} *</label>
                                                                    <input type="text" name="bank_name" id="bank_name"
                                                                        placeholder="{{ __('Bank Name') }}"
                                                                        pattern="[A-Za-z\s.&-]+"
                                                                        class="form-control"
                                                                        value="{{ $employee->bankAccount->bank_name ?? '' }}">
                                                                </div>
                                                                <div class="col-md-4 form-group">
                                                                    <label
                                                                        class="text-bold">{{ __('Account Number') }} *</label>
                                                                    <input type="text" name="account_number"
                                                                        id="account_number"
                                                                        placeholder="{{ __('Account Number') }}"
                                                                        pattern="[0-9]{9,18}" maxlength="18"
                                                                        class="form-control"
                                                                        value="{{ $employee->bankAccount->account_number ?? '' }}">
                                                                </div>
                                                                <div class="col-md-4 form-group">
                                                                    <label class="text-bold">{{ __('IFSC Code') }} *</label>
                                                                    <input type="text" name="ifsc_code" id="ifsc_code"
                                                                        placeholder="{{ __('e.g. SBIN0000456') }}"
                                                                        pattern="[A-Za-z]{4}0[A-Za-z0-9]{6}" maxlength="11"
                                                                        oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'')"
                                                                        class="form-control"
                                                                        value="{{ $employee->bankAccount->bank_code ?? '' }}">
                                                                </div>
                                                                <div class="col-md-4 form-group">
                                                                    <label class="text-bold">{{ __('Branch Name') }} *</label>
                                                                    <input type="text" name="branch_name" id="branch_name"
                                                                        placeholder="{{ __('Branch Name') }}"
                                                                        pattern="[A-Za-z0-9\s.,-]{2,}"
                                                                        class="form-control"
                                                                        value="{{ $employee->bankAccount->bank_branch ?? '' }}">
                                                                </div>
                                                                <div class="col-md-4 form-group">
                                                                    <label class="text-bold">{{ __('Account Type') }}</label>
                                                                    <input type="hidden" name="account_type_hidden"
                                                                        value="{{ $employee->bankAccount->account_title ?? '' }}" />
                                                                    <select name="account_type" id="account_type"
                                                                        class="selectpicker form-control"
                                                                        title="{{ __('Select Account Type...') }}">
                                                                        <option value="Savings">{{ __('Savings') }}</option>
                                                                        <option value="Current">{{ __('Current') }}</option>
                                                                    </select>
                                                                </div>

                                                                <div class="mt-3 form-group row">
                                                                    <div class="form-group row mb-0">
                                                                        <div class="col-md-6 offset-md-4">
                                                                            <button type="submit" class="btn btn-primary">
                                                                                {{ trans('file.Save') }}
                                                                            </button>
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                            </div>
                                                        </form>
                                                    </div>
                                                @endcan

                                                @can('view-details-employee')
                                                    <div class="tab-pane fade" id="Immigration" role="tabpanel"
                                                        aria-labelledby="immigration-tab">
                                                        {{ __('Assigned Immigration') }}
                                                        <hr>
                                                        @include('employee.immigration.index')
                                                    </div>
                                                    <div class="tab-pane fade" id="Emergency" role="tabpanel"
                                                        aria-labelledby="emergency-tab">
                                                        {{ __('Emergency Contacts') }}
                                                        <hr>
                                                        @include('employee.emergency_contacts.index')
                                                    </div>
                                                    <div class="tab-pane fade" id="Change_password" role="tabpanel"
                                                        aria-labelledby="change_password-tab">
                                                        {{ __('Change Password') }}
                                                        <hr>
                                                        <span id="password_form_result"></span>
                                                        <form method="post" id="password_sample_form"
                                                            class="form-horizontal" autocomplete="off">
                                                            @csrf
                                                            <div class="row">
                                                                <div class="col-md-6 form-group">
                                                                    <label>{{ __('New Password') }} <span
                                                                            class="text-danger">*</span></label>
                                                                    <div class="input-group">
                                                                        <input type="password" name="password" id="password"
                                                                            placeholder="{{ __('New Password') }}" required
                                                                            class="form-control">
                                                                        <div class="input-group-append">
                                                                            <button type="button"
                                                                                class="btn btn-outline-secondary toggle-pass-visibility"
                                                                                data-target="#password">
                                                                                <i class="fa fa-eye"></i>
                                                                            </button>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-6 form-group">
                                                                    <label>{{ __('Confirm Password') }} <span
                                                                            class="text-danger">*</span></label>
                                                                    <div class="input-group">
                                                                        <input type="password" name="password_confirmation"
                                                                            id="password_confirmation"
                                                                            placeholder="{{ __('Confirm Password') }}"
                                                                            required class="form-control">
                                                                        <div class="input-group-append">
                                                                            <button type="button"
                                                                                class="btn btn-outline-secondary toggle-pass-visibility"
                                                                                data-target="#password_confirmation">
                                                                                <i class="fa fa-eye"></i>
                                                                            </button>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="form-group">
                                                                <div class="form-actions">
                                                                    <button type="submit" class="btn btn-primary"><i
                                                                            class="fa fa-check-square-o"></i>
                                                                        {{ trans('file.Update') }}</button>
                                                                </div>
                                                            </div>
                                                        </form>
                                                    </div>
                                                    <div class="tab-pane fade" id="Social_profile" role="tabpanel"
                                                        aria-labelledby="social_profile-tab">
                                                        {{ __('Social Profile') }}
                                                        <hr>
                                                        @include('employee.social_profile.index')
                                                    </div>
                                                    <div class="tab-pane fade" id="Document" role="tabpanel"
                                                        aria-labelledby="document-tab">
                                                        {{ __('All Documents') }}
                                                        <hr>
                                                        @include('employee.documents.index')
                                                    </div>
                                                    <div class="tab-pane fade" id="Qualification" role="tabpanel"
                                                        aria-labelledby="qualification-tab">
                                                        {{ __('All Qualifications') }}
                                                        <hr>
                                                        @include('employee.qualifications.index')
                                                    </div>
                                                    <div class="tab-pane fade" id="Work_experience" role="tabpanel"
                                                        aria-labelledby="work_experience-tab">
                                                        {{ __('Work Experience') }}
                                                        <hr>
                                                        @include('employee.work_experience.index')
                                                    </div>
                                                    <div class="tab-pane fade" id="Bank_account" role="tabpanel"
                                                        aria-labelledby="bank_account-tab">
                                                        {{ __('Bank Account') }}
                                                        <hr>
                                                        @include('employee.bank_account.index')
                                                    </div>


                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!--Contents for General Ends here-->
                            </div>
                            <div class="tab-pane fade" id="Profile" role="tabpanel" aria-labelledby="profile-tab">
                                <!--Contents for Profile starts here-->
                                {{ __('Profile Picture') }}
                                <hr>

                                @include('employee.profile_picture.index')

                                <!--Contents for Profile ends here-->
                            </div>

                            <div class="tab-pane fade" id="Set_salary" role="tabpanel" aria-labelledby="set_salary-tab">
                                <!--Contents for Contact starts here-->
                                {{ __('Salary Info') }}
                                <hr>
                                @include('employee.salary.index')

                                <!--Contents for Contact ends here-->
                            </div>

                            <div class="tab-pane fade" id="Leave" role="tabpanel" aria-labelledby="leave-tab">
                                <!--Contents for Contact starts here-->
                                {{ __('Leave Info') }}
                                <hr>
                                @include('employee.leave.index')

                                <!--Contents for Contact ends here-->
                            </div>

                            <div class="tab-pane fade" id="Employee_Core_hr" role="tabpanel"
                                aria-labelledby="employee_core_hr-tab">
                                <!--Contents for Contact starts here-->
                                {{ __('Core HR') }}
                                <hr>
                                @php
                                    $employeeProbation = \App\Models\EmployeeProbation::where('employee_id', $employee->id)->latest('id')->first();
                                @endphp
                                @if ($employeeProbation)
                                    <div class="card mb-3 border-info">
                                        <div class="card-header bg-light font-weight-bold">
                                            {{ __('Probation Period') }}
                                        </div>
                                        <div class="card-body py-2">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <strong>{{ __('Status') }}:</strong>
                                                    <span class="badge badge-info">{{ ucfirst(str_replace('_', ' ', $employeeProbation->status ?? '-')) }}</span>
                                                </div>
                                                <div class="col-md-3">
                                                    <strong>{{ __('Start Date') }}:</strong>
                                                    {{ $employeeProbation->probation_start ? \Carbon\Carbon::parse($employeeProbation->probation_start)->format('d-m-Y') : '-' }}
                                                </div>
                                                <div class="col-md-3">
                                                    <strong>{{ __('End Date') }}:</strong>
                                                    {{ $employeeProbation->probation_end ? \Carbon\Carbon::parse($employeeProbation->probation_end)->format('d-m-Y') : '-' }}
                                                </div>
                                                @if (!empty($employeeProbation->extended_till))
                                                    <div class="col-md-3">
                                                        <strong>{{ __('Extended Till') }}:</strong>
                                                        {{ \Carbon\Carbon::parse($employeeProbation->extended_till)->format('d-m-Y') }}
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endif
                                @include('employee.core_hr.award.index')

                                <!--Contents for Contact ends here-->
                            </div>

                            <div class="tab-pane fade" id="Employee_project_task" role="tabpanel"
                                aria-labelledby="employee_project_task-tab">
                                <!--Contents for Contact starts here-->
                                {{ trans('file.Project') }} & {{ trans('file.Task') }}
                                <hr>
                                @include('employee.project_task.index')

                                <!--Contents for Contact ends here-->
                            </div>

                            <div class="tab-pane fade" id="Employee_Payslip" role="tabpanel"
                                aria-labelledby="employee_payslip-tab">
                                <!--Contents for Contact starts here-->
                                {{ trans('file.Payslip') }}
                                <hr>
                                @include('employee.payslip.index')
                                <!--Contents for Contact ends here-->
                            </div>


                            <div class="tab-pane fade" id="AttendancePolicyLogs" role="tabpanel"
                                aria-labelledby="attendancePolicyLogs-tab">
                                @include('employee.attendance_policy_logs.index')
                            </div>

                            <div class="tab-pane fade" id="Employee_location" role="tabpanel"
                                aria-labelledby="employee-location-tab">
                                <div class="d-flex flex-wrap align-items-end justify-content-between mb-3">
                                    <div>
                                        <h3 class="mb-1">{{ __('Employee Location') }}</h3>
                                        <small
                                            class="text-muted">{{ __('Review the latest saved location and the employee route for a selected attendance date.') }}</small>
                                    </div>
                                    <div class="d-flex align-items-end mt-2">
                                        <div class="form-group mb-0 mr-2">
                                            <label for="employee-location-date">{{ __('Attendance Date') }}</label>
                                            <input type="date" id="employee-location-date" class="form-control"
                                                value="{{ now()->format('Y-m-d') }}">
                                        </div>
                                        <button type="button" id="refresh-employee-location"
                                            class="btn btn-primary">{{ __('Refresh') }}</button>
                                    </div>
                                </div>
                                <div id="employee-location-summary" class="employee-location-summary alert alert-light"
                                    role="status">{{ __('Choose a date or refresh to load location history.') }}</div>
                                <div id="employee-location-distance" class="d-none mb-2">
                                    <span class="badge"
                                        style="background:linear-gradient(135deg,#1565c0,#1976d2);color:#fff;font-size:0.85rem;padding:6px 14px;border-radius:20px;box-shadow:0 2px 6px rgba(21,101,192,0.3);">
                                        <i class="fa fa-road" style="margin-right:6px;"></i>
                                        {{ __('Total Distance') }}:&nbsp;<span id="employee-distance-value">0 m</span>
                                    </span>
                                </div>
                                <div id="employee-location-map" aria-label="{{ __('Employee location route map') }}"></div>
                                <small
                                    class="d-block text-muted mt-2">{{ __('Route line connects the GPS points received during attendance.') }}</small>
                            </div>

                            <div class="tab-pane fade" id="remainingLeaveType" role="tabpanel"
                                aria-labelledby="remainingLeaveType-tab">
                                {{ trans('file.Remaining Leave') }}
                                <hr>
                                @include('employee.remaining_leave.index')
                            </div>

                            <div class="tab-pane fade" id="TaxDeclaration" role="tabpanel"
                                aria-labelledby="taxDeclaration-tab">
                                {{ __('Income Declaration') }}
                                <hr>
                                @include('employee.tax_declaration.index')
                            </div>

                            @if (strtolower($employee->tax_regime) === 'old')
                                <div class="tab-pane fade" id="OldRegimeDeclaration" role="tabpanel"
                                    aria-labelledby="oldRegimeDeclaration-tab">
                                    {{ __('Old Regime Declaration') }}
                                    <hr>
                                    @include('employee.old_regime_declaration.index')
                                </div>
                            @endif

                        </div>
                    </div>
                </div>
            </div>
        @endcan

    </section>



@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        (function($) {
            let employeeLocationMap = null;
            let employeeLocationLayers = null;
            let employeeLocationRefreshTimer = null;
            let employeeLocationRequestId = 0;
            let employeeLocationHasLoaded = false;
            let employeeLocationLoadedDate = null;
            const employeeLocationNameCache = {};
            const employeeLocationUrl = @json(route('employees.location', $employee));

            const tileUrl = @json(config('services.maps.tile_url')) || 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
            const tileAttribution = @json(config('services.maps.tile_attribution')) ||
                '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

            function initializeEmployeeLocationMap() {
                if (employeeLocationMap) {
                    setTimeout(function() {
                        employeeLocationMap.invalidateSize();
                    }, 200);
                    return;
                }

                employeeLocationMap = L.map('employee-location-map').setView([20.5937, 78.9629], 5);
                L.tileLayer(tileUrl, {
                    maxZoom: 19,
                    attribution: tileAttribution
                }).addTo(employeeLocationMap);
                employeeLocationLayers = L.layerGroup().addTo(employeeLocationMap);

                setTimeout(function() {
                    if (employeeLocationMap) employeeLocationMap.invalidateSize();
                }, 200);
            }

            function loadEmployeeLocationHistory() {
                const selectedDate = $('#employee-location-date').val();
                if (!selectedDate) return;
                const requestId = ++employeeLocationRequestId;

                if (!employeeLocationHasLoaded || employeeLocationLoadedDate !== selectedDate) {
                    $('#employee-location-summary').removeClass('alert-danger alert-success alert-warning').addClass(
                        'alert-light').text('{{ __('Loading location history...') }}');
                }

                $.getJSON(employeeLocationUrl, {
                        date: selectedDate
                    })
                    .done(function(response) {
                        if (requestId !== employeeLocationRequestId) return;
                        const data = response.data || {};
                        const points = Array.isArray(data.points) ? data.points : [];
                        const labels = {
                            live: '{{ __('Live location') }}',
                            location_stale: '{{ __('Location is stale') }}',
                            waiting_for_location: '{{ __('Punched in; waiting for location update') }}',
                            attendance_complete: '{{ __('Attendance completed') }}',
                            no_attendance: '{{ __('No attendance record for this date') }}'
                        };
                        const latest = data.latest_location;
                        const statusMessage = labels[data.tracking_status] ||
                            '{{ __('Location status unavailable') }}';
                        let latestCoordinates = '';

                        if (latest) {
                            latestCoordinates = Number(latest.latitude).toFixed(6) + ', ' + Number(latest.longitude)
                                .toFixed(6);
                        }
                        const summaryClass = data.tracking_status === 'live' ?
                            'alert-success' :
                            (['location_stale', 'waiting_for_location'].includes(data.tracking_status) ?
                                'alert-warning' : 'alert-light');
                        const cacheKey = latestCoordinates;
                        const renderLocationSummary = function(locationName) {
                            let message = statusMessage;
                            if (latest) {
                                const reportedAt = new Date(latest.recorded_at).toLocaleString();
                                message += ' | {{ __('Last update') }}: ' + reportedAt + ' | ' +
                                    (locationName ? locationName + ' (' + latestCoordinates + ')' :
                                        latestCoordinates);
                            }
                            message += ' | ' + points.length + ' {{ __('location points') }}';
                            $('#employee-location-summary')
                                .removeClass('alert-light alert-danger alert-success alert-warning')
                                .addClass(summaryClass)
                                .text(message);
                        };

                        employeeLocationHasLoaded = true;
                        employeeLocationLoadedDate = selectedDate;

                        if (latest) {
                            const updateLocationName = function(locationName) {
                                if (requestId !== employeeLocationRequestId || selectedDate !== $(
                                        '#employee-location-date').val()) return;
                                renderLocationSummary(locationName);
                            };

                            if (employeeLocationNameCache[cacheKey]) {
                                updateLocationName(employeeLocationNameCache[cacheKey]);
                            } else {
                                renderLocationSummary(null);
                                $.ajax({
                                    url: 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' +
                                        encodeURIComponent(latest.latitude) + '&lon=' + encodeURIComponent(
                                            latest.longitude),
                                    type: 'GET',
                                    dataType: 'json',
                                    timeout: 5000,
                                    headers: {
                                        'Accept-Language': 'en'
                                    }
                                }).done(function(geocodedLocation) {
                                    if (geocodedLocation && geocodedLocation.display_name) {
                                        employeeLocationNameCache[cacheKey] = geocodedLocation.display_name;
                                        updateLocationName(geocodedLocation.display_name);
                                    }
                                });
                            }
                        } else {
                            renderLocationSummary(null);
                        }

                        if (!employeeLocationLayers) {
                            initializeEmployeeLocationMap();
                        }
                        employeeLocationLayers.clearLayers();
                        $('#employee-location-distance').addClass('d-none');
                        if (!points.length) {
                            if (employeeLocationMap) employeeLocationMap.invalidateSize();
                            return;
                        }

                        const latLngs = points.map(point => [Number(point.latitude), Number(point.longitude)]);
                        const roadCoords = (Array.isArray(data.route_coordinates) && data.route_coordinates.length >
                                1) ?
                            data.route_coordinates :
                            latLngs;

                        // Draw road-following polyline directly from server response (No CORS)
                        if (roadCoords.length > 1) {
                            L.polyline(roadCoords, {
                                color: '#1565c0',
                                weight: 5,
                                opacity: 0.9,
                                lineJoin: 'round'
                            }).addTo(employeeLocationLayers);
                        }

                        // Add circle markers for all intermediate points so they are visible
                        points.forEach(function(pt, idx) {
                            const coord = [Number(pt.latitude), Number(pt.longitude)];
                            const timeText = new Date(pt.recorded_at).toLocaleTimeString();
                            if (idx > 0 && idx < points.length - 1) {
                                L.circleMarker(coord, {
                                    radius: 5,
                                    fillColor: '#1976d2',
                                    color: '#fff',
                                    weight: 1,
                                    fillOpacity: 0.8
                                }).bindPopup('<b>{{ __('Point') }} #' + (idx + 1) + '</b><br>' +
                                    timeText).addTo(employeeLocationLayers);
                            }
                        });

                        // Sort points chronologically for markers so First and Latest are accurate
                        const chronological = [...points].sort((a, b) => a.id - b.id);
                        const firstPoint = chronological[0];
                        const lastPoint = chronological[chronological.length - 1];
                        L.marker([Number(firstPoint.latitude), Number(firstPoint.longitude)])
                            .bindPopup('<b>{{ __('First location point') }}</b><br>' + new Date(firstPoint
                                .recorded_at).toLocaleString())
                            .addTo(employeeLocationLayers);

                        if (chronological.length > 1) {
                            L.marker([Number(lastPoint.latitude), Number(lastPoint.longitude)])
                                .bindPopup('<b>{{ __('Latest route point') }}</b><br>' + new Date(lastPoint
                                    .recorded_at).toLocaleString())
                                .addTo(employeeLocationLayers);
                        }

                        // ── Total distance covered (Haversine) ──────────────────
                        (function() {
                            function haversineKm(lat1, lon1, lat2, lon2) {
                                const R = 6371;
                                const dLat = (lat2 - lat1) * Math.PI / 180;
                                const dLon = (lon2 - lon1) * Math.PI / 180;
                                const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                                    Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                                    Math.sin(dLon / 2) * Math.sin(dLon / 2);
                                return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                            }

                            let totalKm = 0;
                            for (let i = 1; i < chronological.length; i++) {
                                totalKm += haversineKm(
                                    Number(chronological[i - 1].latitude), Number(chronological[i - 1]
                                        .longitude),
                                    Number(chronological[i].latitude), Number(chronological[i].longitude)
                                );
                            }

                            const distText = totalKm >= 1 ?
                                totalKm.toFixed(2) + ' km' :
                                Math.round(totalKm * 1000) + ' m';

                            $('#employee-distance-value').text(distText);
                            $('#employee-location-distance').removeClass('d-none');
                        })();

                        setTimeout(function() {
                            if (!employeeLocationMap) return;
                            employeeLocationMap.invalidateSize();
                            if (latLngs.length === 1) {
                                employeeLocationMap.setView(latLngs[0], 16);
                            } else {
                                employeeLocationMap.fitBounds(L.latLngBounds(latLngs).pad(0.15), {
                                    maxZoom: 16
                                });
                            }
                        }, 150);
                    })
                    .fail(function(xhr) {
                        if (requestId !== employeeLocationRequestId) return;
                        if (employeeLocationHasLoaded && employeeLocationLoadedDate === selectedDate) return;
                        const message = (xhr.responseJSON && xhr.responseJSON.message) ||
                            '{{ __('Could not load location history.') }}';
                        $('#employee-location-summary').removeClass('alert-light alert-success').addClass(
                            'alert-danger').text(message);
                    });
            }

            $('#employee-location-tab').on('shown.bs.tab', function() {
                initializeEmployeeLocationMap();
                loadEmployeeLocationHistory();
                if (employeeLocationRefreshTimer) clearInterval(employeeLocationRefreshTimer);
                employeeLocationRefreshTimer = setInterval(function() {
                    if ($('#employee-location-date').val() === '{{ now()->format('Y-m-d') }}') {
                        loadEmployeeLocationHistory();
                    }
                }, 60000);
            });

            $('#employee-location-tab').on('hidden.bs.tab', function() {
                if (employeeLocationRefreshTimer) {
                    clearInterval(employeeLocationRefreshTimer);
                    employeeLocationRefreshTimer = null;
                }
            });
            $('#employee-location-date').on('change', loadEmployeeLocationHistory);
            $('#refresh-employee-location').on('click', loadEmployeeLocationHistory);
        })(jQuery);
    </script>
@endpush


@push('scripts')
    <script type="text/javascript">
        function updateEmployeeRoleOptions(companyId, selectedRoleId) {
            var _token = $('input[name="_token"]').val();

            $.ajax({
                url: "{{ route('dynamic_roles') }}",
                method: "POST",
                data: {
                    company_id: companyId,
                    _token: _token
                },
                success: function(result) {
                    $('#role_users_id').html(result);
                    $('#role_users_id').selectpicker('refresh');

                    if (selectedRoleId !== undefined && selectedRoleId !== null && selectedRoleId !== '') {
                        $('#role_users_id').selectpicker('val', String(selectedRoleId));
                    } else {
                        $('#role_users_id').selectpicker('val', '');
                    }
                }
            });
        }

        function setEmployeeStateOptions(optionHtml, selectedValue) {
            const $state = $('#state');
            $state.html('<option value=""></option>' + (optionHtml || ''));
            $state.selectpicker('refresh');

            if (selectedValue !== undefined && selectedValue !== null && selectedValue !== '') {
                $state.selectpicker('val', String(selectedValue));
            } else {
                $state.selectpicker('val', '');
            }
        }

        function clearEmployeeStates() {
            setEmployeeStateOptions('', '');
        }

        function loadEmployeeStatesByCountry(countryId, selectedStateId) {
            if (!countryId) {
                clearEmployeeStates();
                return;
            }

            $.ajax({
                url: "{{ route('dynamic_state') }}",
                method: "POST",
                data: {
                    _token: $('input[name="_token"]').val(),
                    value: countryId
                },
                success: function(optionHtml) {
                    setEmployeeStateOptions(optionHtml, selectedStateId);
                },
                error: function() {
                    clearEmployeeStates();
                }
            });
        }

        $('#gender').selectpicker('val', $('input[name="gender_hidden"]').val());
        $('#role_users_id').selectpicker('val', $('input[name="role_user_hidden"]').val());
        $('#marital_status').selectpicker('val', $('input[name="marital_status_hidden"]').val());

        $('#company_id').selectpicker('val', $('input[name="company_id_hidden"]').val());
        updateEmployeeRoleOptions($('input[name="company_id_hidden"]').val(), $('input[name="role_user_hidden"]').val());
        $('#department_id').selectpicker('val', $('input[name="department_id_hidden"]').val());
        $('#designation_id').selectpicker('val', $('input[name="designation_id_hidden"]').val());

        $('#status_id').selectpicker('val', $('input[name="status_id_hidden"]').val());
        $('#office_shift_id').selectpicker('val', $('input[name="office_shift_id_hidden"]').val());
        $('#tax_regime').selectpicker('val', $('input[name="tax_regime_hidden"]').val());
        $('#hra_residence_city_type').selectpicker('val', $('input[name="hra_residence_city_type_hidden"]').val() ||
            'non_metro');
        $('#account_type').selectpicker('val', $('input[name="account_type_hidden"]').val());


        $(document).ready(function() {

            let date = $('.date');
            date.datepicker({
                format: '{{ env('Date_Format_JS') }}',
                autoclose: true,
                todayHighlight: true
            });

            let month_year = $('.month_year');
            month_year.datepicker({
                format: "MM-yyyy",
                startView: "months",
                minViewMode: 1,
                autoclose: true,
            }).datepicker("setDate", new Date());

            loadEmployeeStatesByCountry($('#country').val(), $('input[name="state_hidden"]').val());

            $('#country').on('changed.bs.select', function() {
                loadEmployeeStatesByCountry($(this).val(), '');
            });

            $(document).on('input', '#pan_number', function() {
                $(this).val($(this).val().toUpperCase());
            });

            $(document).on('input', '#aadhaar_number', function() {
                $(this).val($(this).val().replace(/[^0-9]/g, '').substring(0, 12));
            });
        });

        $('[data-table="immigration"]').one('click', function(e) {
            @include('employee.immigration.index_js')

        });

        $('[data-table="emergency"]').one('click', function(e) {
            @include('employee.emergency_contacts.index_js')
        });

        $('[data-table="document"]').one('click', function(e) {
            @include('employee.documents.index_js')
        });

        $('[data-table="qualification"]').one('click', function(e) {
            @include('employee.qualifications.index_js')
        });

        $('[data-table="work_experience"]').one('click', function(e) {
            @include('employee.work_experience.index_js')
        });

        $('[data-table="bank_account"]').one('click', function(e) {
            @include('employee.bank_account.index_js')
        });

        $('#profile-tab').one('click', function(e) {
            @include('employee.profile_picture.index_js')
        });

        $('#set_salary-tab').one('click', function(e) {
            @include('employee.salary.basic.index_js') //employee.salary.index_js.blade.php - both are same
        });

        $('#payroll_allowances-tab').on('shown.bs.tab', function() {
            if (typeof window.initEmployeePayrollAllowances === 'function') {
                window.initEmployeePayrollAllowances();
            }
        });

        $('#payroll_perquisites-tab').on('shown.bs.tab', function() {
            if (typeof window.initEmployeePayrollPerquisites === 'function') {
                window.initEmployeePayrollPerquisites();
            }
        });

        $('#salary_commission-tab').one('click', function() {
            @include('employee.salary.commission.index_js')
        });

        $('#salary_deduction-tab').one('click', function() {
            @include('employee.salary.deduction.index_js')
        });

        $('#other_payment-tab').one('click', function() {
            @include('employee.salary.other_payment.index_js')
        });

        $('#salary_overtime-tab').one('click', function() {
            @include('employee.salary.overtime.index_js')
        });

        $('#salary_arrear-tab').one('click', function() {
            @include('employee.salary.arrear.index_js')
        });


        $('#leave-tab').one('click', function(e) {
            @include('employee.leave.index_js')
        });


        $('#attendancePolicyLogs-tab').one('click', function(e) {
            @include('employee.attendance_policy_logs.index_js')
        });

        $('#remainingLeaveType-tab').one('click', function(e) {
            @include('employee.remaining_leave.index_js')
        });



        $('#employee_core_hr-tab').one('click', function(e) {
            @include('employee.core_hr.award.index_js')
        });

        $('#employee_travel-tab').one('click', function(e) {
            @include('employee.core_hr.travel.index_js')
        });

        $('#employee_training-tab').one('click', function(e) {
            @include('employee.core_hr.training.index_js')
        });

        $('#employee_ticket-tab').one('click', function(e) {
            @include('employee.core_hr.ticket.index_js')
        });


        $('#employee_transfer-tab').one('click', function(e) {
            @include('employee.core_hr.transfer.index_js')
        });


        $('#employee_promotion-tab').one('click', function(e) {
            @include('employee.core_hr.promotion.index_js')
        });

        $('#employee_complaint-tab').one('click', function(e) {
            @include('employee.core_hr.complaint.index_js')
        });


        $('#employee_warning-tab').one('click', function(e) {
            @include('employee.core_hr.warning.index_js')
        });

        $('#employee_project_task-tab').one('click', function(e) {
            @include('employee.project_task.project.index_js')

        });

        $('#employee_task-tab').one('click', function(e) {
            @include('employee.project_task.task.index_js')
        });

        $('#employee_payslip-tab').one('click', function(e) {
            @include('employee.payslip.index_js')
        });


        $('#basic_sample_form').on('submit', function(event) {
            event.preventDefault();
            var attendance_type = $("#attendance_type").val();
            // console.log(attendance_type);

            $.ajax({
                url: "{{ route('employees_basicInfo.update', $employee->id) }}",
                method: "POST",
                data: new FormData(this),
                contentType: false,
                cache: false,
                processData: false,
                dataType: "json",
                success: function(data) {
                    console.log(data);
                    var html = '';
                    if (data.errors) {
                        html = '<div class="alert alert-danger">';
                        for (var count = 0; count < data.errors.length; count++) {
                            html += '<p>' + data.errors[count] + '</p>';
                        }
                        html += '</div>';
                    }
                    if (data.error) {
                        html = '<div class="alert alert-danger"><p>' + data.error + '</p></div>';
                    }
                    if (data.success) {
                        $('#remaining_leave').val(data.remaining_leave)
                        html = '<div class="alert alert-success">' + data.success + '</div>';
                    }
                    $('#form_result').html(html).slideDown(300).delay(5000).slideUp(300);
                }
            });
        });

        $(document).on('click', '.toggle-pass-visibility', function() {
            var targetInput = $($(this).data('target'));
            var icon = $(this).find('i');
            if (targetInput.attr('type') === 'password') {
                targetInput.attr('type', 'text');
                icon.removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                targetInput.attr('type', 'password');
                icon.removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });

        $('#company_id').change(function() {
            updateEmployeeRoleOptions($(this).val());
        });

        $('#password_sample_form').on('submit', function(event) {
            event.preventDefault();
            $.ajax({
                url: "{{ route('employees_password.update', $employee->id) }}",
                method: "POST",
                data: new FormData(this),
                contentType: false,
                cache: false,
                processData: false,
                dataType: "json",
                success: function(data) {
                    var html = '';
                    if (data.errors) {
                        html = '<div class="alert alert-danger">';
                        for (var count = 0; count < data.errors.length; count++) {
                            html += '<p>' + data.errors[count] + '</p>';
                        }
                        html += '</div>';
                    }
                    if (data.success) {
                        html = '<div class="alert alert-success">' + data.success + '</div>';
                        $('#password_sample_form')[0].reset();
                    }
                    $('#password_form_result').html(html).slideDown(300).delay(5000).slideUp(300);
                }
            });
        });

        $('.dynamic').change(function() {
            if ($(this).val() !== '') {
                let value = $(this).val();
                let dependent = $(this).data('shift_name');
                let _token = $('input[name="_token"]').val();
                $.ajax({
                    url: "{{ route('dynamic_office_shifts') }}",
                    method: "POST",
                    data: {
                        value: value,
                        _token: _token,
                        dependent: dependent
                    },
                    success: function(result) {
                        $('select').selectpicker("destroy");
                        $('#office_shift_id').html(result);
                        $('#designation_id').html('');
                        $('select').selectpicker();
                    }
                });
            }
        });

        $('.dynamic').change(function() {
            if ($(this).val() !== '') {
                let value = $(this).val();
                let dependent = $(this).data('dependent');
                let _token = $('input[name="_token"]').val();
                $.ajax({
                    url: "{{ route('dynamic_department') }}",
                    method: "POST",
                    data: {
                        value: value,
                        _token: _token,
                        dependent: dependent
                    },
                    success: function(result) {
                        $('select').selectpicker("destroy");
                        $('#department_id').html(result);
                        $('select').selectpicker();
                    }
                });
            }
        });

        $('.designation').change(function() {
            if ($(this).val() !== '') {
                let value = $(this).val();
                let designation_name = $(this).data('designation_name');
                let _token = $('input[name="_token"]').val();
                $.ajax({
                    url: "{{ route('dynamic_designation_department') }}",
                    method: "POST",
                    data: {
                        value: value,
                        _token: _token,
                        designation_name: designation_name
                    },
                    success: function(result) {
                        $('select').selectpicker("destroy");
                        $('#designation_id').html(result);
                        $('select').selectpicker();

                    }
                });
            }
        });

        // Login Type Change
        // $('#login_type').change(function() {
        //     var login_type = $('#login_type').val();
        //     if (login_type=='ip') {
        //         data = '<label class="text-bold">{{ __('IP Address') }} <span class="text-danger">*</span></label>';
        //         data += '<input type="text" name="ip_address" id="ip_address" placeholder="Type IP Address" required class="form-control">';
        //         $('#ipField').html(data)
        //     }else{
        //         $('#ipField').empty();
        //     }
        // });

        function togglePfUanRequired() {
            var on = $('#pf_enabled').is(':checked');
            $('.pf-uan-required').toggle(on);
            $('#uan_number').prop('required', on);
        }
        $(document).on('change', '#pf_enabled', togglePfUanRequired);
        $(document).ready(togglePfUanRequired);
    </script>
@endpush
