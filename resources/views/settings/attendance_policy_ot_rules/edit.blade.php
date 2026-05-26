@extends('layout.main')

@section('content')
<div class="container-fluid">
    <div class="mb-3">
        <a href="{{ route('attendance_policy_ot_rules.index') }}" class="btn btn-secondary">Back to List</a>
    </div>

    <div class="card">
        <div class="card-header">
            <h4>Edit OT Rule</h4>
        </div>
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('attendance_policy_ot_rules.update', $rule) }}" method="POST">
                @csrf
                @method('PUT')
                
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Attendance Policy *</label>
                        <select name="attendance_policy_id" class="form-control" required>
                            <option value="">Select Policy</option>
                            @foreach($policies as $policy)
                                <option value="{{ $policy->id }}" {{ old('attendance_policy_id', $rule->attendance_policy_id) == $policy->id ? 'selected' : '' }}>
                                    {{ $policy->policy_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 form-group">
                        <label>OT Calculation Type *</label>
                        <select name="ot_calculation_type" class="form-control" required>
                            <option value="after_shift" {{ old('ot_calculation_type', $rule->ot_calculation_type) == 'after_shift' ? 'selected' : '' }}>After Shift</option>
                            <option value="daily_hours" {{ old('ot_calculation_type', $rule->ot_calculation_type) == 'daily_hours' ? 'selected' : '' }}>Daily Hours</option>
                            <option value="weekly_hours" {{ old('ot_calculation_type', $rule->ot_calculation_type) == 'weekly_hours' ? 'selected' : '' }}>Weekly Hours</option>
                            <option value="holiday" {{ old('ot_calculation_type', $rule->ot_calculation_type) == 'holiday' ? 'selected' : '' }}>Holiday</option>
                            <option value="weekend" {{ old('ot_calculation_type', $rule->ot_calculation_type) == 'weekend' ? 'selected' : '' }}>Weekend</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>OT Start After (Minutes)</label>
                        <input type="number" name="ot_start_after_minutes" class="form-control" value="{{ old('ot_start_after_minutes', $rule->ot_start_after_minutes) }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Minimum OT Minutes</label>
                        <input type="number" name="minimum_ot_minutes" class="form-control" value="{{ old('minimum_ot_minutes', $rule->minimum_ot_minutes) }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Round Off Minutes</label>
                        <input type="number" name="round_off_minutes" class="form-control" value="{{ old('round_off_minutes', $rule->round_off_minutes) }}">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Normal OT Multiplier</label>
                        <input type="number" step="0.01" name="normal_ot_multiplier" class="form-control" value="{{ old('normal_ot_multiplier', $rule->normal_ot_multiplier) }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Holiday OT Multiplier</label>
                        <input type="number" step="0.01" name="holiday_ot_multiplier" class="form-control" value="{{ old('holiday_ot_multiplier', $rule->holiday_ot_multiplier) }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Weekend OT Multiplier</label>
                        <input type="number" step="0.01" name="weekend_ot_multiplier" class="form-control" value="{{ old('weekend_ot_multiplier', $rule->weekend_ot_multiplier) }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Night OT Multiplier</label>
                        <input type="number" step="0.01" name="night_ot_multiplier" class="form-control" value="{{ old('night_ot_multiplier', $rule->night_ot_multiplier) }}">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Max OT Per Day (Minutes)</label>
                        <input type="number" name="max_ot_per_day" class="form-control" value="{{ old('max_ot_per_day', $rule->max_ot_per_day) }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Max OT Per Month (Minutes)</label>
                        <input type="number" name="max_ot_per_month" class="form-control" value="{{ old('max_ot_per_month', $rule->max_ot_per_month) }}">
                    </div>
                </div>

                <div class="row mt-3">
                    <div class="col-md-2 form-group">
                        <label><input type="checkbox" name="ot_enabled" value="1" {{ old('ot_enabled', $rule->ot_enabled) ? 'checked' : '' }}> OT Enabled</label>
                    </div>
                    <div class="col-md-2 form-group">
                        <label><input type="checkbox" name="requires_approval" value="1" {{ old('requires_approval', $rule->requires_approval) ? 'checked' : '' }}> Requires Approval</label>
                    </div>
                    <div class="col-md-2 form-group">
                        <label><input type="checkbox" name="auto_approve" value="1" {{ old('auto_approve', $rule->auto_approve) ? 'checked' : '' }}> Auto Approve</label>
                    </div>
                    <div class="col-md-3 form-group">
                        <label><input type="checkbox" name="include_in_payroll" value="1" {{ old('include_in_payroll', $rule->include_in_payroll) ? 'checked' : '' }}> Include In Payroll</label>
                    </div>
                    <div class="col-md-2 form-group">
                        <label><input type="checkbox" name="status" value="1" {{ old('status', $rule->status) ? 'checked' : '' }}> Active Status</label>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Effective From</label>
                        <input type="date" name="effective_from" class="form-control" value="{{ old('effective_from', $rule->effective_from ? $rule->effective_from->format('Y-m-d') : '') }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Effective To</label>
                        <input type="date" name="effective_to" class="form-control" value="{{ old('effective_to', $rule->effective_to ? $rule->effective_to->format('Y-m-d') : '') }}">
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-success">Update</button>
                    <a href="{{ route('attendance_policy_ot_rules.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
