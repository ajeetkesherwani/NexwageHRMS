<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AttendancePenaltyRuleRequest;
use App\Models\AttendancePenaltyRule;
use App\Models\AttendancePolicy;

class AttendancePenaltyRuleController extends Controller
{
    public function index()
    {
        $rules = AttendancePenaltyRule::with('attendancePolicy')->orderBy('id', 'desc')->paginate(20);
        $policies = AttendancePolicy::pluck('policy_name', 'id');
        return view('settings.attendance_penalty_rules.index', compact('rules', 'policies'));
    }

    public function create()
    {
        $policies = AttendancePolicy::pluck('policy_name', 'id');
        return view('settings.attendance_penalty_rules.create', compact('policies'));
    }

    public function store(AttendancePenaltyRuleRequest $request)
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        AttendancePenaltyRule::create($data);
        return redirect()->route('attendance_penalty_rules.index')->with('success', 'Penalty rule created.');
    }

    public function edit(AttendancePenaltyRule $attendance_penalty_rule)
    {
        $policies = AttendancePolicy::pluck('policy_name', 'id');
        return view('settings.attendance_penalty_rules.edit', ['rule' => $attendance_penalty_rule, 'policies' => $policies]);
    }

    public function update(AttendancePenaltyRuleRequest $request, AttendancePenaltyRule $attendance_penalty_rule)
    {
        $data = $request->validated();
        $data['updated_by'] = auth()->id();
        $attendance_penalty_rule->update($data);
        return redirect()->route('attendance_penalty_rules.index')->with('success', 'Penalty rule updated.');
    }

    public function destroy(AttendancePenaltyRule $attendance_penalty_rule)
    {
        $attendance_penalty_rule->delete();
        return redirect()->route('attendance_penalty_rules.index')->with('success', 'Penalty rule deleted.');
    }
}
