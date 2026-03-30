<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
                'staff_id' => $employee->staff_id,
                'phone' => $employee->contact_no,
                'gender' => $employee->gender,
                'date_of_birth' => $employee->getRawOriginal('date_of_birth'), // Get raw Y-m-d if needed, else formatted is fine.
                'date_of_birth_formatted' => $employee->date_of_birth,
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

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'first_name' => 'nullable|string|max:191',
            'last_name' => 'nullable|string|max:191',
            'email' => 'nullable|email|unique:users,email,' . $user->id,
            'contact_no' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|string|in:male,female,other,Male,Female,Other',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'zip_code' => 'nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'data' => $validator->errors()
            ], 422);
        }

        \Illuminate\Support\Facades\DB::beginTransaction();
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
                'zip_code'
            ]));

            // If email changed, update User model email too (primary login)
            if ($request->has('email')) {
                \App\Models\User::whereId($user->id)->update(['email' => $request->email]);
            }

            \Illuminate\Support\Facades\DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Profile updated successfully',
                'data' => $employee->fresh()
            ], 200);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollback();

            return response()->json([
                'status' => false,
                'message' => 'Failed to update profile.',
                'data' => $e->getMessage()
            ], 500);
        }
    }
}
