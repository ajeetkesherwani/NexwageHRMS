<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Role;

class PermissionController extends Controller {

	public function set_permission(Request $request)
	{
		if (auth()->user()->can('set-permission'))
		{
			$id = $request['roleId'];
			try {
				$role = Role::findOrFail($id);
				$all_permissions = $request['checkedId'];
				if (!empty($all_permissions)) {
					$permissionIds = \Spatie\Permission\Models\Permission::whereIn('name', $all_permissions)
						->pluck('id')->toArray();
					$role->permissions()->sync($permissionIds);
				} else {
					$role->permissions()->sync([]);
				}
				app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
				return response()->json(['success' => __('Successfully saved the permission')]);
			} catch (\Exception $e) {
				return response()->json(['error' => $e->getMessage()], 404);
			}
		}
		return response()->json(['error' => __('You are not authorized')], 403);
	}

	public function rolePermission($id)
    {
		if (auth()->user()->can('set-permission')) {

            //Remove This Part Later
            // DB::table('permissions')
            // ->updateOrInsert(
            //     ['name' => 'report-pension'],
            //     ['guard_name' => 'web']
            // );
            // //Remove This Part Later

			try {
				$role = Role::findOrFail($id);
				$permissionCompanyId = $role->company_id ?: auth()->user()->company_id;
				return view('settings.roles.permission', compact('role', 'permissionCompanyId'));
			} catch (\Exception $e) {
				return response()->json(['error' => __('Role not found')], 404);
			}
		}
		return response()->json(['error' => __('You are not authorized')], 403);
	}

	public function permissionDetails($id)
	{
		try {
			$role = Role::findOrFail($id);
			$role_permissions = $role->permissions()->select('name')->get();
            //return response($role_permissions);

			$permissions = array();
			foreach ($role_permissions as $permission)
			{
				$permissions[] = $permission->name;
			}
			return json_encode($permissions);
		} catch (\Exception $e) {
			return json_encode(['error' => __('Role not found')]);
		}
	}
}
