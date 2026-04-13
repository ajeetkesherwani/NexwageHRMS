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

        // Fetch employee details from the existing Employee model
        // Employee model and User model share the same 'id' for their relation.
        $employee = Employee::with([
            'department',
            'designation',
            'company',
            'status',
            'officeShift'
        ])->find($user->id);

        if (!$employee) {
            return response()->json([
                'status' => false,
                'message' => 'Employee details not found.',
                'data' => null
            ], 404);
        }

        // Fetch profile photo from users table where emp_id matches user id
        $userData = User::where('emp_id', $user->id)->first();
        $profile_photo = $userData ? $userData->profile_photo : null;

        if ($profile_photo) {
            $profile_photo = asset('uploads/profile_photos/' . $profile_photo);
        }

        // Return employee profile
        return response()->json([
            'status' => true,
            'message' => 'Profile fetched successfully',
            'data' => [
                'id' => $employee->id,
                'full_name' => $employee->full_name,
                'first_name' => $employee->first_name,
                'last_name' => $employee->last_name,
                'email' => $employee->email,
                'profile_photo' => $profile_photo,
                'staff_id' => $employee->staff_id,
                'phone' => $employee->contact_no,
                'gender' => $employee->gender,
                'date_of_birth' => $employee->getRawOriginal('date_of_birth'), // Get raw Y-m-d if needed, else formatted is fine.
                'address' => $employee->address,
                'date_of_birth_formatted' => $employee->date_of_birth,
                'marital_status' => $employee->marital_status,
                'blood_grp' => $employee->blood_grp,
                'skype_id' => $employee->skype_id,
                'fb_id' => $employee->fb_id,
                'twitter_id' => $employee->twitter_id,
                'linkedIn_id' => $employee->linkedIn_id,
                'whatsapp_id' => $employee->whatsapp_id,
                'department' => $employee->department ? [
                    'id' => $employee->department->id,
                    'department_name' => $employee->department->department_name, // verify column name in migration
                ] : null,
                'designation' => $employee->designation ? [
                    'id' => $employee->designation->id,
                    'designation_name' => $employee->designation->designation_name, // verify column name in migration
                ] : null,
                'company' => $employee->company ? [
                    'id' => $employee->company->id,
                    'company_name' => $employee->company->company_name, // verify column name in migration
                ] : null,
                'office_shift' => $employee->officeShift ? [
                    'id' => $employee->officeShift->id,
                    'shift_name' => $employee->officeShift->shift_name, // verify column name in migration
                ] : null,
                'location_id' => $employee->location_id,
                'is_active' => $employee->is_active,
                'joining_date' => $employee->joining_date,
            ]
        ], 200);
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
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $employee = Employee::find($user->id);

        if (!$employee) {
            return response()->json([
                'status' => false,
                'message' => 'Employee details not found.',
                'data' => null
            ], 404);
        }

        // $validator = Validator::make($request->all(), [
        //     'first_name' => 'nullable|string|max:191',
        //     'last_name' => 'nullable|string|max:191',
        //     'email' => 'nullable|email|unique:users,email,' . $user->id,
        //     'contact_no' => 'nullable|string|max:20',
        //     'date_of_birth' => 'nullable|date',
        //     'gender' => 'nullable|string|in:male,female,other,Male,Female,Other',
        //     'address' => 'nullable|string|max:255',
        //     'city' => 'nullable|string|max:100',
        //     'state' => 'nullable|string|max:100',
        //     'country' => 'nullable|string|max:100',
        //     'zip_code' => 'nullable|string|max:20',
        //     'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        // ]);

        // if ($validator->fails()) {
        //     return response()->json([
        //         'status' => false,
        //         'message' => 'Validation error',
        //         'data' => $validator->errors()
        //     ], 422);
        // }

        DB::beginTransaction();
        try {
            // Update fields in Employee model
            $employee->update($request->only([
                'first_name',
                'last_name',
                'email',
                'contact_no',
                'date_of_birth',
                'gender',
                'address',
                'city',
                'state',
                'country',
                'zip_code',
                'blood_grp',
                'marital_status',
                'fb_id',
                'twitter_id',
                'linkedIn_id',
                'whatsapp_id',
                'skype_id',
            ]));

            // If email changed, update User model email too (primary login)
            if ($request->has('email')) {
                User::whereId($user->id)->update(['email' => $request->email]);
            }

            // Handle profile photo upload
            if ($request->hasFile('profile_photo')) {
                $validator = Validator::make($request->all(), [
                    'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
                ]);

                if ($validator->fails()) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Validation error',
                        'data' => $validator->errors()
                    ], 422);
                }
                $photo = $request->file('profile_photo');
                $photoName = 'profile_' . $user->id . '_' . time() . '.' . $photo->getClientOriginalExtension();
                $photo->move(public_path('uploads/profile_photos'), $photoName);

                // Update the user record where emp_id matches token user id
                User::where('emp_id', $user->id)->update(['profile_photo' => $photoName]);
            }

            DB::commit();

            // Fetch current profile photo
            $userData = User::where('emp_id', $user->id)->first();
            $profile_photo = $userData ? $userData->profile_photo : null;
            if ($profile_photo) {
                $profile_photo = asset('uploads/profile_photos/' . $profile_photo);
            }

            return response()->json([
                'status' => true,
                'message' => 'Profile updated successfully',
                'data' => array_merge($employee->fresh()->toArray(), [
                    'profile_photo' => $profile_photo
                ])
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
