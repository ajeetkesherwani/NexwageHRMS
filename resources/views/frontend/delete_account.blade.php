@php
    $general_setting = DB::table('general_settings')->latest()->first();
    $company = \App\Models\Company::where('is_active', 1)->first() ?? \App\Models\Company::first();
    $siteTitle = $general_setting->site_title ?? 'Nexwage HRMS';
    $supportEmail = $company->email ?? 'support@nexwage.com';
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ __('Delete Account & Data Removal') }} - {{ $siteTitle }}</title>
    <meta name="description" content="Request permanent account and personal data deletion for {{ $siteTitle }}.">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="all,follow">
    <!-- Bootstrap CSS-->
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" type="text/css">
    <!-- Google fonts - Roboto -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto:300,400,500,700">
    <!-- theme stylesheet-->
    <link rel="stylesheet" href="{{ asset('css/style.default.css') }}" id="theme-stylesheet" type="text/css">
    <!-- Custom stylesheet-->
    <link rel="stylesheet" href="{{ asset('css/custom-' . ($general_setting->theme ?? 'default.css')) }}" type="text/css">
    <!-- Favicon-->
    <link rel="shortcut icon" href="{{ asset('img/favicon.ico') }}">
    <!-- Font Awesome CSS-->
    <link rel="stylesheet" href="{{ asset('vendor/font-awesome/css/font-awesome.min.css') }}">

    <style>
        body {
            background-color: #f4f7f6;
            font-family: 'Roboto', sans-serif;
            color: #333;
        }
        .text-gradient {
            background: -webkit-linear-gradient(#c0392b, #8e44ad);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .deletion-container {
            max-width: 960px;
            margin: 40px auto;
            padding: 0 15px;
        }
        .card-custom {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            background: #fff;
            overflow: hidden;
        }
        .policy-card {
            background: #fff8f8;
            border-left: 4px solid #dc3545;
            padding: 20px;
            border-radius: 0.5rem;
        }
        .form-inner-custom {
            background: #ffffff;
            border-radius: 0.75rem;
            padding: 30px;
            border: 1px solid #e9ecef;
        }
        .input-material-custom {
            border-radius: 0.4rem;
            border: 1px solid #ced4da;
            padding: 10px 15px;
            font-size: 0.95rem;
        }
        .input-material-custom:focus {
            border-color: #dc3545;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
        }
        .footer-links a {
            color: #6c757d;
            font-size: 0.85rem;
            margin: 0 8px;
            text-decoration: none;
        }
        .footer-links a:hover {
            color: #dc3545;
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="deletion-container">
    <!-- Top Branding Header -->
    <div class="text-center mb-4">
        @if(!empty($general_setting->site_logo))
            <img src="{{ asset('/images/logo/' . $general_setting->site_logo) }}" alt="{{ $siteTitle }}" style="max-height: 55px;" class="mb-2">
        @endif
        <h2 class="font-weight-bold text-dark mb-1">{{ $siteTitle }}</h2>
        <h4 class="text-gradient font-weight-bold">{{ __('Account & Personal Data Deletion') }}</h4>
        <p class="text-muted small">
            {{ __('In compliance with Google Play Store & Apple App Store user data safety policies.') }}
        </p>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
            <i class="fa fa-exclamation-circle mr-2"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
            <i class="fa fa-check-circle mr-2"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @include('shared.errors')

    <div class="card card-custom p-4 p-md-5">
        <div class="row">
            <!-- Left Column: Policy and Deletion Information -->
            <div class="col-lg-6 pr-lg-4 mb-4 mb-lg-0">
                <div class="policy-card mb-4">
                    <h5 class="font-weight-bold text-danger mb-2">
                        <i class="fa fa-warning mr-1"></i> {{ __('Important Account Notice') }}
                    </h5>
                    <p class="small text-muted mb-0">
                        {{ __('Submitting this request will result in permanent removal of your user account profile and mobile application credentials. This operation is permanent and irreversible.') }}
                    </p>
                </div>

                <h6 class="font-weight-bold text-dark mb-2">
                    <i class="fa fa-trash-o text-danger mr-1"></i> {{ __('What Data Will Be Deleted?') }}
                </h6>
                <ul class="text-muted small pl-3 mb-3">
                    <li>{{ __('User credentials, username, and encrypted password.') }}</li>
                    <li>{{ __('Employee profile metadata, contact number, and personal address.') }}</li>
                    <li>{{ __('Active mobile session tokens and push notification IDs.') }}</li>
                    <li>{{ __('Personal profile photos and uploaded identity documents.') }}</li>
                </ul>

                <h6 class="font-weight-bold text-dark mb-2">
                    <i class="fa fa-database text-primary mr-1"></i> {{ __('What Data Is Retained & Why?') }}
                </h6>
                <p class="text-muted small mb-3">
                    {{ __('Past payroll statements, salary payment ledgers, and statutory tax declaration records may be retained for the minimum statutory period mandated by applicable labor, employment, and tax compliance regulations.') }}
                </p>

                <h6 class="font-weight-bold text-dark mb-2">
                    <i class="fa fa-clock-o text-info mr-1"></i> {{ __('Processing Timeline') }}
                </h6>
                <p class="text-muted small mb-0">
                    {{ __('Verified credentials submitted via the form below are processed immediately. If you need manual deletion assistance, requests via our support desk are completed within 24 to 48 business hours.') }}
                </p>
            </div>

            <!-- Right Column: Self-Service Deletion Form -->
            <div class="col-lg-6 pl-lg-4">
                <div class="form-inner-custom">
                    <h5 class="font-weight-bold text-dark mb-1">
                        <i class="fa fa-user-times text-danger mr-1"></i> {{ __('Confirm Account Deletion') }}
                    </h5>
                    <p class="text-muted small mb-4">
                        {{ __('Verify your identity with your registered username and password to proceed.') }}
                    </p>

                    <form method="POST" action="{{ route('frontend.delete-account.submit') }}" id="delete-account-form">
                        @csrf

                        <div class="form-group mb-3">
                            <label for="username" class="font-weight-bold small text-muted">{{ __('Username') }} <span class="text-danger">*</span></label>
                            <input id="username" type="text"
                                   class="form-control input-material-custom @error('username') is-invalid @enderror"
                                   name="username" value="{{ old('username') }}" placeholder="{{ __('Enter your registered username') }}" required autofocus>
                            @error('username')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                            @enderror
                        </div>

                        <div class="form-group mb-4">
                            <label for="password" class="font-weight-bold small text-muted">{{ __('Password') }} <span class="text-danger">*</span></label>
                            <input id="password" type="password"
                                   class="form-control input-material-custom @error('password') is-invalid @enderror"
                                   name="password" placeholder="{{ __('Enter your account password') }}" required>
                            @error('password')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                            @enderror
                        </div>

                        <div class="form-group mb-3">
                            <button type="submit" class="btn btn-danger btn-block py-2 font-weight-bold shadow-sm"
                                    onclick="return confirm('{{ __('Are you absolutely sure you want to permanently delete your account and data? This action cannot be undone.') }}')">
                                <i class="fa fa-trash mr-1"></i> {{ __('Permanently Delete My Account') }}
                            </button>
                        </div>
                    </form>

                    <hr class="my-3">

                    <div class="text-center">
                        <p class="small text-muted mb-2">
                            {{ __('Forgot your credentials or cannot log in?') }}
                        </p>
                        <a href="{{ route('frontend.support') }}" class="btn btn-outline-secondary btn-sm font-weight-bold px-3">
                            <i class="fa fa-life-ring mr-1"></i> {{ __('Contact Support Desk') }}
                        </a>
                        <div class="mt-3">
                            <a class="text-primary small font-weight-bold" href="{{ route('login') }}">
                                <i class="fa fa-arrow-left mr-1"></i> {{ __('Back to Login') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation Links -->
    <div class="footer-links text-center mt-4">
        <a href="{{ route('privacy-policy.front') }}">{{ __('Privacy Policy') }}</a>
        <span>&bull;</span>
        <a href="{{ route('terms-conditions.front') }}">{{ __('Terms and Conditions') }}</a>
        <span>&bull;</span>
        <a href="{{ route('frontend.support') }}">{{ __('Customer Support') }}</a>
        <span>&bull;</span>
        <a href="{{ route('login') }}">{{ __('Login') }}</a>
    </div>

    <div class="text-center text-muted small mt-3">
        <p>&copy; {{ date('Y') }} {{ $general_setting->footer ?? $siteTitle }}. {{ __('All rights reserved.') }}</p>
    </div>
</div>

<script type="text/javascript" src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('vendor/bootstrap/js/bootstrap.min.js') }}"></script>
</body>
</html>
