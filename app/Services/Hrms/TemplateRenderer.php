<?php

namespace App\Services\Hrms;

use App\Models\Employee;
use App\Models\OfferLetter;
use Carbon\Carbon;

class TemplateRenderer
{
    public const PLACEHOLDERS = [
        '{today}', '{company_name}', '{company_address}',
        '{employee_name}', '{employee_code}', '{designation}', '{department}', '{joining_date}', '{confirmation_date}', '{email}',
        '{candidate_name}', '{reference_no}', '{annual_ctc}', '{monthly_ctc}', '{valid_until}', '{probation_months}',
    ];

    public static function render(?string $body, array $vars): string
    {
        $vars['today'] = $vars['today'] ?? self::date(now());
        $search = [];
        $replace = [];
        foreach ($vars as $k => $v) {
            $search[] = '{' . $k . '}';
            $replace[] = e((string) $v);
        }

        return str_replace($search, $replace, (string) $body);
    }

    /** Keep formatting tags only; drop scripts, event handlers and javascript: urls. */
    public static function clean(?string $html): string
    {
        $allowed = '<p><br><b><strong><i><em><u><h1><h2><h3><h4><h5><h6><ul><ol><li><table><thead><tbody><tr><th><td><div><span><hr><img><a><small><sup><sub><blockquote>';
        $html = strip_tags((string) $html, $allowed);
        $html = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);

        return preg_replace('/(href|src)\s*=\s*(["\']?)\s*javascript:[^"\'>\s]*/i', '$1=$2#', $html);
    }

    public static function date($value): string
    {
        if (!$value) {
            return '';
        }
        try {
            return Carbon::parse($value)->format('d M Y');
        } catch (\Throwable $e) {
            return (string) $value;
        }
    }

    public static function employeeVars(Employee $e, array $extra = []): array
    {
        $e->loadMissing(['company', 'designation', 'department']);

        return array_merge([
            'company_name' => $e->company->company_name ?? '',
            'company_address' => optional(\App\Models\location::find($e->company->location_id ?? 0))->address1 ?? '',
            'employee_name' => trim($e->first_name . ' ' . $e->last_name),
            'candidate_name' => trim($e->first_name . ' ' . $e->last_name),
            'employee_code' => $e->staff_id,
            'designation' => $e->designation->designation_name ?? '',
            'department' => $e->department->department_name ?? '',
            'joining_date' => self::date($e->joining_date),
            'email' => $e->email,
        ], $extra);
    }

    public static function offerVars(OfferLetter $o): array
    {
        $o->loadMissing(['company', 'designation', 'department']);

        return [
            'company_name' => $o->company->company_name ?? '',
            'candidate_name' => $o->candidate_name,
            'employee_name' => $o->candidate_name,
            'email' => $o->candidate_email,
            'reference_no' => $o->reference_no,
            'designation' => $o->designation_title ?: ($o->designation->designation_name ?? ''),
            'department' => $o->department->department_name ?? '',
            'annual_ctc' => number_format((float) $o->annual_ctc, 2),
            'monthly_ctc' => number_format((float) $o->annual_ctc / 12, 2),
            'joining_date' => self::date($o->joining_date),
            'valid_until' => self::date($o->valid_until),
            'probation_months' => $o->probation_months,
        ];
    }
}
