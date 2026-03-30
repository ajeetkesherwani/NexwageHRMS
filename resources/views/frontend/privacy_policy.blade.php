@extends('frontend.Layout.master')

@section('title_front', __('Privacy Policy'))

@section('content')
<div class="privacy-policy-section py-5">
    <div class="container py-lg-5">
        <div class="row align-items-center mb-5">
            <div class="col-lg-12 text-center">
                <h1 class="display-4 fw-bold text-gradient mb-3">Privacy Policy</h1>
                <p class="lead text-muted">Your privacy is our priority. Learn how we handle your data with transparency.</p>
                <hr class="w-25 mx-auto bg-primary" style="height: 3px; border-radius: 2px;">
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
                    <div class="card-body p-4 p-md-5 bg-white">
                        <div class="privacy-content">
                            <h4 class="h5 fw-bold text-dark mt-4 mb-3">1. Introduction</h4>
                            <p class="text-muted mb-4">Welcome to our HRMS. We are committed to protecting your personal information and your right to privacy. If you have any questions or concerns about our policy, or our practices with regards to your personal information, please contact us.</p>

                            <h4 class="h5 fw-bold text-dark mt-4 mb-3">2. Information We Collect</h4>
                            <p class="text-muted mb-4">We collect personal information that you voluntarily provide to us when you register on the HRMS, express an interest in obtaining information about us or our products and services, when you participate in activities on the HRMS or otherwise when you contact us.</p>

                            <h4 class="h5 fw-bold text-dark mt-4 mb-3">3. How We Use Your Information</h4>
                            <p class="text-muted mb-4">We use personal information collected via our HRMS for a variety of business purposes described below. We process your personal information for these purposes in reliance on our legitimate business interests, in order to enter into or perform a contract with you, with your consent, and/or for compliance with our legal obligations.</p>

                            <h4 class="h5 fw-bold text-dark mt-4 mb-3">4. Sharing Your Information</h4>
                            <p class="text-muted mb-4">We only share information with your consent, to comply with laws, to provide you with services, to protect your rights, or to fulfill business obligations.</p>

                            <h4 class="h5 fw-bold text-dark mt-4 mb-3">5. Data Security</h4>
                            <p class="text-muted mb-4">We use state-of-the-art security measures to protect your data from unauthorized access, modification, and disclosure. All employee records are encrypted and stored in secure database environments.</p>

                            <h4 class="h5 fw-bold text-dark mt-4 mb-3">6. Cookies</h4>
                            <p class="text-muted mb-4">Our application use cookies to enhance your experience. These are primarily utilized for session management and preference storage to provide a personalized user interface.</p>

                            <h4 class="h5 fw-bold text-dark mt-4 mb-3">7. Contact Us</h4>
                            <p class="text-muted mb-0">If you have any questions or comments about this policy, you may contact us through the following methods:</p>
                            <ul class="text-muted mt-2">
                                <li>Email: <strong>support@tekniko.com</strong></li>
                                <li>Address: <strong>Tekniko Global Official, Tech Tower, Global City.</strong></li>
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
    .privacy-policy-section {
        background-color: #f8f9fa;
        min-height: 80vh;
    }
</style>
@endsection
