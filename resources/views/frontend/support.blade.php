@extends('frontend.Layout.master')

@section('title_front', __('Customer Support & Help Center'))

@section('content')
@php
    $siteTitle = $general_settings->site_title ?? 'Nexwage HRMS';
    $supportEmail = $company->email ?? 'support@nexwage.com';
    $supportPhone = $company->contact_no ?? '+91 (0) 123-456-7890';
@endphp

<div class="support-section py-5">
    <div class="container py-lg-4">
        <!-- Hero Header -->
        <div class="row align-items-center mb-5">
            <div class="col-lg-12 text-center">
                <span class="badge badge-pill badge-primary px-3 py-2 text-uppercase mb-2" style="letter-spacing: 1px; font-size: 0.75rem;">
                    <i class="fa fa-life-ring mr-1"></i> {{ __('Help & Support Desk') }}
                </span>
                <h1 class="display-4 fw-bold text-gradient mb-3">{{ __('Customer Support & Help Center') }}</h1>
                <p class="lead text-muted mx-auto" style="max-width: 720px;">
                    {{ __('Need assistance with your account, mobile application, attendance tracking, or payroll? Our dedicated support team is here to assist you.') }}
                </p>
                <hr class="w-25 mx-auto bg-primary" style="height: 3px; border-radius: 2px;">
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
                <i class="fa fa-check-circle mr-2"></i> {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
                <i class="fa fa-exclamation-triangle mr-2"></i> {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        @include('shared.errors')

        <!-- Contact Channels Grid -->
        <div class="row mb-5">
            <!-- Email Support -->
            <div class="col-md-4 mb-4 mb-md-0">
                <div class="card h-100 border-0 shadow-sm rounded-4 text-center p-4 support-card">
                    <div class="support-icon-wrapper bg-light-primary text-primary mx-auto mb-3">
                        <i class="fa fa-envelope-o fa-2x"></i>
                    </div>
                    <h5 class="fw-bold mb-2">{{ __('Email Support') }}</h5>
                    <p class="text-muted small mb-3">{{ __('Send us an inquiry or report an issue anytime. We typically respond within 24 business hours.') }}</p>
                    <a href="mailto:{{ $supportEmail }}" class="font-weight-bold text-primary text-break">
                        {{ $supportEmail }}
                    </a>
                </div>
            </div>

            <!-- Phone / Hotline Support -->
            <div class="col-md-4 mb-4 mb-md-0">
                <div class="card h-100 border-0 shadow-sm rounded-4 text-center p-4 support-card">
                    <div class="support-icon-wrapper bg-light-success text-success mx-auto mb-3">
                        <i class="fa fa-phone fa-2x"></i>
                    </div>
                    <h5 class="fw-bold mb-2">{{ __('Direct Assistance') }}</h5>
                    <p class="text-muted small mb-3">{{ __('Speak directly with our HR tech support team during standard operational hours.') }}</p>
                    <a href="tel:{{ $supportPhone }}" class="font-weight-bold text-success text-break">
                        {{ $supportPhone }}
                    </a>
                    <div class="text-muted small mt-1">{{ __('Mon - Sat: 9:00 AM - 7:00 PM') }}</div>
                </div>
            </div>

            <!-- Account & Compliance Links -->
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm rounded-4 text-center p-4 support-card">
                    <div class="support-icon-wrapper bg-light-danger text-danger mx-auto mb-3">
                        <i class="fa fa-user-times fa-2x"></i>
                    </div>
                    <h5 class="fw-bold mb-2">{{ __('Account & Data Control') }}</h5>
                    <p class="text-muted small mb-3">{{ __('Request permanent account deletion or review privacy practices and service conditions.') }}</p>
                    <div>
                        <a href="{{ route('frontend.delete-account') }}" class="btn btn-outline-danger btn-sm px-3 mb-1">
                            <i class="fa fa-trash-o mr-1"></i> {{ __('Delete Account') }}
                        </a>
                    </div>
                    <div class="mt-2">
                        <a href="{{ route('privacy-policy.front') }}" class="text-muted small mx-1">{{ __('Privacy Policy') }}</a>
                        <span class="text-muted small">&bull;</span>
                        <a href="{{ route('terms-conditions.front') }}" class="text-muted small mx-1">{{ __('Terms') }}</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Support Content: Form & FAQ -->
        <div class="row">
            <!-- Support Inquiry Form -->
            <div class="col-lg-6 mb-5 mb-lg-0">
                <div class="card border-0 shadow-lg rounded-4 overflow-hidden h-100">
                    <div class="card-header bg-white border-0 pt-4 px-4 px-md-5 pb-0">
                        <h4 class="font-weight-bold text-dark mb-1">
                            <i class="fa fa-paper-plane-o text-primary mr-2"></i>{{ __('Send Us a Message') }}
                        </h4>
                        <p class="text-muted small mb-0">{{ __('Fill out the form below and our support team will get in touch with you.') }}</p>
                    </div>
                    <div class="card-body p-4 p-md-5">
                        <form method="POST" action="{{ route('frontend.support.submit') }}">
                            @csrf

                            <div class="form-group mb-3">
                                <label for="name" class="font-weight-bold small text-muted">{{ __('Your Full Name') }} <span class="text-danger">*</span></label>
                                <input id="name" type="text" name="name" class="form-control rounded-3 @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="John Doe" required>
                                @error('name')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="form-group mb-3">
                                <label for="email" class="font-weight-bold small text-muted">{{ __('Email Address') }} <span class="text-danger">*</span></label>
                                <input id="email" type="email" name="email" class="form-control rounded-3 @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="john@example.com" required>
                                @error('email')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="form-group mb-3">
                                <label for="category" class="font-weight-bold small text-muted">{{ __('Inquiry Category') }}</label>
                                <select id="category" name="category" class="form-control rounded-3">
                                    <option value="General Support" {{ old('category') == 'General Support' ? 'selected' : '' }}>{{ __('General Inquiries') }}</option>
                                    <option value="Mobile App Issue" {{ old('category') == 'Mobile App Issue' ? 'selected' : '' }}>{{ __('Mobile App Assistance') }}</option>
                                    <option value="Account & Login" {{ old('category') == 'Account & Login' ? 'selected' : '' }}>{{ __('Account & Login Credentials') }}</option>
                                    <option value="Attendance & Geolocation" {{ old('category') == 'Attendance & Geolocation' ? 'selected' : '' }}>{{ __('Attendance & Geofencing') }}</option>
                                    <option value="Payroll & Payslip" {{ old('category') == 'Payroll & Payslip' ? 'selected' : '' }}>{{ __('Payroll & Payslip Queries') }}</option>
                                    <option value="Account Deletion Request" {{ old('category') == 'Account Deletion Request' ? 'selected' : '' }}>{{ __('Manual Account Deletion Request') }}</option>
                                </select>
                            </div>

                            <div class="form-group mb-3">
                                <label for="subject" class="font-weight-bold small text-muted">{{ __('Subject') }} <span class="text-danger">*</span></label>
                                <input id="subject" type="text" name="subject" class="form-control rounded-3 @error('subject') is-invalid @enderror" value="{{ old('subject') }}" placeholder="{{ __('Brief summary of your issue') }}" required>
                                @error('subject')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="form-group mb-4">
                                <label for="message" class="font-weight-bold small text-muted">{{ __('Description / Message') }} <span class="text-danger">*</span></label>
                                <textarea id="message" name="message" rows="4" class="form-control rounded-3 @error('message') is-invalid @enderror" placeholder="{{ __('Provide as much detail as possible...') }}" required>{{ old('message') }}</textarea>
                                @error('message')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <button type="submit" class="btn btn-primary btn-block py-2 font-weight-bold shadow-sm rounded-3">
                                <i class="fa fa-send mr-1"></i> {{ __('Submit Support Ticket') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- FAQs / Help Guide Accordion -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-lg rounded-4 overflow-hidden h-100">
                    <div class="card-header bg-white border-0 pt-4 px-4 px-md-5 pb-0">
                        <h4 class="font-weight-bold text-dark mb-1">
                            <i class="fa fa-question-circle text-primary mr-2"></i>{{ __('Frequently Asked Questions') }}
                        </h4>
                        <p class="text-muted small mb-0">{{ __('Quick answers to common questions about using our application.') }}</p>
                    </div>
                    <div class="card-body p-4 p-md-5">
                        <div class="accordion" id="supportFaqAccordion">
                            <!-- FAQ 1 -->
                            <div class="card border mb-3 rounded-3 overflow-hidden shadow-none">
                                <div class="card-header bg-white p-0 border-0" id="faqHeadingOne">
                                    <h6 class="mb-0">
                                        <button class="btn btn-link text-dark btn-block text-left p-3 font-weight-bold d-flex justify-content-between align-items-center" type="button" data-toggle="collapse" data-target="#faqOne" aria-expanded="true" aria-controls="faqOne">
                                            <span>1. {{ __('How do I log in to the mobile application?') }}</span>
                                            <i class="fa fa-chevron-down small text-muted"></i>
                                        </button>
                                    </h6>
                                </div>
                                <div id="faqOne" class="collapse show" aria-labelledby="faqHeadingOne" data-parent="#supportFaqAccordion">
                                    <div class="card-body text-muted small pt-0 pb-3 px-3">
                                        {{ __('Use the username and password issued by your organization HR or administrator. Ensure you are connected to the internet. If you forgot your password, contact your HR department or submit a support ticket above.') }}
                                    </div>
                                </div>
                            </div>

                            <!-- FAQ 2 -->
                            <div class="card border mb-3 rounded-3 overflow-hidden shadow-none">
                                <div class="card-header bg-white p-0 border-0" id="faqHeadingTwo">
                                    <h6 class="mb-0">
                                        <button class="btn btn-link text-dark btn-block text-left p-3 font-weight-bold d-flex justify-content-between align-items-center collapsed" type="button" data-toggle="collapse" data-target="#faqTwo" aria-expanded="false" aria-controls="faqTwo">
                                            <span>2. {{ __('How can I permanently delete my account and data?') }}</span>
                                            <i class="fa fa-chevron-down small text-muted"></i>
                                        </button>
                                    </h6>
                                </div>
                                <div id="faqTwo" class="collapse" aria-labelledby="faqHeadingTwo" data-parent="#supportFaqAccordion">
                                    <div class="card-body text-muted small pt-0 pb-3 px-3">
                                        {{ __('You can easily delete your account using our public') }}
                                        <a href="{{ route('frontend.delete-account') }}" class="font-weight-bold text-danger">{{ __('Delete Account Page') }}</a>.
                                        {{ __('Alternatively, if you cannot log in, send us a request via the form or email with your registered username.') }}
                                    </div>
                                </div>
                            </div>

                            <!-- FAQ 3 -->
                            <div class="card border mb-3 rounded-3 overflow-hidden shadow-none">
                                <div class="card-header bg-white p-0 border-0" id="faqHeadingThree">
                                    <h6 class="mb-0">
                                        <button class="btn btn-link text-dark btn-block text-left p-3 font-weight-bold d-flex justify-content-between align-items-center collapsed" type="button" data-toggle="collapse" data-target="#faqThree" aria-expanded="false" aria-controls="faqThree">
                                            <span>3. {{ __('Why is my clock-in / attendance failing?') }}</span>
                                            <i class="fa fa-chevron-down small text-muted"></i>
                                        </button>
                                    </h6>
                                </div>
                                <div id="faqThree" class="collapse" aria-labelledby="faqHeadingThree" data-parent="#supportFaqAccordion">
                                    <div class="card-body text-muted small pt-0 pb-3 px-3">
                                        {{ __('Attendance tracking requires device GPS location permissions if your organization enforces geofencing. Please ensure GPS/Location is enabled on your device and you are within your designated branch radius.') }}
                                    </div>
                                </div>
                            </div>

                            <!-- FAQ 4 -->
                            <div class="card border mb-3 rounded-3 overflow-hidden shadow-none">
                                <div class="card-header bg-white p-0 border-0" id="faqHeadingFour">
                                    <h6 class="mb-0">
                                        <button class="btn btn-link text-dark btn-block text-left p-3 font-weight-bold d-flex justify-content-between align-items-center collapsed" type="button" data-toggle="collapse" data-target="#faqFour" aria-expanded="false" aria-controls="faqFour">
                                            <span>4. {{ __('Where can I view legal and privacy policies?') }}</span>
                                            <i class="fa fa-chevron-down small text-muted"></i>
                                        </button>
                                    </h6>
                                </div>
                                <div id="faqFour" class="collapse" aria-labelledby="faqHeadingFour" data-parent="#supportFaqAccordion">
                                    <div class="card-body text-muted small pt-0 pb-3 px-3">
                                        {{ __('Our compliance documents are publicly available at any time without logging in:') }}
                                        <div class="mt-2">
                                            <a href="{{ route('privacy-policy.front') }}" class="badge badge-light border text-primary p-2 mr-2">
                                                <i class="fa fa-lock mr-1"></i> {{ __('Privacy Policy') }}
                                            </a>
                                            <a href="{{ route('terms-conditions.front') }}" class="badge badge-light border text-primary p-2">
                                                <i class="fa fa-file-text-o mr-1"></i> {{ __('Terms & Conditions') }}
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div> <!-- end accordion -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .support-section {
        background-color: #f8f9fa;
        min-height: 85vh;
    }
    .text-gradient {
        background: -webkit-linear-gradient(#2c3e50, #4ca1af);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .support-card {
        transition: transform 0.25s ease-in-out, box-shadow 0.25s ease-in-out;
    }
    .support-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.08) !important;
    }
    .support-icon-wrapper {
        width: 65px;
        height: 65px;
        line-height: 65px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .bg-light-primary {
        background-color: rgba(0, 123, 255, 0.12);
    }
    .bg-light-success {
        background-color: rgba(40, 167, 69, 0.12);
    }
    .bg-light-danger {
        background-color: rgba(220, 53, 69, 0.12);
    }
    .rounded-4 {
        border-radius: 1rem !important;
    }
    .rounded-3 {
        border-radius: 0.5rem !important;
    }
</style>
@endsection
