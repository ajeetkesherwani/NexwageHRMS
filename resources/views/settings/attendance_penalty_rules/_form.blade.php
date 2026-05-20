<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label>Attendance Policy</label>
            <select name="attendance_policy_id" class="form-control" required>
                <option value="">Select</option>
                @foreach($policies ?? [] as $id => $name)
                    <option value="{{ $id }}" {{ old('attendance_policy_id', optional($rule)->attendance_policy_id) == $id ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>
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
            <input type="number" name="threshold" class="form-control" value="{{ old('threshold', optional($rule)->threshold) }}" required>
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
            <input type="text" name="penalty_value" class="form-control" value="{{ old('penalty_value', optional($rule)->penalty_value) }}">
        </div>

        <div class="form-group form-check">
            <input type="hidden" name="status" value="0">
            <input type="checkbox" name="status" value="1" class="form-check-input" {{ old('status', optional($rule)->status ?? true) ? 'checked' : '' }}>
            <label class="form-check-label">Active</label>
        </div>
    </div>
</div>
