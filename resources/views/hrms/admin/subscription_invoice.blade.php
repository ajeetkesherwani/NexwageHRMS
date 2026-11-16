<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ __('Invoice') }} #{{ $sub->id }}</title>
<style>body{font-family:Arial,sans-serif;max-width:720px;margin:30px auto;color:#222}table{width:100%;border-collapse:collapse}td,th{border:1px solid #ccc;padding:8px;text-align:left}.r{text-align:right}@media print{button{display:none}}</style>
</head><body>
<button onclick="window.print()">{{ __('Print') }}</button>
<h2>{{ __('Subscription Invoice') }}</h2>
<p>{{ __('Invoice') }} #: SUB-{{ str_pad($sub->id, 5, '0', STR_PAD_LEFT) }}<br>{{ __('Date') }}: {{ \Carbon\Carbon::parse($sub->created_at)->format('d M Y') }}</p>
<p><b>{{ __('Billed to') }}:</b><br>{{ $company->company_name ?? '' }}<br>{{ $company->email ?? '' }}<br>GSTIN: {{ $company->gstin ?? '-' }}</p>
<table>
    <tr><th>{{ __('Description') }}</th><th>{{ __('Period') }}</th><th class="r">{{ __('Amount') }}</th></tr>
    @php
        $start = \Carbon\Carbon::parse($sub->starts_at); $end = \Carbon\Carbon::parse($sub->ends_at)->addDay();
        $unit = match ($plan->interval ?? 'monthly') { 'yearly' => 12, 'quarterly' => 3, default => 1 };
        $periods = max(1, (int) round($start->diffInMonths($end) / $unit));
        $amount = (float) ($plan->price ?? 0) * $periods;
    @endphp
    <tr><td>{{ $plan->name ?? '' }} ({{ $plan->interval ?? '' }}) x {{ $periods }}</td><td>{{ $sub->starts_at }} &rarr; {{ $sub->ends_at }}</td><td class="r">{{ number_format($amount, 2) }}</td></tr>
    <tr><td colspan="2" class="r">GST @ 18%</td><td class="r">{{ number_format($amount * 0.18, 2) }}</td></tr>
    <tr><th colspan="2" class="r">{{ __('Total') }}</th><th class="r">{{ number_format($amount * 1.18, 2) }}</th></tr>
</table>
</body></html>
