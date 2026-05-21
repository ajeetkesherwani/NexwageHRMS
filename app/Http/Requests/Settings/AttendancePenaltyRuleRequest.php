<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class AttendancePenaltyRuleRequest extends FormRequest
{
    public function authorize()
    {
        return auth()->check();
    }

    public function rules()
    {
        return [
            'attendance_policy_id' => ['required', 'integer', 'exists:attendance_policies,id'],
            'event_type' => ['required', 'in:late,early_exit,short_hours'],
            'threshold' => ['required', 'integer', 'min:0'],
            'penalty_mode' => ['required', 'in:leave,lop,warning'],
            'penalty_value' => ['nullable', 'numeric', 'min:0'],
            'leave_type_id' => ['nullable', 'integer', 'exists:leave_types,id'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'status' => ['boolean'],
        ];
    }
}
