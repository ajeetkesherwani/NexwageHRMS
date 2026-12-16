<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class AuthController extends Controller
{
    /**
     * Employee Login API
     */
    public function login(Request $request)
    {
        // 1. Validation
        $validator = Validator::make($request->all(), [
            'username' => 'required|exists:users,username',
            'password' => 'required|string',
            'fcm_token' => 'nullable|string|max:1024',
            'device_id' => 'nullable|string|max:191',
            'device_model' => 'nullable|string|max:191',
            'device_modal' => 'nullable|string|max:191',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'data' => $validator->errors()
            ], 422);
        }

        // 2. Fetch User and Validate Password
        $user = User::where('username', $request->username)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid username or password',
                'data' => null
            ], 401);
        }

        // 3. Optional: Check if user is active
        if (!$user->is_active) {
            return response()->json([
                'status' => false,
                'message' => 'Your account is inactive. Please contact HR.',
                'data' => null
            ], 401);
        }

        // 4. Update login timestamps and device/FCM info
        $user->last_login_date = Carbon::now()->toDateTimeString();
        $user->last_login_ip = $request->ip();
        if ($request->filled('fcm_token')) {
            $user->fcm_token = $request->input('fcm_token');
        }
        if ($request->filled('device_id')) {
            $user->device_id = $request->input('device_id');
        }
        $deviceModel = $request->input('device_model') ?? $request->input('device_modal');
        if (!empty($deviceModel)) {
            $user->device_model = $deviceModel;
        }
        $user->save();

        // 5. Generate API Token (Sanctum)
        $token = $user->createToken('EmployeeToken')->plainTextToken;

        // 6. Fetch employee details with company
        $employee = Employee::with('company')->find($user->id);
        $company = $employee?->company;

        return response()->json([
            'status' => true,
            'message' => 'Login successful',
            'data' => [
                'token' => $token,
                'employee' => [
                    'id' => $user->id,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'full_name' => $employee ? $employee->full_name : ($user->first_name . ' ' . $user->last_name),
                    'email' => $user->email,
                    'username' => $user->username,
                    'profile_photo' => $user->profile_photo,
                ],
                'company' => $company ? [
                    'id' => $company->id,
                    'company_name' => $company->company_name,
                    'trading_name' => $company->trading_name,
                    'email' => $company->email,
                    'contact_no' => $company->contact_no,
                    'website' => $company->website,
                    'company_logo' => $company->company_logo,
                    'office_latitude' => $company->office_latitude ? (float) $company->office_latitude : null,
                    'office_longitude' => $company->office_longitude ? (float) $company->office_longitude : null,
                    'attendance_radius' => $company->attendance_radius,
                    'allow_outside_location' => (bool) $company->allow_outside_location,
                    'allow_work_on_leave' => (bool) $company->allow_work_on_leave,
                    'overtime_min_minutes' => $company->overtime_min_minutes,
                ] : null,
            ]
        ], 200);
    }

    /**
     * Logout (Revoke token)
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => true,
            'message' => 'Successfully logged out',
            'data' => null
        ], 200);
    }

    /**
     * Change Password API
     */
    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required',
            'new_password' => 'required|string|min:6|different:current_password',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors()
            ], 422);
        }

        $user = Auth::user();

        // Check current password
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Current password does not match',
                'data' => null
            ], 401);
        }

        // Update password
        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json([
            'status' => true,
            'message' => 'Password changed successfully',
            'data' => null
        ], 200);
    }
}
