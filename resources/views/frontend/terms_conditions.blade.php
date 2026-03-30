@extends('frontend.Layout.master')

@section('title_front', __('Terms and Conditions'))

@section('content')
<div class="terms-conditions-section py-5">
    <div class="container py-lg-5">
        <div class="row align-items-center mb-5">
            <div class="col-lg-12 text-center">
                <h1 class="display-4 fw-bold text-gradient mb-3">Terms and Conditions</h1>
                <p class="lead text-muted">Please read these terms and conditions carefully before using our HRMS services.</p>
                <hr class="w-25 mx-auto bg-primary" style="height: 3px; border-radius: 2px;">
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
                    <div class="card-body p-4 p-md-5 bg-white text-dark">
                        <div class="terms-content">
                            <h4 class="h5 fw-bold mt-4 mb-3">1. Acceptance of Terms</h4>
                            <p class="mb-4">By accessing and using this HRMS application, you accept and agree to be bound by the terms and provision of this agreement. In addition, when using these particular services, you shall be subject to any posted guidelines or rules applicable to such services.</p>

                            <h4 class="h5 fw-bold mt-4 mb-3">2. Description of Service</h4>
                            <p class="mb-4">Our HRMS provides tools for employee management, attendance tracking, payroll, and more. Any new features that augment or enhance the current service shall be subject to the terms and conditions.</p>

                            <h4 class="h5 fw-bold mt-4 mb-3">3. User Conduct</h4>
                            <p class="mb-4">You agree not to use the HRMS for any purpose that is unlawful or prohibited by these terms. You may not use the service in any manner that could damage, disable, overburden, or impair the HRMS server or network.</p>

                            <h4 class="h5 fw-bold mt-4 mb-3">4. Intellectual Property</h4>
                            <p class="mb-4">The content, organization, graphics, design, and other matters related to the HRMS are protected under applicable copyrights and trademarks. The copying, redistribution, use or publication by you of any such matters or any part of the HRMS is strictly prohibited.</p>

                            <h4 class="h5 fw-bold mt-4 mb-3">5. Disclaimer of Liability</h4>
                            <p class="mb-4">The HRMS is provided on an "as is" and "as available" basis. We make no representations or warranties of any kind, express or implied, as to the operation of the service or the information, content, materials, or products included.</p>

                            <h4 class="h5 fw-bold mt-4 mb-3">6. Termination</h4>
                            <p class="mb-4">We reserve the right to terminate your access to the service without any prior notice if you violate any of the terms and conditions.</p>

                            <h4 class="h5 fw-bold mt-4 mb-3">7. Contact Information</h4>
                            <p class="mb-0">If you have any questions regarding these Terms and Conditions, please contact our support team:</p>
                            <ul class="mt-2">
                                <li>Email: <strong>legal@tekniko.com</strong></li>
                                <li>Support: <strong>+1 (234) 567-890</strong></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .text-gradient {
        background: -webkit-linear-gradient(#333, #777);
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
</style>
@endsection
