<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class AttendancePolicyOtRuleRequest extends FormRequest
{
    public function authorize()
    {
        return auth()->check();
    }

    public function rules()
    {
        return [
            'attendance_policy_id' => ['required', 'integer', 'exists:attendance_policies,id'],
            'ot_enabled' => ['boolean'],
            'ot_calculation_type' => ['required', 'string', 'in:after_shift,daily_hours,weekly_hours,holiday,weekend'],
            'ot_start_after_minutes' => ['nullable', 'integer', 'min:0'],
            'minimum_ot_minutes' => ['nullable', 'integer', 'min:0'],
            'round_off_minutes' => ['nullable', 'integer', 'min:0'],
            'normal_ot_multiplier' => ['nullable', 'numeric', 'min:0'],
            'holiday_ot_multiplier' => ['nullable', 'numeric', 'min:0'],
            'weekend_ot_multiplier' => ['nullable', 'numeric', 'min:0'],
            'night_ot_multiplier' => ['nullable', 'numeric', 'min:0'],
            'max_ot_per_day' => ['nullable', 'integer', 'min:0'],
            'max_ot_per_month' => ['nullable', 'integer', 'min:0'],
            'requires_approval' => ['boolean'],
            'auto_approve' => ['boolean'],
            'include_in_payroll' => ['boolean'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'status' => ['boolean'],
        ];
    }
}
