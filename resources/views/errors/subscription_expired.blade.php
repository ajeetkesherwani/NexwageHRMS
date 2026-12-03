<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Subscription Expired') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="min-height: 100vh;">
    <div class="card shadow-sm" style="max-width: 480px; width: 100%;">
        <div class="card-body text-center p-5">
            <h3 class="text-danger mb-3">{{ __('Portal Access Restricted') }}</h3>
            <p class="text-muted mb-4">{{ $message }}</p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-primary">{{ __('Logout') }}</button>
            </form>
        </div>
    </div>
</body>
</html>
