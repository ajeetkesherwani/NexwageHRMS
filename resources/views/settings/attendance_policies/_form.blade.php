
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
                            value="{{ old('policy_name') }}"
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
                            dd($branches);
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}"
                                    {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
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

                    <h5 class="mb-3">Late & Early Exit Rules</h5>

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
                                    value="{{ old('late_grace_minutes') }}"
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
                                    value="{{ old('early_exit_grace_minutes') }}"
                                    min="0">

                                <span class="input-group-text">
                                    mins
                                </span>
                            </div>
                        </div>

                        {{-- Late Allowed Count --}}
                        <div class="col-md-6">
                            <label class="form-label">Late Allowed Count</label>

                            <!-- <input type="number"
                                name="late_allowed_count"
                                class="form-control"
                                value="{{ old('late_allowed_count', 0) }}"
                                min="0"> -->
                            <div class="input-group">
                                <input type="number"
                                    name="late_allowed_count"
                                    class="form-control"
                                    value="{{ old('late_allowed_count') }}"
                                    min="0">

                                <span class="input-group-text">
                                    count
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

                    <h5 class="mb-3">Attendance Threshold Rules</h5>

                    <div class="row g-3 mb-4">

                        {{-- Half Day --}}
                        <div class="col-md-6">
                            <label class="form-label">Half Day After</label>

                            <div class="input-group">
                                <input type="number"
                                    name="halfday_after_minutes"
                                    class="form-control"
                                    value="{{ old('halfday_after_minutes') }}"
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
                                    value="{{ old('absent_after_minutes') }}"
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

                    <h5 class="mb-3">Automatic Actions</h5>

                    <div class="border rounded p-3 mb-4 bg-light">

                        <div class="form-check mb-3">
                            <input type="hidden"
                                name="auto_lop_enabled"
                                value="0">

                            <input type="checkbox"
                                name="auto_lop_enabled"
                                value="1"
                                class="form-check-input"
                                id="auto_lop_enabled"
                                {{ old('auto_lop_enabled') ? 'checked' : '' }}>

                            <label class="form-check-label"
                                for="auto_lop_enabled">
                                Enable Auto LOP
                            </label>
                        </div>

                        <div class="form-check mb-3">
                            <input type="hidden"
                                name="auto_leave_deduction"
                                value="0">

                            <input type="checkbox"
                                name="auto_leave_deduction"
                                value="1"
                                class="form-check-input"
                                id="auto_leave_deduction"
                                {{ old('auto_leave_deduction') ? 'checked' : '' }}>

                            <label class="form-check-label"
                                for="auto_leave_deduction">
                                Enable Auto Leave Deduction
                            </label>
                        </div>

                        {{-- Leave Type --}}
                        <!-- <div>
                            <label class="form-label">
                                Deduct Leave Type
                            </label>

                            <select name="deduct_leave_type_id"
                                class="form-select">

                                <option value="">
                                    Select Leave Type
                                </option>

                                @foreach($leaveTypes as $leave)
                                    <option value="{{ $leave->id }}"
                                        {{ old('deduct_leave_type_id') == $leave->id ? 'selected' : '' }}>

                                        {{ $leave->leave_type }}

                                    </option>
                                @endforeach

                            </select>
                        </div> -->

                    </div>

                    <h5 class="mb-3">Policy Duration</h5>

                    <div class="row g-3">

                        {{-- Effective From --}}
                        <div class="col-md-6">
                            <label class="form-label">Effective From</label>

                            <input type="date"
                                name="effective_from"
                                class="form-control"
                                value="{{ old('effective_from') }}">
                        </div>

                        {{-- Effective To --}}
                        <div class="col-md-6">
                            <label class="form-label">Effective To</label>

                            <input type="date"
                                name="effective_to"
                                class="form-control"
                                value="{{ old('effective_to') }}">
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
                                    {{ old('status', 1) ? 'checked' : '' }}>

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