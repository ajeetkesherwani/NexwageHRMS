@extends('layout.main')
@section('content')
    @push('css')
        <style>
            /* Modern Dashboard Styling */
            .dashboard-hero {
                background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
                border-radius: 16px;
                padding: 24px 28px;
                color: #ffffff;
                margin-bottom: 25px;
                box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.25);
                position: relative;
                overflow: hidden;
                /* margin-left: 30px; */
            }

            .dashboard-hero::after {
                content: '';
                position: absolute;
                top: -40px;
                right: -40px;
                width: 180px;
                height: 180px;
                background: radial-gradient(circle, rgba(99, 102, 241, 0.25) 0%, rgba(99, 102, 241, 0) 70%);
                border-radius: 50%;
                pointer-events: none;
            }

            .hero-title {
                font-size: 1.65rem;
                font-weight: 700;
                margin-bottom: 6px;
                color: #f8fafc;
                letter-spacing: -0.02em;
            }

            .hero-subtitle {
                color: #94a3b8;
                font-size: 0.95rem;
                margin-bottom: 0;
            }

            .hero-date-badge {
                display: inline-flex;
                align-items: center;
                background: rgba(255, 255, 255, 0.08);
                border: 1px solid rgba(255, 255, 255, 0.12);
                backdrop-filter: blur(8px);
                padding: 8px 16px;
                border-radius: 30px;
                font-size: 0.9rem;
                font-weight: 500;
                color: #e2e8f0;
            }

            /* KPI Metrics Cards */
            .stat-card {
                background: #ffffff;
                border-radius: 14px;
                padding: 20px 22px;
                margin-bottom: 24px;
                border: 1px solid #eef2f6;
                box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03);
                transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
                position: relative;
                overflow: hidden;
                display: block;
                text-decoration: none !important;
            }

            .stat-card:hover {
                transform: translateY(-4px);
                box-shadow: 0 12px 24px -4px rgba(0, 0, 0, 0.08);
                border-color: #e2e8f0;
            }

            .stat-card .stat-icon-wrapper {
                width: 52px;
                height: 52px;
                border-radius: 12px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 24px;
                flex-shrink: 0;
                transition: transform 0.2s ease;
            }

            .stat-card:hover .stat-icon-wrapper {
                transform: scale(1.08);
            }

            .stat-card .stat-label {
                font-size: 0.85rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                color: #64748b;
                margin-bottom: 4px;
            }

            .stat-card .stat-value {
                font-size: 1.75rem;
                font-weight: 700;
                color: #1e293b;
                line-height: 1.2;
            }

            .stat-card .stat-badge {
                font-size: 0.78rem;
                padding: 3px 8px;
                border-radius: 6px;
                font-weight: 600;
                display: inline-block;
                margin-top: 6px;
            }

            /* Color variations for metrics */
            .icon-indigo {
                background: #e0e7ff;
                color: #4f46e5;
            }

            .icon-emerald {
                background: #d1fae5;
                color: #059669;
            }

            .icon-amber {
                background: #fef3c7;
                color: #d97706;
            }

            .icon-cyan {
                background: #cffafe;
                color: #0891b2;
            }

            .icon-rose {
                background: #ffe4e6;
                color: #e11d48;
            }

            .icon-violet {
                background: #ede9fe;
                color: #7c3aed;
            }

            /* Chart Cards */
            .chart-box {
                background: #ffffff;
                border-radius: 14px;
                border: 1px solid #eef2f6;
                box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03);
                margin-bottom: 24px;
                overflow: hidden;
                display: flex;
                flex-direction: column;
                height: 100%;
            }

            .chart-box .chart-header {
                padding: 14px 18px;
                border-bottom: 1px solid #f1f5f9;
                display: flex;
                align-items: center;
                justify-content: space-between;
            }

            .chart-box .chart-title {
                font-size: 0.95rem;
                font-weight: 700;
                color: #1e293b;
                margin: 0;
                display: flex;
                align-items: center;
                gap: 8px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .chart-box .chart-body {
                padding: 16px;
                flex: 1;
                display: flex;
                align-items: center;
                justify-content: center;
                position: relative;
                min-height: 260px;
            }

            .chart-box canvas {
                max-height: 250px !important;
                width: 100% !important;
            }

            @media (max-width: 1400px) {
                .chart-box .chart-body {
                    min-height: 230px;
                    padding: 12px;
                }
                .chart-box canvas {
                    max-height: 220px !important;
                }
            }

            @media (max-width: 991.98px) {
                .chart-box .chart-body {
                    min-height: 250px;
                }
                .chart-box canvas {
                    max-height: 240px !important;
                }
            }

            /* Modern Calendar & Quick Action Options Styling */
            .calendar-section-card {
                background: #ffffff;
                border-radius: 16px;
                border: 1px solid #eef2f6;
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
                overflow: hidden;
                margin-bottom: 30px;
            }

            .calendar-section-header {
                padding: 18px 24px;
                background: #ffffff;
                border-bottom: 1px solid #f1f5f9;
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 12px;
            }

            .calendar-section-header .title-area h3 {
                font-size: 1.15rem;
                font-weight: 700;
                color: #1e293b;
                margin: 0;
                display: flex;
                align-items: center;
                gap: 9px;
            }

            .calendar-section-header .title-area p {
                font-size: 0.85rem;
                color: #64748b;
                margin: 2px 0 0 0;
            }

            .calendar-sidebar-panel {
                background: #f8fafc;
                border-right: 1px solid #f1f5f9;
                padding: 24px 20px;
                height: 100%;
                display: flex;
                flex-direction: column;
            }

            .sidebar-subheading {
                font-size: 0.75rem;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.06em;
                color: #94a3b8;
                margin-bottom: 12px;
            }

            .action-tile-btn {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                padding: 13px 15px;
                margin-bottom: 12px;
                display: flex;
                align-items: center;
                gap: 12px;
                text-align: left;
                width: 100%;
                font-weight: 600;
                font-size: 0.92rem;
                color: #1e293b;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02);
                transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
                cursor: pointer;
            }

            .action-tile-btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 14px rgba(0, 0, 0, 0.06);
                border-color: #cbd5e1;
            }

            .action-tile-btn:active {
                transform: translateY(0);
            }

            .action-tile-btn .tile-icon {
                width: 40px;
                height: 40px;
                border-radius: 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1.15rem;
                flex-shrink: 0;
            }

            .action-tile-btn .tile-text {
                flex-grow: 1;
            }

            .action-tile-btn .tile-text small {
                display: block;
                font-size: 0.78rem;
                font-weight: 400;
                color: #64748b;
            }

            .action-tile-btn .tile-arrow {
                color: #94a3b8;
                font-size: 0.85rem;
                transition: transform 0.2s ease;
            }

            .action-tile-btn:hover .tile-arrow {
                transform: translateX(3px);
                color: #3b82f6;
            }

            .tile-holiday .tile-icon {
                background: #ecfdf5;
                color: #059669;
            }

            .tile-holiday:hover {
                border-color: #6ee7b7;
            }

            .tile-leave .tile-icon {
                background: #eff6ff;
                color: #2563eb;
            }

            .tile-leave:hover {
                border-color: #93c5fd;
            }

            .tile-travel .tile-icon {
                background: #f0fdfa;
                color: #0d9488;
            }

            .tile-training .tile-icon {
                background: #fefce8;
                color: #ca8a04;
            }

            .tile-project .tile-icon {
                background: #faf5ff;
                color: #9333ea;
            }

            .tile-task .tile-icon {
                background: #fff1f2;
                color: #e11d48;
            }

            /* Event Legend Box */
            .calendar-legend-box {
                margin-top: auto;
                padding-top: 18px;
                border-top: 1px solid #e2e8f0;
            }

            .legend-item {
                display: flex;
                align-items: center;
                gap: 10px;
                font-size: 0.83rem;
                color: #475569;
                margin-bottom: 8px;
                font-weight: 500;
            }

            .legend-dot {
                width: 10px;
                height: 10px;
                border-radius: 50%;
                display: inline-block;
            }

            .legend-holiday {
                background-color: #10b981;
            }

            .legend-leave {
                background-color: #3b82f6;
            }

            .legend-project {
                background-color: #a855f7;
            }

            /* Calendar Container modern theme adjustments */
            .calendar-main-pane {
                padding: 16px;
                background: #ffffff;
            }

            #calendar {
                font-family: inherit;
                max-width: 100%;
            }

            .fc-toolbar.fc-header-toolbar {
                margin-bottom: 0.9rem;
            }

            .fc-toolbar h2 {
                font-size: 1.05rem !important;
                font-weight: 700 !important;
                color: #1e293b !important;
            }

            .fc-button-primary {
                background-color: #f8fafc !important;
                border-color: #e2e8f0 !important;
                color: #334155 !important;
                box-shadow: none !important;
                border-radius: 6px !important;
                font-size: 0.8rem !important;
                font-weight: 600 !important;
                padding: 4px 10px !important;
                text-transform: capitalize !important;
            }

            .fc-button-primary:hover,
            .fc-button-primary:focus {
                background-color: #f1f5f9 !important;
                border-color: #cbd5e1 !important;
                color: #0f172a !important;
            }

            .fc-button-primary:not(:disabled).fc-button-active,
            .fc-button-primary:not(:disabled):active {
                background-color: #2563eb !important;
                border-color: #2563eb !important;
                color: #ffffff !important;
            }

            .fc td,
            .fc th {
                border-color: #f1f5f9 !important;
            }

            .fc-head-container th {
                padding: 6px 0 !important;
                background: #f8fafc;
                font-weight: 600;
                color: #64748b;
                font-size: 0.78rem;
            }

            .fc-day-number {
                font-weight: 600;
                color: #334155;
                padding: 3px 5px !important;
                font-size: 0.78rem;
            }

            .fc-day-grid-container {
                height: auto !important;
            }

            .fc-day-grid-row {
                min-height: 48px !important;
            }

            .fc-row .fc-content-skeleton td {
                padding: 2px !important;
            }

            .fc-today {
                background: #eff6ff !important;
            }

            .fc-event {
                border-radius: 4px !important;
                padding: 1px 4px !important;
                border: none !important;
                font-size: 0.74rem !important;
                font-weight: 500 !important;
                margin-bottom: 2px !important;
                box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            }

            /* Modern Modal Enhancements */
            .modal-content {
                border-radius: 16px !important;
                border: none !important;
                box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15) !important;
            }

            .modal-header {
                border-bottom: 1px solid #f1f5f9 !important;
                padding: 18px 24px !important;
                border-top-left-radius: 16px;
                border-top-right-radius: 16px;
            }

            .modal-title {
                font-weight: 700 !important;
                color: #1e293b !important;
                font-size: 1.15rem !important;
            }

            .modal-body {
                padding: 22px 24px !important;
            }

            .modal-footer {
                border-top: 1px solid #f1f5f9 !important;
                padding: 14px 24px !important;
            }

            /* Custom Modern Alerts */
            .modern-alert {
                border-radius: 12px;
                border: none;
                padding: 14px 20px;
                margin-bottom: 20px;
                display: flex;
                align-items: center;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            }

            .modern-alert-primary {
                background: #eff6ff;
                border-left: 4px solid #3b82f6;
                color: #1e40af;
            }

            .modern-alert-danger {
                background: #fef2f2;
                border-left: 4px solid #ef4444;
                color: #991b1b;
            }

            .modern-alert a {
                font-weight: 600;
                text-decoration: underline;
                color: inherit;
            }

            /* Attendance breakdown pills */
            .badge-present {
                background-color: #dcfce7;
                color: #15803d;
            }

            .badge-absent {
                background-color: #fee2e2;
                color: #b91c1c;
            }
        </style>
    @endpush

    <!-- Alert Section for version upgrade-->
    <div id="alertSection"
        class="{{ $alertVersionUpgradeEnable == true ? null : 'd-none' }} modern-alert modern-alert-primary alert-dismissible fade show"
        role="alert">
        <div class="mr-3" style="font-size: 1.25rem;"><i class="dripicons-broadcast"></i></div>
        <div class="flex-grow-1" id="announce">
            <strong>Update Available!</strong> A new version {{ config('auto_update.VERSION') }} <span
                id="newVersionNo"></span> has been released.
            <a href="{{ route('new-release') }}" class="ml-1">Click here to upgrade</a>
        </div>
        <button type="button" id="closeButtonUpgrade" class="close" data-dismiss="alert" aria-label="Close"
            style="top: 50%; transform: translateY(-50%); right: 15px;">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>

    <!-- Alert Section for Bug update-->
    <div id="alertBugSection"
        class="{{ $alertBugEnable == true ? null : 'd-none' }} modern-alert modern-alert-danger alert-dismissible fade show"
        role="alert">
        <div class="mr-3" style="font-size: 1.25rem;"><i class="dripicons-warning"></i></div>
        <div class="flex-grow-1" id="alertBug">
            <strong>Maintenance Alert!</strong> Minor bug fixed in version {{ env('VERSION') }}.
            <a href="{{ route('bug-update-page') }}" class="ml-1">Click here to update the system</a>
        </div>
        <button type="button" id="closeButtonBugUpdate" class="close" data-dismiss="alert" aria-label="Close"
            style="top: 50%; transform: translateY(-50%); right: 15px;">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>

    <section class="py-2">
        <div class="container-fluid">
            <!-- Modern Hero Banner -->
            <div class="dashboard-hero d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                <div class="mb-3 mb-md-0">
                    <h1 class="hero-title">{{ trans('file.Welcome') }}, {{ auth()->user()->first_name }} 👋</h1>
                    <p class="hero-subtitle">Here is what is happening with your organization today.</p>
                </div>
                <div>
                    <div class="hero-date-badge">
                        <i class="dripicons-calendar mr-2"></i>
                        <span>{{ now()->englishDayOfWeek }}, {{ now()->format(env('Date_Format') ?? 'M d, Y') }}</span>
                    </div>
                </div>
            </div>

            <!-- Primary Metrics Row -->
            <div class="row">
                <!-- Employees -->
                <div class="col-xl-4 col-md-4 col-sm-6">
                    <a href="{{ route('employees.index') }}" class="stat-card">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="stat-label">{{ trans('file.Employees') }}</div>
                                <div class="stat-value employee-count">{{ $employees->count() }}</div>
                                <span class="stat-badge badge-present">Total Active</span>
                            </div>
                            <div class="stat-icon-wrapper icon-indigo">
                                <i class="dripicons-user-group"></i>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Attendance -->
                <div class="col-xl-4 col-md-4 col-sm-6">
                    <a href="{{ route('attendances.index') }}" class="stat-card">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="stat-label">{{ trans('file.Attendance') }} (Today)</div>
                                <div class="stat-value attendance-count">
                                    <span class="text-success">{{ $attendance_count }}</span>
                                    <span class="text-muted" style="font-size: 1.1rem; font-weight: 500;">/
                                        {{ $employees->count() }}</span>
                                </div>
                                <div class="d-flex gap-1 mt-1">
                                    <span class="stat-badge badge-present mr-1">Present: {{ $attendance_count }}</span>
                                    <span class="stat-badge badge-absent">Absent:
                                        {{ max(0, $employees->count() - $attendance_count) }}</span>
                                </div>
                            </div>
                            <div class="stat-icon-wrapper icon-emerald">
                                <i class="dripicons-checklist"></i>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Total Leave -->
                <div class="col-xl-4 col-md-4 col-sm-6">
                    <a href="{{ route('leaves.index') }}" class="stat-card">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="stat-label">{{ __('Total Leave') }}</div>
                                <div class="stat-value leave-count">{{ $leave_count }}</div>
                                <span class="stat-badge"
                                    style="background-color: #fef3c7; color: #b45309;">Applications</span>
                            </div>
                            <div class="stat-icon-wrapper icon-amber">
                                <i class="dripicons-calendar"></i>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Secondary Quick Stats Row -->
            <div class="row">
                <!-- Announcements -->
                <div class="col-md-4 col-sm-6">
                    <a href="{{ route('announcements.index') }}" class="stat-card">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon-wrapper icon-cyan mr-3">
                                <i class="dripicons-volume-medium"></i>
                            </div>
                            <div>
                                <div class="stat-label">{{ trans('file.Announcement') }}</div>
                                <div class="stat-value" style="font-size: 1.4rem;">{{ count($announcements) }}</div>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Open Tickets -->
                <div class="col-md-4 col-sm-6">
                    <a href="{{ route('tickets.index') }}" class="stat-card">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon-wrapper icon-rose mr-3">
                                <i class="dripicons-ticket"></i>
                            </div>
                            <div>
                                <div class="stat-label">{{ __('Open Ticket') }}</div>
                                <div class="stat-value" style="font-size: 1.4rem;">{{ $ticket_count }}</div>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Completed Projects -->
                <div class="col-md-4 col-sm-6">
                    <a href="{{ route('projects.index') }}" class="stat-card">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon-wrapper icon-violet mr-3">
                                <i class="dripicons-briefcase"></i>
                            </div>
                            <div>
                                <div class="stat-label">{{ __('Completed Projects') }}</div>
                                <div class="stat-value" style="font-size: 1.4rem;">{{ $completed_projects }}</div>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="row">
                <!-- Attendance Visibility Chart -->
                <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12 mb-4">
                    <div class="chart-box">
                        <div class="chart-header">
                            <h4 class="chart-title">
                                <i class="dripicons-user-id text-success"></i>
                                {{ __('Today Attendance') }}
                            </h4>
                        </div>
                        <div class="chart-body">
                            <canvas id="attendance_chart" data-present_count="{{ $attendance_count }}"
                                data-absent_count="{{ max(0, $employees->count() - $attendance_count) }}"
                                data-present_level="{{ trans('file.Present') }}"
                                data-absent_level="{{ trans('file.Absent') }}" width="100" height="95"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Designation Distribution -->
                <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12 mb-4">
                    <div class="chart-box">
                        <div class="chart-header">
                            <h4 class="chart-title">
                                <i class="dripicons-user text-info"></i>
                                {{ __('Employee Designation') }}
                            </h4>
                        </div>
                        <div class="chart-body">
                            <canvas id="designation_chart" data-desig_bgcolor='@json($desig_bgcolor_array)'
                                data-hover_desig_bgcolor='@json($desig_hover_bgcolor_array)'
                                data-desig_emp_count='@json($desig_count_array)'
                                data-desig_label='@json($desig_name_array)' width="100" height="95"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Department Distribution -->
                <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12 mb-4">
                    <div class="chart-box">
                        <div class="chart-header">
                            <h4 class="chart-title">
                                <i class="dripicons-network text-primary"></i>
                                {{ __('Employee Department') }}
                            </h4>
                        </div>
                        <div class="chart-body">
                            <canvas id="department_chart" data-dept_bgcolor='@json($dept_bgcolor_array)'
                                data-hover_dept_bgcolor='@json($dept_hover_bgcolor_array)'
                                data-dept_emp_count='@json($dept_count_array)'
                                data-dept_label='@json($dept_name_array)' width="100" height="95"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Project Status -->
                <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12 mb-4">
                    <div class="chart-box">
                        <div class="chart-header">
                            <h4 class="chart-title">
                                <i class="dripicons-pie-chart text-warning"></i>
                                {{ __('Project Status') }}
                            </h4>
                        </div>
                        <div class="chart-body">
                            <canvas id="project_chart" data-project_status='@json($project_count_array)'
                                data-project_label='@json($project_name_array)' width="100" height="95"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Calendar Section -->
            <div class="row mt-2">
                <div class="col-12">
                    @include('calendarable.calendar')
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        let clientCurrrentVersion = {!! json_encode(env('VERSION')) !!};
        let clientCurrrentBugNo = {!! json_encode(env('BUG_NO')) !!};
    </script>
@endpush
