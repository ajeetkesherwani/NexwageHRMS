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
            'branch_id' => ['nullable', 'integer'],
            'policy_name' => ['required', 'string', 'max:255'],
            'late_grace_minutes' => ['nullable', 'integer'],
            'early_exit_grace_minutes' => ['nullable', 'integer'],
            'late_allowed_count' => ['nullable', 'integer'],
            'halfday_after_minutes' => ['nullable', 'integer'],
            'absent_after_minutes' => ['nullable', 'integer'],
            'auto_lop_enabled' => ['boolean'],
            'auto_leave_deduction' => ['boolean'],
            'deduct_leave_type_id' => ['nullable', 'integer'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date'],
            'status' => ['boolean'],
        ];
    }
}
