<?php
    $policy = $policy ?? null;
    $selectedBranch = old('branch_id');
    if ($selectedBranch === null && isset($policy->branch_id)) {
        $selectedBranch = $policy->branch_id;
        if (! collect($branches ?? [])->contains('id', (int) $selectedBranch)) {
            $legacyBranch = collect($branches ?? [])->firstWhere('user_id', (int) $policy->branch_id);
            $selectedBranch = $legacyBranch->id ?? null;
        }
    }
?>

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

    <div class="row g-4">

        {{-- =========================================
            LEFT COLUMN
        ========================================== --}}
        <div class="col-lg-6">

            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">

                    <h5 class="mb-4">General Information</h5>

                    {{-- Policy Name --}}
                    <div class="mb-3">
                        <label class="form-label">
                            Policy Name <span class="text-danger">*</span>
                        </label>

                        <input type="text"
                            name="policy_name"
                            class="form-control @error('policy_name') is-invalid @enderror"
                            value="{{ old('policy_name', optional($policy)->policy_name) }}"
                            placeholder="Enter policy name"
                            required>

                        @error('policy_name')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    {{-- Branch --}}
                    <div class="mb-4">
                        <label class="form-label">Branch</label>

                        <select name="branch_id"
                            class="form-select from-control @error('branch_id') is-invalid @enderror">

                            <option value="">
                                Company Default Policy
                            </option>
                            @foreach($branches ?? [] as $branch)
                                <option value="{{ $branch->id }}"
                                    {{ (string) ($selectedBranch ?? '') === (string) $branch->id ? 'selected' : '' }}>
                                    {{ $branch->company_name }}
                                </option>
                            @endforeach

                        </select>

                        @error('branch_id')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <h5 class="mb-3">Late & Early Exit</h5>
                    <p class="text-muted small mb-3">
                        Grace is ignored for marking; only minutes <strong>after</strong> grace count toward half-day / absent.
                    </p>

                    <div class="row g-3">

                        {{-- Late Grace --}}
                        <div class="col-md-6">
                            <label class="form-label">Late Grace Minutes</label>

                            <!-- <input type="number"
                                name="late_grace_minutes"
                                class="form-control"
                                value="{{ old('late_grace_minutes', 0) }}"
                                min="0"> -->
                            <div class="input-group">
                                <input type="number"
                                    name="late_grace_minutes"
                                    class="form-control"
                                    value="{{ old('late_grace_minutes', optional($policy)->late_grace_minutes) }}"
                                    min="0">

                                <span class="input-group-text">
                                    mins
                                </span>
                            </div>
                        </div>

                        {{-- Early Exit --}}
                        <div class="col-md-6">
                            <label class="form-label">Early Exit Grace</label>

                            <!-- <input type="number"
                                name="early_exit_grace_minutes"
                                class="form-control"
                                value="{{ old('early_exit_grace_minutes', 0) }}"
                                min="0"> -->
                            <div class="input-group">
                                <input type="number"
                                    name="early_exit_grace_minutes"
                                    class="form-control"
                                    value="{{ old('early_exit_grace_minutes', optional($policy)->early_exit_grace_minutes) }}"
                                    min="0">

                                <span class="input-group-text">
                                    mins
                                </span>
                            </div>
                        </div>

                    </div>

                </div>
            </div>

        </div>

        {{-- =========================================
            RIGHT COLUMN
        ========================================== --}}
        <div class="col-lg-6">

            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">

                    <h5 class="mb-3">Mark Attendance As</h5>
                    <p class="text-muted small mb-3">
                        Based on late minutes (after grace). Example: 120 = half day, 240 = absent.
                    </p>

                    <div class="row g-3 mb-4">

                        {{-- Half Day --}}
                        <div class="col-md-6">
                            <label class="form-label">Half Day After</label>

                            <div class="input-group">
                                <input type="number"
                                    name="halfday_after_minutes"
                                    class="form-control"
                                    value="{{ old('halfday_after_minutes', optional($policy)->halfday_after_minutes) }}"
                                    min="0">

                                <span class="input-group-text">
                                    mins
                                </span>
                            </div>

                            <small class="text-muted">
                                Example: 120 = Half Day
                            </small>
                        </div>

                        {{-- Absent --}}
                        <div class="col-md-6">
                            <label class="form-label">Absent After</label>

                            <div class="input-group">
                                <input type="number"
                                    name="absent_after_minutes"
                                    class="form-control"
                                    value="{{ old('absent_after_minutes', optional($policy)->absent_after_minutes) }}"
                                    min="0">

                                <span class="input-group-text">
                                    mins
                                </span>
                            </div>

                            <small class="text-muted">
                                Example: 240 = Absent
                            </small>
                        </div>

                    </div>

                    <h5 class="mb-3">Penalty / Deduction</h5>

                    <div class="border rounded p-3 mb-4 bg-light">
                        <p class="text-muted small mb-3">
                            Define the deduction value for half days and absences. This value will be used for both Payroll LOP (Loss of Pay) and Leave balance deductions.
                        </p>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Half Day Deduction (Days)</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0" name="half_day_deduction_days"
                                        class="form-control"
                                        value="{{ old('half_day_deduction_days', optional($policy)->half_day_deduction_days ?? 0.5) }}">
                                    <span class="input-group-text">days</span>
                                </div>
                                <small class="text-muted">Default: 0.5 days</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Absent Deduction (Days)</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0" name="absent_deduction_days"
                                        class="form-control"
                                        value="{{ old('absent_deduction_days', optional($policy)->absent_deduction_days ?? 1) }}">
                                    <span class="input-group-text">days</span>
                                </div>
                                <small class="text-muted">Default: 1 day</small>
                            </div>
                        </div>

                        <div class="form-check mb-3">
                            <input type="hidden" name="auto_lop_enabled" value="0">
                            <input type="checkbox"
                                name="auto_lop_enabled"
                                value="1"
                                class="form-check-input"
                                id="auto_lop_enabled"
                                {{ old('auto_lop_enabled', optional($policy)->auto_lop_enabled) ? 'checked' : '' }}>
                            <label class="form-check-label" for="auto_lop_enabled">
                                Enable Payroll LOP — Deduct salary based on the deduction days above
                            </label>
                        </div>

                        <div class="form-check mb-3">
                            <input type="hidden" name="auto_leave_deduction" value="0">
                            <input type="checkbox"
                                name="auto_leave_deduction"
                                value="1"
                                class="form-check-input"
                                id="auto_leave_deduction"
                                {{ old('auto_leave_deduction', optional($policy)->auto_leave_deduction) ? 'checked' : '' }}>
                            <label class="form-check-label" for="auto_leave_deduction">
                                Enable Leave Balance Deduction — Deduct leave balance based on the deduction days above
                            </label>
                        </div>

                        <div>
                            <label class="form-label">Deduct from leave type</label>
                            <select name="deduct_leave_type_id" class="form-select">
                                <option value="">Select leave type</option>
                                @foreach($leaveTypes ?? [] as $leave)
                                    <option value="{{ $leave->id }}"
                                        {{ old('deduct_leave_type_id', optional($policy)->deduct_leave_type_id) == $leave->id ? 'selected' : '' }}>
                                        {{ $leave->leave_type }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">Required if auto leave deduction is enabled.</small>
                        </div>
                    </div>

                    <h5 class="mb-3">Policy Duration</h5>

                    <div class="row g-3">

                        {{-- Effective From --}}
                        <div class="col-md-6">
                            <label class="form-label">Effective From</label>

                            <input type="date"
                                name="effective_from"
                                class="form-control"
                                value="{{ old('effective_from', optional(optional($policy)->effective_from)->format('Y-m-d')) }}">
                        </div>

                        {{-- Effective To --}}
                        <div class="col-md-6">
                            <label class="form-label">Effective To</label>

                            <input type="date"
                                name="effective_to"
                                class="form-control"
                                value="{{ old('effective_to', optional(optional($policy)->effective_to)->format('Y-m-d')) }}">
                        </div>

                        {{-- Status --}}
                        <div class="col-12 mt-3">
                            <div class="form-check">
                                <input type="hidden"
                                    name="status"
                                    value="0">

                                <input type="checkbox"
                                    name="status"
                                    value="1"
                                    class="form-check-input"
                                    id="status"
                                    {{ old('status', optional($policy)->status ?? 1) ? 'checked' : '' }}>

                                <label class="form-check-label"
                                    for="status">
                                    Active Policy
                                </label>
                            </div>
                        </div>

                    </div>

                </div>
            </div>

        </div>

    </div>
