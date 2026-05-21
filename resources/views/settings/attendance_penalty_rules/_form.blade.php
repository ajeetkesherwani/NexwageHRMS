@php($rule = $rule ?? null)

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label>Attendance Policy</label>
            <select name="attendance_policy_id" class="form-control" required>
                <option value="">Select</option>
                @foreach($policies ?? [] as $id => $name)
                    <option value="{{ $id }}" {{ old('attendance_policy_id', optional($rule)->attendance_policy_id ?? ($selectedPolicyId ?? null)) == $id ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>
            @if(($policies ?? collect())->isEmpty())
                <small class="text-danger d-block mt-1">Create an attendance policy first.</small>
            @endif
        </div>

        <div class="form-group">
            <label>Event Type</label>
            <select name="event_type" class="form-control" required>
                <option value="late" {{ old('event_type', optional($rule)->event_type) == 'late' ? 'selected' : '' }}>Late</option>
                <option value="early_exit" {{ old('event_type', optional($rule)->event_type) == 'early_exit' ? 'selected' : '' }}>Early Exit</option>
                <option value="short_hours" {{ old('event_type', optional($rule)->event_type) == 'short_hours' ? 'selected' : '' }}>Short Hours</option>
            </select>
        </div>

        <div class="form-group">
            <label>Threshold</label>
            <div class="input-group">
                <input type="number" name="threshold" class="form-control" value="{{ old('threshold', optional($rule)->threshold) }}" min="0" required>
                <span class="input-group-text">mins/count</span>
            </div>
        </div>

        <div class="form-group">
            <label>Deduct Leave Type</label>
            <select name="leave_type_id" class="form-control">
                <option value="">Not required</option>
                @foreach($leaveTypes ?? [] as $leave)
                    <option value="{{ $leave->id }}" {{ old('leave_type_id', optional($rule)->leave_type_id) == $leave->id ? 'selected' : '' }}>{{ $leave->leave_type }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label>Penalty Mode</label>
            <select name="penalty_mode" class="form-control" required>
                <option value="leave" {{ old('penalty_mode', optional($rule)->penalty_mode) == 'leave' ? 'selected' : '' }}>Leave</option>
                <option value="lop" {{ old('penalty_mode', optional($rule)->penalty_mode) == 'lop' ? 'selected' : '' }}>LOP</option>
                <option value="warning" {{ old('penalty_mode', optional($rule)->penalty_mode) == 'warning' ? 'selected' : '' }}>Warning</option>
            </select>
        </div>

        <div class="form-group">
            <label>Penalty Value</label>
            <input type="number" step="0.01" min="0" name="penalty_value" class="form-control" value="{{ old('penalty_value', optional($rule)->penalty_value ?? 0) }}">
            <small class="text-muted">For Leave/LOP enter days. For Warning keep 0.</small>
        </div>

        <div class="row">
            <div class="col-md-6 form-group">
                <label>Effective From</label>
                <input type="date" name="effective_from" class="form-control" value="{{ old('effective_from', optional(optional($rule)->effective_from)->format('Y-m-d')) }}">
            </div>
            <div class="col-md-6 form-group">
                <label>Effective To</label>
                <input type="date" name="effective_to" class="form-control" value="{{ old('effective_to', optional(optional($rule)->effective_to)->format('Y-m-d')) }}">
            </div>
        </div>

        <div class="form-group form-check">
            <input type="hidden" name="status" value="0">
            <input type="checkbox" name="status" value="1" class="form-check-input" {{ old('status', optional($rule)->status ?? true) ? 'checked' : '' }}>
            <label class="form-check-label">Active</label>
        </div>
    </div>
</div>
