<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Pre-boarding') }} - {{ $onboarding->company->company_name ?? '' }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/font-awesome/css/font-awesome.min.css') }}">
    <style>body{background:#f3f5f9}.box{max-width:760px;margin:30px auto;background:#fff;border-radius:8px;padding:24px;box-shadow:0 2px 8px rgba(0,0,0,.08)}</style>
</head>
<body>
<div class="box">
    <h3>{{ $onboarding->company->company_name ?? '' }}</h3>
    <p>{{ __('Welcome') }}, <strong>{{ $onboarding->candidate_name }}</strong>!
        {{ __('Please upload the following documents to complete your pre-boarding.') }}
        @if($onboarding->joining_date) {{ __('Your joining date') }}: <strong>{{ \Carbon\Carbon::parse($onboarding->joining_date)->format('d M Y') }}</strong>.@endif</p>
    @if(session('hrms_success'))<div class="alert alert-success">{{ session('hrms_success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $e){{ $e }}<br>@endforeach</div>@endif
    <table class="table">
        <thead><tr><th>{{ __('Document') }}</th><th>{{ __('Status') }}</th><th>{{ __('Upload') }}</th></tr></thead>
        <tbody>
        @foreach($onboarding->documents as $d)
            <tr>
                <td>{{ $d->document_name }} @if($d->is_mandatory)<span class="text-danger">*</span>@endif
                    @if($d->status === 'rejected' && $d->remarks)<br><small class="text-danger">{{ $d->remarks }}</small>@endif</td>
                <td>
                    @if($d->status === 'verified')<span class="badge badge-success">{{ __('Verified') }}</span>
                    @elseif($d->status === 'uploaded')<span class="badge badge-info">{{ __('Uploaded') }}</span>
                    @elseif($d->status === 'rejected')<span class="badge badge-danger">{{ __('Re-upload needed') }}</span>
                    @else<span class="badge badge-warning">{{ __('Pending') }}</span>@endif
                </td>
                <td>
                    @if($d->status !== 'verified')
                        <form method="POST" enctype="multipart/form-data" action="{{ route('hrms.onboarding.portal.upload', [$onboarding->access_token, $d->id]) }}">@csrf
                            <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required class="form-control-file mb-1">
                            <button class="btn btn-sm btn-primary"><i class="fa fa-upload"></i> {{ __('Upload') }}</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="small text-muted">{{ __('Allowed: PDF, JPG, PNG, DOC (max 10 MB each).') }}</p>
</div>
</body>
</html>
