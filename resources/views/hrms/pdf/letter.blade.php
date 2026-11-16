<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ $title }}</title>
<style>
    body{font-family:DejaVu Sans,sans-serif;font-size:12px;line-height:1.55;color:#222;margin:10px 25px}
    .head{border-bottom:2px solid #333;padding-bottom:8px;margin-bottom:18px}
    .head .name{font-size:18px;font-weight:bold}
    .head .meta{font-size:10px;color:#555}
    table{border-collapse:collapse;width:100%}td,th{border:1px solid #999;padding:4px}
</style></head>
<body>
<div class="head">
    <div class="name">{{ $company->company_name ?? '' }}</div>
    <div class="meta">{{ $company->email ?? '' }} {{ !empty($company->contact_no) ? ' | '.$company->contact_no : '' }} {{ !empty($company->website) ? ' | '.$company->website : '' }}</div>
</div>
{!! \App\Services\Hrms\TemplateRenderer::clean($body) !!}
</body></html>
