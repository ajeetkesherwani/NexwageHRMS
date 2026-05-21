<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AttendancePolicyRequest;
use App\Models\AttendancePolicy;
use App\Models\company;
use App\Models\LeaveType;

class AttendancePolicyController extends Controller
{
    public function index()
    {
        $policies = $this->scopedPolicies()
            ->with(['penaltyRules' => fn ($query) => $query->where('status', 1)->orderBy('event_type')->orderBy('threshold')])
            ->orderBy('id', 'desc')
            ->paginate(20);
        $branches = $this->branchCompanies();
        $leaveTypes = $this->leaveTypes();

        return view('settings.attendance_policies.index', compact('policies', 'branches', 'leaveTypes'));
    }

    public function create()
    {
        $branches = $this->branchCompanies();
        $leaveTypes = $this->leaveTypes();

        return view('settings.attendance_policies.create', compact('branches', 'leaveTypes'));
    }

    public function store(AttendancePolicyRequest $request)
    {
        $data = $request->validated();
        $data['company_id'] = $this->ownerUserId();
        $data['branch_id'] = $this->branchUserId($data['branch_id'] ?? null);
        $data['created_by'] = auth()->id();
        // dd($data);
        AttendancePolicy::create($data);

        return redirect()->route('attendance_policies.index')->with('success', 'Attendance policy created.');
    }

    public function edit(AttendancePolicy $attendance_policy)
    {
        $this->authorizePolicyScope($attendance_policy);

        return view('settings.attendance_policies.edit', [
            'policy' => $attendance_policy,
            'branches' => $this->branchCompanies(),
            'leaveTypes' => $this->leaveTypes(),
        ]);
    }

    public function update(AttendancePolicyRequest $request, AttendancePolicy $attendance_policy)
    {
        $this->authorizePolicyScope($attendance_policy);
        $data = $request->validated();
        $data['company_id'] = $this->ownerUserId();
        $data['branch_id'] = $this->branchUserId($data['branch_id'] ?? null);
        $data['updated_by'] = auth()->id();
        $attendance_policy->update($data);

        return redirect()->route('attendance_policies.index')->with('success', 'Attendance policy updated.');
    }

    public function destroy(AttendancePolicy $attendance_policy)
    {
        $this->authorizePolicyScope($attendance_policy);
        $attendance_policy->delete();

        return redirect()->route('attendance_policies.index')->with('success', 'Attendance policy deleted.');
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

    protected function branchCompanies()
    {
        $user = auth()->user();

        if ($user->role_users_id == 11 && $user->company_id) {
            return company::where('id', $user->company_id)
                ->select('id', 'user_id', 'company_name')
                ->orderBy('company_name')
                ->get();
        }

        return company::where('user_id', $this->ownerUserId())
            ->select('id', 'user_id', 'company_name')
            ->orderBy('company_name')
            ->get();
    }

    protected function branchUserId($branchCompanyId): ?int
    {
        if (! $branchCompanyId) {
            return null;
        }

        $branch = $this->branchCompanies()->firstWhere('id', (int) $branchCompanyId);

        return $branch?->user_id ? (int) $branch->user_id : null;
    }

    protected function leaveTypes()
    {
        return LeaveType::whereIn('company_id', $this->branchCompanies()->pluck('id'))
            ->orderBy('leave_type')
            ->get(['id', 'leave_type']);
    }

    protected function authorizePolicyScope(AttendancePolicy $policy): void
    {
        abort_if((int) $policy->company_id !== $this->ownerUserId(), 403, __('You are not authorized'));
    }
}
