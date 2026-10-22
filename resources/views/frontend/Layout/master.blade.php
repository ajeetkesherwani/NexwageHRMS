@php
    $general_settings = \App\Models\GeneralSetting::latest()->first();
@endphp

<html lang="en">
<head>
    @include('frontend.Layout.header')
</head>
<body class="d-flex flex-column h-100">
	@include('frontend.Layout.navigation')

	<div class="frontend">
	    @yield('content')
	</div>
	<footer class="footer mt-auto py-4 bg-dark text-center">
		<div class="container">
			<div class="mb-2">
				<a href="{{ route('privacy-policy.front') }}" class="text-light small mx-2" style="opacity: 0.85;">{{ __('Privacy Policy') }}</a>
				<span class="text-muted small">&bull;</span>
				<a href="{{ route('terms-conditions.front') }}" class="text-light small mx-2" style="opacity: 0.85;">{{ __('Terms & Conditions') }}</a>
				<span class="text-muted small">&bull;</span>
				<a href="{{ route('frontend.support') }}" class="text-light small mx-2" style="opacity: 0.85;">{{ __('Support') }}</a>
				<span class="text-muted small">&bull;</span>
				<a href="{{ route('frontend.delete-account') }}" class="text-light small mx-2" style="opacity: 0.85;">{{ __('Delete Account') }}</a>
			</div>
			<p class="mb-0 text-muted small">&copy; {{$general_settings->footer ?? ($general_settings->site_title ?? 'Nexwage HRMS')}} {{ date('Y')}}. {{ __('All rights reserved.') }}</p>
		</div>
	</footer>
</body>
</html>
