@extends('frontend.Layout.master')

@section('title_front', __('Terms and Conditions'))

@section('content')
@php
    $siteTitle = $general_settings->site_title ?? 'Nexwage HRMS';
    $companyEmail = $company->email ?? 'legal@nexwage.com';
    $companyName = $company->company_name ?? $siteTitle;
@endphp

<div class="terms-conditions-section py-5">
    <div class="container py-lg-5">
        <div class="row align-items-center mb-5">
            <div class="col-lg-12 text-center">
                <span class="badge badge-pill badge-primary px-3 py-2 text-uppercase mb-2" style="letter-spacing: 1px; font-size: 0.75rem;">
                    <i class="fa fa-file-text-o mr-1"></i> {{ __('Legal Agreement') }}
                </span>
                <h1 class="display-4 fw-bold text-gradient mb-3">{{ __('Terms and Conditions') }}</h1>
                <p class="lead text-muted">{{ __('Please review these terms and conditions carefully before utilizing our HRMS platform and mobile applications.') }}</p>
                <hr class="w-25 mx-auto bg-primary" style="height: 3px; border-radius: 2px;">
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
                    <div class="card-body p-4 p-md-5 bg-white text-dark">
                        <div class="terms-content">
                            @if(!empty($termsCondition))
                                {!! html_entity_decode($termsCondition) !!}
                            @else
                                <h4 class="h5 fw-bold mt-4 mb-3">1. {{ __('Acceptance of Terms') }}</h4>
                                <p class="text-muted mb-4">{{ __('By accessing, registering with, or utilizing this HRMS application and associated mobile applications, you agree to be bound by these Terms and Conditions and our Privacy Policy. If you do not agree to these terms, please refrain from accessing or utilizing the platform.') }}</p>

                                <h4 class="h5 fw-bold mt-4 mb-3">2. {{ __('Service Description') }}</h4>
                                <p class="text-muted mb-4">{{ $siteTitle }} {{ __('provides an integrated human resource management suite enabling workforce attendance recording, leave management, shifts administration, document distribution, and payroll generation.') }}</p>

                                <h4 class="h5 fw-bold mt-4 mb-3">3. {{ __('User Responsibilities & Security') }}</h4>
                                <p class="text-muted mb-4">{{ __('Authorized employees and administrative users are responsible for safeguarding login credentials. Any activity conducted under your authorized user account is your organization\'s responsibility. Any unauthorized access attempts, reverse-engineering, or security circumvention will result in immediate termination of platform access.') }}</p>

                                <h4 class="h5 fw-bold mt-4 mb-3">4. {{ __('Attendance and Geofencing Compliance') }}</h4>
                                <p class="text-muted mb-4">{{ __('Where geofenced attendance verification is configured, users must authenticate location services truthfully. Submitting falsified GPS coordinates or utilizing spoofing software constitutes a material violation of acceptable employment system usage.') }}</p>

                                <h4 class="h5 fw-bold mt-4 mb-3">5. {{ __('Intellectual Property') }}</h4>
                                <p class="text-muted mb-4">{{ __('All source code, software architecture, user interfaces, branding, and proprietary assets associated with this platform remain the sole intellectual property of the service provider and its licensors.') }}</p>

                                <h4 class="h5 fw-bold mt-4 mb-3">6. {{ __('Account Termination and Deletion') }}</h4>
                                <p class="text-muted mb-4">
                                    {{ __('Users may request termination of account access at any time through their employer administrator or directly via our') }}
                                    <a href="{{ route('frontend.delete-account') }}" class="font-weight-bold text-danger">{{ __('Account Deletion Request Page') }}</a>.
                                    {{ __('Accounts found in violation of system security or employment integrity may be terminated without prior notification.') }}
                                </p>

                                <h4 class="h5 fw-bold mt-4 mb-3">7. {{ __('Contact & Legal Notice') }}</h4>
                                <p class="text-muted mb-0">{{ __('Questions regarding these Terms and Conditions should be directed to:') }}</p>
                                <ul class="text-muted mt-2">
                                    <li>{{ __('Company:') }} <strong>{{ $companyName }}</strong></li>
                                    <li>{{ __('Email:') }} <strong><a href="mailto:{{ $companyEmail }}">{{ $companyEmail }}</a></strong></li>
                                    <li>{{ __('Support:') }} <strong><a href="{{ route('frontend.support') }}">{{ __('Help & Support Desk') }}</a></strong></li>
                                </ul>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .text-gradient {
        background: -webkit-linear-gradient(#2c3e50, #4ca1af);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .card {
        transition: transform 0.3s ease-in-out;
    }
    .card:hover {
        transform: translateY(-5px);
    }
    .terms-conditions-section {
        background-color: #f8f9fa;
        min-height: 80vh;
    }
    .rounded-4 {
        border-radius: 1rem !important;
    }
</style>
@endsection
