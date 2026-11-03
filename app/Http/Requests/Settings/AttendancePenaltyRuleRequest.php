<?php

namespace App\Http\Requests\Settings;

use App\Models\AttendancePolicy;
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

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $mode = $this->input('penalty_mode');
            $value = $this->input('penalty_value');

            if ($mode !== 'warning' && (!is_numeric($value) || (float) $value <= 0)) {
                $validator->errors()->add('penalty_value', 'A positive penalty value is required for leave or LOP actions.');
            }

            if ($mode === 'leave' && !$this->input('leave_type_id')) {
                $policy = AttendancePolicy::find($this->input('attendance_policy_id'));
                if (!$policy || !$policy->deduct_leave_type_id) {
                    $validator->errors()->add('leave_type_id', 'Select a leave type or configure a default leave type on the attendance policy.');
                }
            }
        });
    }
}
