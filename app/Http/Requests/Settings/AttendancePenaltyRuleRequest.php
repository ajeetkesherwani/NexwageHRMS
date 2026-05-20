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
            'attendance_policy_id' => ['required', 'integer'],
            'event_type' => ['required', 'in:late,early_exit,short_hours'],
            'threshold' => ['required', 'integer'],
            'penalty_mode' => ['required', 'in:leave,lop,warning'],
            'penalty_value' => ['nullable', 'numeric'],
            'leave_type_id' => ['nullable', 'integer'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date'],
            'status' => ['boolean'],
        ];
    }
}
