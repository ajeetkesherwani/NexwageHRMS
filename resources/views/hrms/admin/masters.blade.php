@extends('layout.main')
@include('hrms._styles')
@section('content')
    <section>
        @include('hrms._flash')
        <div class="container-fluid">
            <div class="hrms-card">
                <h4>{{ __('Master Settings') }}</h4>
                <p class="small text-muted">{{ __('Central place for all organisation masters and configuration.') }}</p>
                @php
                    $groups = [
                        __('Organisation') => [
                            ['companies.index', __('Branches'), 'fa-building', 'view-company'],
                            ['locations.index', __('Locations'), 'fa-map-marker', 'view-location'],
                            ['departments.index', __('Departments'), 'fa-sitemap', 'view-department'],
                            ['designations.index', __('Designations'), 'fa-id-badge', 'view-designation'],
                            ['financial-years.index', __('Financial Years'), 'fa-calendar', 'view-company'],
                        ],
                        __('Time & Attendance') => [
                            ['office_shift.index', __('Shifts'), 'fa-clock-o', 'view-office_shift'],
                            ['holidays.index', __('Holidays'), 'fa-calendar-check-o', 'view-holiday'],
                            [
                                'attendance_policies.index',
                                __('Attendance Policies'),
                                'fa-list',
                                'view-attendance-policies',
                            ],
                            ['attendance_policy_ot_rules.index', __('OT Rules'), 'fa-hourglass-half', 'view-ot-rules'],
                        ],
                        __('Customisation') => [
                            // ['hrms.custom_fields.index', __('Custom Fields'), 'fa-plus-square', 'manage-custom-fields'],
                            [
                                'hrms.workflows.index',
                                __('Approval Workflow Designer'),
                                'fa-random',
                                'manage-approval-workflows',
                            ],
                            [
                                'hrms.notification_templates.index',
                                __('Notification Templates'),
                                'fa-bell',
                                'manage-notification-templates',
                            ],
                            [
                                'hrms.templates.index',
                                __('Document Templates'),
                                'fa-file-text-o',
                                'manage-document-templates',
                            ],
                            [
                                'hrms.checklist.index',
                                __('Pre-boarding Checklist'),
                                'fa-check-square-o',
                                'manage-onboarding',
                            ],
                        ],
                        __('Platform') => [
                            ['roles.index', __('Roles & Access'), 'fa-lock', 'view-role'],
                            ['general_settings.index', __('General Settings'), 'fa-cog', 'view-general-setting'],
                            // ['hrms.subscriptions.index', __('Subscription & Billing'), 'fa-credit-card', 'manage-subscriptions'],
                            // ['hrms.api.index', __('API Access & Integrations'), 'fa-plug', 'manage-api-access'],
                        ],
                    ];
                @endphp
                @foreach ($groups as $title => $links)
                    <h6 class="mt-3 text-uppercase text-muted">{{ $title }}</h6>
                    <div class="row">
                        @foreach ($links as [$route, $label, $icon, $perm])
                            @if (Route::has($route) && auth()->user()->can($perm))
                                <div class="col-md-3 col-sm-6 mb-2"><a href="{{ route($route) }}"
                                        class="d-block border rounded p-3 text-dark" style="text-decoration:none">
                                        <i class="fa {{ $icon }} fa-lg text-primary mr-2"></i>
                                        {{ $label }}</a></div>
                            @endif
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
