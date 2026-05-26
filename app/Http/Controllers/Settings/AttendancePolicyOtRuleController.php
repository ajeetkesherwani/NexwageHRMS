<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AttendancePolicyOtRuleRequest;
use App\Models\AttendancePolicyOtRule;
use App\Models\AttendancePolicy;
use App\Models\company;

class AttendancePolicyOtRuleController extends Controller
{
    public function index()
    {
        $rules = AttendancePolicyOtRule::with('attendancePolicy')
            ->whereHas('attendancePolicy', function($q) {
                $q->where('company_id', $this->ownerUserId());
            })
            ->orderBy('id', 'desc')
            ->paginate(20);

        return view('settings.attendance_policy_ot_rules.index', compact('rules'));
    }

    public function create()
    {
        $policies = $this->scopedPolicies()->get();
        return view('settings.attendance_policy_ot_rules.create', compact('policies'));
    }

    public function store(AttendancePolicyOtRuleRequest $request)
    {
        $data = $request->validated();
        
        $data['ot_enabled'] = $request->has('ot_enabled');
        $data['requires_approval'] = $request->has('requires_approval');
        $data['auto_approve'] = $request->has('auto_approve');
        $data['include_in_payroll'] = $request->has('include_in_payroll');
        $data['status'] = $request->has('status');

        $data['created_by'] = auth()->id();
        
        AttendancePolicyOtRule::create($data);

        return redirect()->route('attendance_policy_ot_rules.index')->with('success', 'OT Rule created successfully.');
    }

    public function edit(AttendancePolicyOtRule $attendance_policy_ot_rule)
    {
        $this->authorizePolicyScope($attendance_policy_ot_rule->attendancePolicy);
        
        $policies = $this->scopedPolicies()->get();
        
        return view('settings.attendance_policy_ot_rules.edit', [
            'rule' => $attendance_policy_ot_rule,
            'policies' => $policies,
        ]);
    }

    public function update(AttendancePolicyOtRuleRequest $request, AttendancePolicyOtRule $attendance_policy_ot_rule)
    {
        $this->authorizePolicyScope($attendance_policy_ot_rule->attendancePolicy);
        
        $data = $request->validated();
        
        $data['ot_enabled'] = $request->has('ot_enabled');
        $data['requires_approval'] = $request->has('requires_approval');
        $data['auto_approve'] = $request->has('auto_approve');
        $data['include_in_payroll'] = $request->has('include_in_payroll');
        $data['status'] = $request->has('status');
        
        $data['updated_by'] = auth()->id();
        
        $attendance_policy_ot_rule->update($data);

        return redirect()->route('attendance_policy_ot_rules.index')->with('success', 'OT Rule updated successfully.');
    }

    public function destroy(AttendancePolicyOtRule $attendance_policy_ot_rule)
    {
        $this->authorizePolicyScope($attendance_policy_ot_rule->attendancePolicy);
        $attendance_policy_ot_rule->delete();

        return redirect()->route('attendance_policy_ot_rules.index')->with('success', 'OT Rule deleted successfully.');
    }

    protected function scopedPolicies()
    {
        return AttendancePolicy::where('company_id', $this->ownerUserId());
    }

    protected function ownerUserId(): int
    {
        $user = auth()->user();

        if ($user->company_id) {
            $branch = company::find($user->company_id);
            if ($branch?->user_id) {
                return (int) $branch->user_id;
            }
        }

        return (int) $user->id;
    }

    protected function authorizePolicyScope(AttendancePolicy $policy): void
    {
        abort_if((int) $policy->company_id !== $this->ownerUserId(), 403, __('You are not authorized'));
    }
}
