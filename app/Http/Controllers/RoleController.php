<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Role;
use App\Models\Company as Company;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{

	public function __construct()
	{
		$this->middleware(['auth']);
	}

	public function index()
	{
		if (auth()->user()->can('view-role')) {
			$logged_user = auth()->user();

			if ($logged_user->company_id) {
				$companies = Company::accessibleFor($logged_user)->get(['id', 'company_name']);
				$ids = Company::accessibleIds($logged_user);
				if ($logged_user->userType === 'company') {
					$ids[] = $logged_user->company_id;
				}
				$roles = Role::with('company:id,company_name')->whereIn('company_id', array_unique($ids))->latest()->get(); // Fetch roles by company_id
			} else {
				$companies = Company::where('user_id', $logged_user->id)->get(['id', 'company_name']);
				$roles = Role::with('company:id,company_name')->where('user_id', $logged_user->id)->latest()->get(); // Fetch roles by user_id
			}

			if (request()->ajax()) {
				return datatables()->of($roles)
					->setRowId(function ($role) {
						return $role->id;
					})
					->addColumn('name', function ($data) {
						return ucfirst($data->name);
					})
					->addColumn('company_name', function ($data) {
						return $data->company->company_name ?? __('N/A'); // Display company name or N/A if not available
					})
					->editColumn('created_at', function ($data) {
						return $data->created_at ? $data->created_at->format('d-M-Y, h:i A') : '-';
					})
					->addColumn('action', function ($data) {
						// Hide all actions for role with ID = 11
						if ($data->id == 11 || $data->id == 1 || $data->id == 2) {
							return '';
						}

						$button = '';

						// Admin role - allow permission management but not edit/delete
						if ($data->name == 'admin' && auth()->user()->can('set-permission')) {
							$button = '<a class="show btn btn-primary btn-sm mr-1" href="' . route('rolePermission', $data->id) . '">' . trans('file.Permission') . '</a>';
						}
						// Employee and custom roles - allow full management
						else if ($data->name != 'client') {
							if (auth()->user()->can('set-permission')) {
								$button = '<a class="show btn btn-primary btn-sm mr-1" href="' . route('rolePermission', $data->id) . '">' . trans('file.Permission') . '</a>';
							}
							if (auth()->user()->can('edit-role')) {
								$button .= '<button type="button" name="edit" id="' . $data->id . '" class="edit btn btn-primary btn-sm mr-1"><i class="dripicons-pencil"></i></button>';
							}
							if (auth()->user()->can('delete-role')) {
								$button .= '<button type="button" name="delete" id="' . $data->id . '" class="delete btn btn-danger btn-sm"><i class="dripicons-trash"></i></button>';
							}
						}

						return $button;
					})
					->rawColumns(['action'])
					->make(true);
			}

			return view('settings.roles.index', compact('companies'));

		}

		return abort(403, __('You are not authorized'));
	}


	public function store(Request $request)
	{
		if (auth()->user()->can('store-role')) {

			$validator = Validator::make(
				$request->only('name', 'description', 'is_active', 'company_id'),
				[
					'name' => [
						'required',
						Rule::unique('roles')->where(function ($query) use ($request) {
							return $query->where('company_id', $request->company_id);
						})
					],
					'description' => 'nullable|max:1000',
					'company_id' => 'required|exists:companies,id',
				],
				[
					'name.unique' => __('role name already exist'),
				]
			);


			if ($validator->fails()) {
				return response()->json(['errors' => $validator->errors()->all()]);
			}

			$company = Company::findOrFail($request->company_id); // Fetch company data

			$data = [];
			$data['name'] = $request->name;
			$data['description'] = $request->description;
			$data['is_active'] = $request->is_active;
			$data['user_id'] = $company->user_id; // Get user_id from company
			$data['company_id'] = $company->id; // Get company_id from company
			$data['guard_name'] = 'web_' . $company->id;

			Role::create($data);

			return response()->json(['success' => __('Data Added successfully.')]);
		}

		return response()->json(['success' => __('You are not authorized')]);
	}


	public function edit($id)
	{

		if (request()->ajax()) {
			$data = Role::findOrFail($id);

			return response()->json(['data' => $data]);
		}
	}

	public function update(Request $request, $id)
	{

		$logged_user = auth()->user();

		if ($logged_user->can('edit-role')) {
			$id = $request->hidden_id;

			$validator = Validator::make(
				$request->only('name', 'description', 'is_active', 'company_id'),
				[
					'name' => [
						'required',
						Rule::unique('roles')->ignore($id)->where(function ($query) use ($request) {
							return $query->where('company_id', $request->company_id);
						})
					],
					'description' => 'nullable|max:1000',
					'company_id' => 'required|exists:companies,id',
				],
				[
					'name.unique' => __('role name already exist'),
				]
			);


			if ($validator->fails()) {
				return response()->json(['errors' => $validator->errors()->all()]);
			}

			$company = Company::findOrFail($request->company_id); // Fetch company data

			$data = [];
			$data['name'] = $request->name;
			$data['description'] = $request->description;
			$data['is_active'] = $request->is_active;
			$data['user_id'] = $company->user_id; // Get user_id from company
			$data['company_id'] = $company->id; // Get company_id from company
			$data['guard_name'] = 'web_' . $company->id;

			if (Role::whereId($id)->update($data)) {
				return response()->json(['success' => __('Data is successfully updated')]);
			} else {
				return response()->json(['errors' => trans('Error')]);
			}
		}

		return response()->json(['success' => __('You are not authorized')]);
	}

	public function destroy($id)
	{
		$logged_user = auth()->user();

		if ($logged_user->can('delete-role')) {
			Role::whereId($id)->delete();
			return response()->json(['success' => __('Data is successfully deleted')]);
		}

		return response()->json(['success' => __('You are not authorized')]);
	}
}
