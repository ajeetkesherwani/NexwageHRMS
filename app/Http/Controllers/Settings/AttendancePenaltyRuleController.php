<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AttendancePenaltyRuleRequest;
use App\Models\AttendancePenaltyRule;
use App\Models\AttendancePolicy;
use App\Models\Company;
use App\Models\LeaveType;
use Illuminate\Http\Request;

class AttendancePenaltyRuleController extends Controller
{
    public function index(Request $request)
    {
        $selectedPolicyId = (int) $request->query('policy');
        $rules = AttendancePenaltyRule::with(['attendancePolicy', 'leaveType'])
            ->whereIn('attendance_policy_id', $this->policyIds())
            ->when($selectedPolicyId, fn ($query) => $query->where('attendance_policy_id', $selectedPolicyId))
            ->orderBy('id', 'desc')
            ->paginate(20);
        $policies = $this->policiesForSelect();
        $leaveTypes = $this->leaveTypes();

        return view('settings.attendance_penalty_rules.index', compact('rules', 'policies', 'leaveTypes', 'selectedPolicyId'));
    }

    public function create()
    {
        $policies = $this->policiesForSelect();
        $leaveTypes = $this->leaveTypes();

        return view('settings.attendance_penalty_rules.create', compact('policies', 'leaveTypes'));
    }

    public function store(AttendancePenaltyRuleRequest $request)
    {
        $data = $request->validated();
        $this->authorizePolicyId((int) $data['attendance_policy_id']);
        $data['created_by'] = auth()->id();
        AttendancePenaltyRule::create($data);

        return redirect()->route('attendance_penalty_rules.index')->with('success', 'Penalty rule created.');
    }

    public function edit(AttendancePenaltyRule $attendance_penalty_rule)
    {
        $this->authorizePolicyId((int) $attendance_penalty_rule->attendance_policy_id);
        $policies = $this->policiesForSelect();
        $leaveTypes = $this->leaveTypes();

        return view('settings.attendance_penalty_rules.edit', [
            'rule' => $attendance_penalty_rule,
            'policies' => $policies,
            'leaveTypes' => $leaveTypes,
        ]);
    }

    public function update(AttendancePenaltyRuleRequest $request, AttendancePenaltyRule $attendance_penalty_rule)
    {
        $this->authorizePolicyId((int) $attendance_penalty_rule->attendance_policy_id);
        $data = $request->validated();
        $this->authorizePolicyId((int) $data['attendance_policy_id']);
        $data['updated_by'] = auth()->id();
        $attendance_penalty_rule->update($data);

        return redirect()->route('attendance_penalty_rules.index')->with('success', 'Penalty rule updated.');
    }

    public function destroy(AttendancePenaltyRule $attendance_penalty_rule)
    {
        $this->authorizePolicyId((int) $attendance_penalty_rule->attendance_policy_id);
        $attendance_penalty_rule->delete();

        return redirect()->route('attendance_penalty_rules.index')->with('success', 'Penalty rule deleted.');
    }

    protected function policiesForSelect()
    {
        return AttendancePolicy::where('company_id', $this->ownerUserId())
            ->orderBy('policy_name')
            ->pluck('policy_name', 'id');
    }

    protected function policyIds(): array
    {
        return AttendancePolicy::where('company_id', $this->ownerUserId())->pluck('id')->all();
    }

    protected function ownerUserId(): int
    {
        $user = auth()->user();

        if ($user->company_id) {
            $branch = Company::find($user->company_id);
            if ($branch?->user_id) {
                return (int) $branch->user_id;
            }
        }

        return (int) $user->id;
    }

    protected function branchCompanyIds(): array
    {
        return Company::where('user_id', $this->ownerUserId())->pluck('id')->all();
    }

    protected function leaveTypes()
    {
        return LeaveType::whereIn('company_id', $this->branchCompanyIds())
            ->orderBy('leave_type')
            ->get(['id', 'leave_type']);
    }

    protected function authorizePolicyId(int $policyId): void
    {
        abort_unless(in_array($policyId, $this->policyIds(), true), 403, __('You are not authorized'));
    }
}
