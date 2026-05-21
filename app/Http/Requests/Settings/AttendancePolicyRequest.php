<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class AttendancePolicyRequest extends FormRequest
{
    public function authorize()
    {
        return auth()->check();
    }

    public function rules()
    {
        return [
            // 'company_id' => ['required', 'integer'],
            'branch_id' => ['nullable', 'integer', 'exists:companies,id'],
            'policy_name' => ['required', 'string', 'max:255'],
            'late_grace_minutes' => ['nullable', 'integer', 'min:0'],
            'early_exit_grace_minutes' => ['nullable', 'integer', 'min:0'],
            'late_allowed_count' => ['nullable', 'integer', 'min:0'],
            'halfday_after_minutes' => ['nullable', 'integer', 'min:0'],
            'absent_after_minutes' => ['nullable', 'integer', 'min:0'],
            'half_day_deduction_days' => ['nullable', 'numeric', 'min:0', 'max:31'],
            'absent_deduction_days' => ['nullable', 'numeric', 'min:0', 'max:31'],
            'auto_lop_enabled' => ['boolean'],
            'auto_leave_deduction' => ['boolean'],
            'deduct_leave_type_id' => ['nullable', 'integer', 'exists:leave_types,id'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'status' => ['boolean'],
        ];
    }
}
