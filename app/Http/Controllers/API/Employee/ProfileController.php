<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

class ProfileController extends Controller
{
    /**
     * Get Logged-in Employee Profile
     */
    public function profile(Request $request)
    {
        $user = $request->user();

        // Employee and User share the same id (same as web panel and other API controllers).
        $employee = $this->employeeFor($user);

        if (!$employee) {
            return response()->json([
                'status' => false,
                'message' => 'Employee details not found.',
                'data' => null
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Profile fetched successfully',
            'data' => $this->profileData($employee, $user),
        ], 200);
    }

    protected function employeeFor($user): ?Employee
    {
        return Employee::with([
            'department',
            'designation',
            'company',
            'status',
            'officeShift'
        ])->find($user->emp_id ?: $user->id);
    }

    /**
     * Profile photo is stored on the logged-in user's own row (users.emp_id is not filled by the web panel).
     */
    protected function profilePhotoUrl($user): ?string
    {
        $photo = User::whereKey($user->id)->value('profile_photo');
        if (!$photo && $user->emp_id) {
            $photo = User::where('emp_id', $user->emp_id)->value('profile_photo');
        }

        return $photo ? asset('uploads/profile_photos/' . $photo) : null;
    }

    protected function profileData(Employee $employee, $user): array
    {
        return [
            'id' => $employee->id,
            'full_name' => $employee->full_name,
            'first_name' => $employee->first_name,
            'last_name' => $employee->last_name,
            'email' => $employee->email,
            'profile_photo' => $this->profilePhotoUrl($user),
            'staff_id' => $employee->staff_id,
            'phone' => $employee->contact_no,
            'contact_no' => $employee->contact_no,
            'gender' => $employee->gender,
            'date_of_birth' => $employee->getRawOriginal('date_of_birth'),
            'date_of_birth_formatted' => $employee->getRawOriginal('date_of_birth') ? $employee->date_of_birth : null,
            'address' => $employee->address,
            'city' => $employee->city,
            'state' => $employee->state,
            'country' => $employee->country,
            'zip_code' => $employee->zip_code,
            'marital_status' => $employee->marital_status,
            'blood_grp' => $employee->blood_grp,
            'skype_id' => $employee->skype_id,
            'fb_id' => $employee->fb_id,
            'twitter_id' => $employee->twitter_id,
            'linkedIn_id' => $employee->linkedIn_id,
            'whatsapp_id' => $employee->whatsapp_id,
            'department' => $employee->department ? [
                'id' => $employee->department->id,
                'department_name' => $employee->department->department_name,
            ] : null,
            'designation' => $employee->designation ? [
                'id' => $employee->designation->id,
                'designation_name' => $employee->designation->designation_name,
            ] : null,
            'company' => $employee->company ? [
                'id' => $employee->company->id,
                'company_name' => $employee->company->company_name,
            ] : null,
            'office_shift' => $employee->officeShift ? [
                'id' => $employee->officeShift->id,
                'shift_name' => $employee->officeShift->shift_name,
            ] : null,
            'location_id' => $employee->location_id,
            'is_active' => $employee->is_active,
            'joining_date' => $employee->joining_date,
        ];
    }

    /**
     * Delete Logged-in Employee Account
     */
    public function deleteAccount(Request $request)
    {
        $user = $request->user();

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            // Revoke all tokens
            $user->tokens()->delete();

            // Delete Employee Record
            Employee::whereId($user->id)->delete();

            // Delete User Record
            // $file_path = public_path('uploads/profile_photos/'.$user->profile_photo);
            // if ($user->profile_photo && file_exists($file_path)) {
            //     unlink($file_path);
            // }
            \App\Models\User::whereId($user->id)->delete();

            \Illuminate\Support\Facades\DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Account successfully deleted.',
                'data' => null
            ], 200);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollback();

            return response()->json([
                'status' => false,
                'message' => 'Failed to delete account.',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update Logged-in Employee Profile
     *
     * Note for the app: send as POST (multipart/form-data when uploading a photo).
     * PHP does not read multipart bodies on PUT/PATCH; if PUT is needed, POST with _method=PUT.
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $employee = Employee::find($user->emp_id ?: $user->id);

        if (!$employee) {
            return response()->json([
                'status' => false,
                'message' => 'Employee details not found.',
                'data' => null
            ], 404);
        }

        // Accept the same keys the GET profile API returns, plus common app spellings.
        $aliases = [
            'phone' => 'contact_no',
            'mobile' => 'contact_no',
            'dob' => 'date_of_birth',
            'blood_group' => 'blood_grp',
            'linkedin_id' => 'linkedIn_id',
            'zipcode' => 'zip_code',
            'zip' => 'zip_code',
            'pincode' => 'zip_code',
        ];
        foreach ($aliases as $alias => $field) {
            if ($request->has($alias) && !$request->filled($field)) {
                $request->merge([$field => $request->input($alias)]);
            }
        }

        $validator = Validator::make($request->all(), [
            'first_name' => 'nullable|string|max:191',
            'last_name' => 'nullable|string|max:191',
            'email' => 'nullable|email|max:191|unique:users,email,' . $user->id . '|unique:employees,email,' . $employee->id,
            'contact_no' => 'nullable|max:20',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|string|in:male,female,other,Male,Female,Other',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'zip_code' => 'nullable|max:20',
            'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'data' => $validator->errors()
            ], 422);
        }

        // Core fields are never blanked by an empty value from the app.
        $coreFields = ['first_name', 'last_name', 'email', 'contact_no', 'date_of_birth', 'gender'];
        $optionalFields = [
            'address', 'city', 'state', 'country', 'zip_code', 'blood_grp', 'marital_status',
            'fb_id', 'twitter_id', 'linkedIn_id', 'whatsapp_id', 'skype_id',
        ];

        $data = [];
        foreach ($coreFields as $field) {
            if ($request->filled($field)) {
                $data[$field] = is_string($request->input($field)) ? trim($request->input($field)) : $request->input($field);
            }
        }
        foreach ($optionalFields as $field) {
            if ($request->has($field)) {
                $data[$field] = $request->input($field);
            }
        }
        if (isset($data['email'])) {
            $data['email'] = strtolower($data['email']);
        }
        if (isset($data['gender'])) {
            $data['gender'] = ucfirst(strtolower($data['gender']));
        }

        DB::beginTransaction();
        try {
            if ($data) {
                $employee->update($data);
            }

            // Keep the login user row in sync (same as web profile update).
            $userData = array_intersect_key($data, array_flip(['first_name', 'last_name', 'email', 'contact_no']));

            if ($request->hasFile('profile_photo')) {
                $photo = $request->file('profile_photo');
                $photoName = 'profile_' . $user->id . '_' . time() . '.' . $photo->getClientOriginalExtension();
                $photo->move(public_path('uploads/profile_photos'), $photoName);
                $userData['profile_photo'] = $photoName;
            }

            if ($userData) {
                User::whereKey($user->id)->update($userData);
            }

            DB::commit();

            $employee = $this->employeeFor($user);

            return response()->json([
                'status' => true,
                'message' => 'Profile updated successfully',
                'data' => $this->profileData($employee, $user),
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => false,
                'message' => 'Failed to update profile.',
                'data' => $e->getMessage()
            ], 500);
        }
    }
}
