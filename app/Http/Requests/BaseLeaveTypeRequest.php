<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Schema;

abstract class BaseLeaveTypeRequest extends FormRequest
{
    protected array $booleanFields = [
        'is_accrual_based',
        'carry_forward_allowed',
        'is_paid',
        'allow_exceed',
        'requires_approval',
        'allow_half_day',
        'is_system_generated',
    ];

    protected array $nullableNumericFields = [
        'allocated_day',
        'max_per_month',
        'accrual_per_month',
        'max_carry_forward',
        'max_consecutive_days',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $leaveTypeId = $this->leaveTypeId();
        $leaveCodeRules = ['nullable', 'string', 'max:20'];

        if (Schema::hasColumn('leave_types', 'leave_code')) {
            $leaveCodeRules[] = Rule::unique('leave_types', 'leave_code')->ignore($leaveTypeId);
        }

        return [
            'company_id' => ['nullable', 'exists:companies,id'],
            'leave_type' => ['required', 'string', 'max:50', Rule::unique('leave_types', 'leave_type')->ignore($leaveTypeId)],
            'allocated_day' => ['nullable', 'numeric', 'min:0'],
            'leave_code' => $leaveCodeRules,
            'max_per_month' => ['nullable', 'numeric', 'min:0'],
            'is_accrual_based' => ['nullable', 'boolean'],
            'accrual_per_month' => ['nullable', 'numeric', 'min:0'],
            'carry_forward_allowed' => ['nullable', 'boolean'],
            'max_carry_forward' => ['nullable', 'numeric', 'min:0'],
            'is_paid' => ['nullable', 'boolean'],
            'allow_exceed' => ['nullable', 'boolean'],
            'requires_approval' => ['nullable', 'boolean'],
            'allow_half_day' => ['nullable', 'boolean'],
            'max_consecutive_days' => ['nullable', 'integer', 'min:1'],
            'applicable_gender' => ['nullable', Rule::in(['male', 'female', 'all'])],
            'is_system_generated' => ['nullable', 'boolean'],
        ];
    }

    public function payload(): array
    {
        $validated = $this->validated();

        $payload = [
            'company_id' => $validated['company_id'] ?? null,
            'leave_type' => $validated['leave_type'],
            'allocated_day' => $validated['allocated_day'] ?? null,
            'leave_code' => $validated['leave_code'] ?? null,
            'max_per_month' => $validated['max_per_month'] ?? null,
            'is_accrual_based' => (bool) ($validated['is_accrual_based'] ?? false),
            'accrual_per_month' => $validated['accrual_per_month'] ?? null,
            'carry_forward_allowed' => (bool) ($validated['carry_forward_allowed'] ?? false),
            'max_carry_forward' => $validated['max_carry_forward'] ?? null,
            'is_paid' => (bool) ($validated['is_paid'] ?? false),
            'allow_exceed' => (bool) ($validated['allow_exceed'] ?? false),
            'requires_approval' => (bool) ($validated['requires_approval'] ?? false),
            'allow_half_day' => (bool) ($validated['allow_half_day'] ?? false),
            'max_consecutive_days' => $validated['max_consecutive_days'] ?? null,
            'applicable_gender' => $validated['applicable_gender'] ?? 'all',
            'is_system_generated' => (bool) ($validated['is_system_generated'] ?? false),
        ];

        if (! $payload['is_accrual_based']) {
            $payload['accrual_per_month'] = null;
        }

        if (! $payload['carry_forward_allowed']) {
            $payload['max_carry_forward'] = null;
        }

        return $payload;
    }

    abstract public function leaveTypeId(): ?int;

    protected function prepareForValidation(): void
    {
        $data = [
            'company_id' => $this->normalizeNullable($this->input($this->fieldName('company_id'))),
            'leave_type' => $this->normalizeNullable($this->input($this->fieldName('leave_type'))),
            'leave_code' => $this->normalizeNullable($this->input($this->fieldName('leave_code'))),
            'applicable_gender' => $this->normalizeNullable($this->input($this->fieldName('applicable_gender'))) ?? 'all',
        ];

        foreach ($this->nullableNumericFields as $field) {
            $data[$field] = $this->normalizeNullable($this->input($this->fieldName($field)));
        }

        foreach ($this->booleanFields as $field) {
            $data[$field] = $this->boolean($this->fieldName($field));
        }

        $this->merge($data);
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json(['errors' => $validator->errors()->all()], 422)
        );
    }

    protected function normalizeNullable(mixed $value): mixed
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        return $value === '' ? null : $value;
    }

    protected function fieldName(string $field): string
    {
        return $this->usesEditFields() ? "{$field}_edit" : $field;
    }

    abstract protected function usesEditFields(): bool;
}
