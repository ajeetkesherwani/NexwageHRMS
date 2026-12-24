<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ID Card') }}</title>
    <style>
        body{font-family:Arial,Helvetica,sans-serif;background:#eef1f5;margin:0;padding:20px}
        .toolbar{text-align:center;margin-bottom:16px}
        .toolbar button{padding:8px 18px;border:0;background:#2c6fbb;color:#fff;border-radius:4px;cursor:pointer}
        .cards{display:flex;flex-wrap:wrap;gap:18px;justify-content:center}
        .card{width:54mm;height:86mm;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.15);position:relative;page-break-inside:avoid;text-align:center}
        .card .top{background:linear-gradient(135deg,#1f4e8c,#2f80d1);color:#fff;padding:8px 6px 26px;display:flex;align-items:center;justify-content:center;gap:6px}
        .card .top .co-logo{height:18px;width:auto;max-width:24px;object-fit:contain;background:#fff;border-radius:3px;padding:1px}
        .card .top .co{font-size:11px;font-weight:bold;text-transform:uppercase;letter-spacing:.5px}
        .card .photo{width:22mm;height:22mm;border-radius:50%;border:3px solid #fff;object-fit:cover;margin-top:-20px;background:#ddd}
        .card .name{font-size:13px;font-weight:bold;margin:4px 4px 0;color:#1f2d3d}
        .card .desg{font-size:10px;color:#2f80d1;margin-bottom:4px}
        .card table{font-size:8.5px;margin:0 auto;text-align:left;color:#333}
        .card td{padding:1px 3px}
        @media print{body{background:#fff;padding:0}.toolbar{display:none}.card{box-shadow:none;border:1px solid #ccc}}
    </style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">{{ __('Print / Save as PDF') }}</button></div>
<div class="cards">
    @foreach($employees as $e)
        @php
            $photo = !empty($e->user->profile_photo) ? asset('uploads/profile_photos/' . $e->user->profile_photo) : asset('uploads/profile_photos/avatar.jpg');
            $branchCompany = $e->company;
            $parentCompany = null;
            if ($branchCompany && $branchCompany->user_id) {
                $ownerUser = \App\Models\User::find($branchCompany->user_id);
                if ($ownerUser && $ownerUser->company_id && (int) $ownerUser->company_id !== (int) $branchCompany->id) {
                    $parentCompany = \App\Models\Company::find($ownerUser->company_id);
                }
            }
            $headerCompany = $parentCompany ?: $branchCompany;
            $logoFile = !empty($headerCompany?->company_logo) ? $headerCompany->company_logo : ($branchCompany?->company_logo ?? null);
            $logo = $logoFile ? asset('uploads/company_logo/' . $logoFile) : null;
        @endphp
        <div class="card">
            <div class="top">
                @if($logo)<img class="co-logo" src="{{ $logo }}" alt="">@endif
                <div class="co">{{ $headerCompany->company_name ?? '' }}</div>
            </div>
            <img class="photo" src="{{ $photo }}" alt="">
            <div class="name">{{ $e->first_name }} {{ $e->last_name }}</div>
            <div class="desg">{{ $e->designation->designation_name ?? '' }}</div>
            <table>
                <tr><td><b>{{ __('Emp ID') }}</b></td><td>{{ $e->staff_id }}</td></tr>
                <tr><td><b>{{ __('Company Branch') }}</b></td><td>{{ $e->company->company_name ?? '-' }}</td></tr>
                <tr><td><b>{{ __('Dept') }}</b></td><td>{{ $e->department->department_name ?? '-' }}</td></tr>
                <tr><td><b>{{ __('Blood Group') }}</b></td><td>{{ $e->blood_grp ?: '-' }}</td></tr>
                <tr><td><b>{{ __('Phone') }}</b></td><td>{{ $e->contact_no ?: '-' }}</td></tr>
                <tr><td><b>{{ __('Date of Joining') }}</b></td><td>{{ $e->joining_date }}</td></tr>
            </table>
        </div>
    @endforeach
</div>
</body>
</html>
