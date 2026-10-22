@extends('frontend.Layout.master')

@section('title_front', __('Privacy Policy'))

@section('content')
@php
    $siteTitle = $general_settings->site_title ?? 'Nexwage HRMS';
    $companyEmail = $company->email ?? 'support@nexwage.com';
    $companyName = $company->company_name ?? $siteTitle;
@endphp

<div class="privacy-policy-section py-5">
    <div class="container py-lg-5">
        <div class="row align-items-center mb-5">
            <div class="col-lg-12 text-center">
                <span class="badge badge-pill badge-primary px-3 py-2 text-uppercase mb-2" style="letter-spacing: 1px; font-size: 0.75rem;">
                    <i class="fa fa-shield mr-1"></i> {{ __('Data Protection & Privacy') }}
                </span>
                <h1 class="display-4 fw-bold text-gradient mb-3">{{ __('Privacy Policy') }}</h1>
                <p class="lead text-muted">{{ __('Your privacy is our priority. Learn how we handle your personal and employment data with transparency.') }}</p>
                <hr class="w-25 mx-auto bg-primary" style="height: 3px; border-radius: 2px;">
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
                    <div class="card-body p-4 p-md-5 bg-white">
                        <div class="privacy-content">
                            @if(!empty($privacyPolicy))
                                {!! html_entity_decode($privacyPolicy) !!}
                            @else
                                <h4 class="h5 fw-bold text-dark mt-4 mb-3">1. {{ __('Introduction') }}</h4>
                                <p class="text-muted mb-4">{{ __('Welcome to') }} {{ $siteTitle }}. {{ __('We are dedicated to safeguarding your personal information and respecting your privacy rights. This Privacy Policy describes how we collect, store, utilize, and protect your information when you interact with our HRMS platform, web portal, and associated mobile applications.') }}</p>

                                <h4 class="h5 fw-bold text-dark mt-4 mb-3">2. {{ __('Information We Collect') }}</h4>
                                <p class="text-muted mb-2">{{ __('To provide workforce management, attendance tracking, and payroll services, we may collect:') }}</p>
                                <ul class="text-muted mb-4">
                                    <li><strong>{{ __('Identity & Profile Details:') }}</strong> {{ __('Full name, username, employee code, work email, phone number, and designation.') }}</li>
                                    <li><strong>{{ __('Attendance & Geolocation Data:') }}</strong> {{ __('Real-time geolocation coordinates captured strictly during clock-in/clock-out events when geofencing validation is activated by your employer.') }}</li>
                                    <li><strong>{{ __('Device & Diagnostic Information:') }}</strong> {{ __('Device identifiers, operating system version, and app performance logs to facilitate secure authentication and troubleshooting.') }}</li>
                                    <li><strong>{{ __('Payroll & Bank Details:') }}</strong> {{ __('Statutory tax declarations, bank account information, and salary slips generated strictly for employment disbursement purposes.') }}</li>
                                </ul>

                                <h4 class="h5 fw-bold text-dark mt-4 mb-3">3. {{ __('How We Use Your Information') }}</h4>
                                <p class="text-muted mb-4">{{ __('We use your data strictly to fulfill human resource management operations, authenticate user logins, record shift attendances, process leave requests, generate payslips, comply with legal/statutory tax obligations, and ensure unauthorized account access prevention.') }}</p>

                                <h4 class="h5 fw-bold text-dark mt-4 mb-3">4. {{ __('Data Sharing and Disclosure') }}</h4>
                                <p class="text-muted mb-4">{{ __('We do not sell, rent, or trade your personal or workforce data to any third parties or advertisers. Data is shared exclusively with authorized organization administrators, authorized financial processing institutions for salary disbursement, or competent statutory authorities when required by law.') }}</p>

                                <h4 class="h5 fw-bold text-dark mt-4 mb-3">5. {{ __('Data Security and Retention') }}</h4>
                                <p class="text-muted mb-4">{{ __('We deploy industry-standard SSL encryption, token-based session management, and access control policies to prevent unauthorized data loss, alteration, or interception. Data is retained only for as long as necessary to serve employment and regulatory accounting requirements.') }}</p>

                                <h4 class="h5 fw-bold text-dark mt-4 mb-3">6. {{ __('User Rights & Account Deletion') }}</h4>
                                <p class="text-muted mb-4">
                                    {{ __('You have the right to inspect, update, or request the deletion of your account and personal data. You may self-delete or request deletion at any time via our') }}
                                    <a href="{{ route('frontend.delete-account') }}" class="font-weight-bold text-danger">{{ __('Account Deletion Page') }}</a>
                                    {{ __('or by contacting support.') }}
                                </p>

                                <h4 class="h5 fw-bold text-dark mt-4 mb-3">7. {{ __('Contact Us') }}</h4>
                                <p class="text-muted mb-0">{{ __('If you have questions or concerns regarding our privacy practices, please contact our data compliance and support desk:') }}</p>
                                <ul class="text-muted mt-2">
                                    <li>{{ __('Organization:') }} <strong>{{ $companyName }}</strong></li>
                                    <li>{{ __('Email:') }} <strong><a href="mailto:{{ $companyEmail }}">{{ $companyEmail }}</a></strong></li>
                                    <li>{{ __('Support Center:') }} <strong><a href="{{ route('frontend.support') }}">{{ __('Visit Help & Support Desk') }}</a></strong></li>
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
    .privacy-policy-section {
        background-color: #f8f9fa;
        min-height: 80vh;
    }
    .rounded-4 {
        border-radius: 1rem !important;
    }
</style>
@endsection
