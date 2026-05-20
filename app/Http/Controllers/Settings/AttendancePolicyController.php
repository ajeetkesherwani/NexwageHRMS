<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AttendancePolicyRequest;
use App\Models\AttendancePolicy;
use App\Models\Company as company;
use Illuminate\Http\Request;

class AttendancePolicyController extends Controller
{
    public function index()
    {
        $policies = AttendancePolicy::orderBy('id', 'desc')->paginate(20);
        $branches = [];
        $leaveTypes = [];
        return view('settings.attendance_policies.index', compact('policies', 'branches', 'leaveTypes'));
    }

    public function create()
    {
        $branches = [];
        $leaveTypes = [];

        $logged_user =  auth()->user();

		if ($logged_user->role_users_id == 11) {
			$branches = company::where('id', $logged_user->company_id)->select('id', 'company_name')->get();
		} else {
			$branches = company::where('user_id', $logged_user->id)->select('id', 'company_name')->get();
		}


        return view('settings.attendance_policies.create', compact('branches', 'leaveTypes'));
    }

    public function store(AttendancePolicyRequest $request)
    {
        $logged_user =  auth()->user();
        $data = $request->validated();
        $data['company_id'] = $logged_user->id;
        $data['created_by'] = auth()->id();
        dd($data);
        AttendancePolicy::create($data);
        return redirect()->route('attendance_policies.index')->with('success', 'Attendance policy created.');
    }

    public function edit(AttendancePolicy $attendance_policy)
    {
        return view('settings.attendance_policies.edit', ['policy' => $attendance_policy]);
    }

    public function update(AttendancePolicyRequest $request, AttendancePolicy $attendance_policy)
    {
        $data = $request->validated();
        $data['updated_by'] = auth()->id();
        $attendance_policy->update($data);
        return redirect()->route('attendance_policies.index')->with('success', 'Attendance policy updated.');
    }

    public function destroy(AttendancePolicy $attendance_policy)
    {
        $attendance_policy->delete();
        return redirect()->route('attendance_policies.index')->with('success', 'Attendance policy deleted.');
    }
}
