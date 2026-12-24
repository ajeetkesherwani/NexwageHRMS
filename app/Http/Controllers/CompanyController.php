<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\location;
use App\Models\Role;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class CompanyController extends Controller
{


	public function index()
	{
		$logged_user = auth()->user();
		$locations = location::where('user_id', $logged_user->id)->get();
		if (request()->ajax()) {
			return datatables()->of(Company::with('Location.Country')->where('user_id', $logged_user->id)->latest()->get())
				->setRowId(function ($company) {
					return $company->id;
				})
				->addColumn('city', function ($row) {
					return $row->Location->city ?? "";
				})
				->addColumn('country', function ($row) {
					return $row->Location->Country->name ?? "";
				})
				->addColumn('attendance_radius', function ($row) {
					return $row->attendance_radius ?? "";
				})
				->addColumn('status', function ($row) {
					$checked = ($row->is_active ?? 1) ? 'checked' : '';
					$statusText = ($row->is_active ?? 1) ? '<span class="badge badge-success">' . __('Active') . '</span>' : '<span class="badge badge-danger">' . __('Inactive') . '</span>';
					return '<div class="d-flex align-items-center">
						<label class="switch mr-2 mb-0">
							<input type="checkbox" class="toggle-company-status" data-id="' . $row->id . '" ' . $checked . '>
							<span class="slider round"></span>
						</label>
						' . $statusText . '
					</div>';
				})
				->addColumn('action', function ($data) {
					$button = '<button type="button" name="show" id="' . $data->id . '" class="show_new btn btn-success btn-sm"><i class="dripicons-preview"></i></button>';
					$button .= '&nbsp;&nbsp;';
					if (auth()->user()->can('update-branch-leave-rules')) {
						$button .= '<a href="' . route('company.branch-joining-rules.index', $data->id) . '" class="btn btn-info btn-sm"><i class="dripicons-view-list"></i></a>';
						$button .= '&nbsp;&nbsp;';
					}
					if (auth()->user()->can('edit-company')) {
						$button .= '<button type="button" name="edit" id="' . $data->id . '" class="edit btn btn-primary btn-sm"><i class="dripicons-pencil"></i></button>';
						$button .= '&nbsp;&nbsp;';
					}
					if (auth()->user()->can('delete-company')) {
						$button .= '<button type="button" name="delete" id="' . $data->id . '" class="delete btn btn-danger btn-sm"><i class="dripicons-trash"></i></button>';
					}
					return $button;
				})
				->rawColumns(['action', 'attendance_radius', 'status'])
				->make(true);
		}

		$states = \App\Models\State::where('country_id', 99)->orderBy('name')->pluck('name');
		$permissionGroups = $this->groupedPermissions();
		return view('organization.company.index', compact('locations', 'states', 'permissionGroups'));
	}


	/**
	 * Store a newly created resource in storage.
	 *
	 * @param \Illuminate\Http\Request $request
	 * @return \Illuminate\Http\Response
	 */

	protected function normalizeComplianceInputs(Request $request): void
	{
		$normalized = [];
		foreach (['gstin', 'tan_number', 'pf_registration', 'esi_code'] as $field) {
			if ($request->has($field) && $request->input($field) !== null) {
				$normalized[$field] = strtoupper(trim((string) $request->input($field)));
			}
		}
		if (!empty($normalized)) {
			$request->merge($normalized);
		}
	}

	protected function complianceValidationRules(): array
	{
		return [
			'gstin' => ['required', 'string', 'size:15', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/'],
			'tan_number' => ['required', 'string', 'size:10', 'regex:/^[A-Z]{4}[0-9]{5}[A-Z]{1}$/'],
			'pf_registration' => ['required', 'string', 'regex:/^(?:[0-9]{12}|[A-Z]{2}[\/\-]?[A-Z0-9]{3}[\/\-]?[0-9]{7}(?:[\/\-]?[A-Z0-9]{1,5})?)$/'],
			'esi_code' => ['required', 'string', 'regex:/^(?:[0-9]{10}|[0-9]{17})$/'],
		];
	}

	protected function complianceValidationMessages(): array
	{
		return [
			'gstin.size' => __('GSTIN must be exactly 15 characters (e.g., 09AABCU9603R1ZM).'),
			'gstin.regex' => __('Invalid GSTIN format. Expected 15 chars: 2-digit state code + 10-char PAN + 1 entity code + Z + 1 check digit (e.g., 09AABCU9603R1ZM).'),
			'tan_number.size' => __('TAN must be exactly 10 characters (e.g., DELM12345L).'),
			'tan_number.regex' => __('Invalid TAN format. Expected 10 chars: 4 letters + 5 digits + 1 letter (e.g., DELM12345L).'),
			'pf_registration.regex' => __('Invalid PF (EPF) format. Expected 12-digit UAN (e.g., 100123456789) or Establishment ID (e.g., DLCPM0012345000).'),
			'esi_code.regex' => __('Invalid ESI (ESIC) format. Expected 10-digit IP Number (e.g., 3100123456) or 17-digit Employer Code.'),
		];
	}

	public function store(Request $request)
	{
		$logged_user = auth()->user();
		if ($logged_user->can('store-company')) {
			$this->normalizeComplianceInputs($request);
			$validator = Validator::make(
				$request->only(
					'username',
					'password',
					'company_name',
					'company_type',
					'trading_name',
					'registration_no',
					'contact_no',
					'email',
					'website',
					'location_id',
					'company_logo',
					// ✅ New Fields
					'gstin',
					'esi_code',
					'pf_registration',
					'tan_number',
					'attendance_radius',
					'is_active',
					'payroll_run_date'
				),
				[
					'username' => 'required|unique:companies',
					'password' => 'required|min:4',
					'company_name' => 'required',
					'company_type' => 'required',
					'contact_no' => 'required|numeric',
					'location_id' => 'required',
					'company_logo' => 'nullable|image|max:2048|mimes:jpeg,png,jpg,gif',

					// ✅ Compliance Validation
					...$this->complianceValidationRules(),
					'attendance_radius' => 'required|numeric',
					'is_active' => 'nullable|boolean',
					'payroll_run_date' => 'nullable|integer|between:1,31',
					'state' => 'nullable|string',
					'payroll_run_time' => 'nullable|string',
					'payroll_run_type' => 'nullable|in:current_month,next_month',
				],
				$this->complianceValidationMessages()
			);

			if ($validator->fails()) {
				return response()->json(['errors' => $validator->errors()->all()]);
			}

			$data = [];

			// Basic Info
			$data['user_id'] = $logged_user->id;
			$data['username'] = $request->username;
			$data['password'] = $request->password;
			$data['company_name'] = $request->company_name;
			$data['company_type'] = $request->company_type;
			$data['trading_name'] = $request->trading_name;
			$data['registration_no'] = $request->registration_no;
			$data['company_id'] = $logged_user->id;

			// Contact Info
			$data['contact_no'] = $request->contact_no;
			$data['email'] = $request->email;
			$data['website'] = $request->website;

			// Location
			$data['location_id'] = $request->location_id;

			// ✅ Compliance Fields
			$data['gstin'] = $request->gstin;
			$data['esi_code'] = $request->esi_code;
			$data['pf_registration'] = $request->pf_registration;
			$data['tan_number'] = $request->tan_number;

			// ✅ Operational Fields
			$data['attendance_radius'] = $request->attendance_radius ?? 0;
			$data['is_active'] = $request->is_active ?? 1;
			$data['payroll_run_date'] = $request->payroll_run_date;
			$data['state'] = $request->state;
			$data['payroll_run_time'] = $request->payroll_run_time;
			$data['payroll_run_type'] = $request->payroll_run_type ?? 'current_month';

			// File Upload
			$company_logo = $request->company_logo;

			if (isset($company_logo)) {
				if ($company_logo->isValid()) {
					$file_name = preg_replace('/\s+/', '', rand()) . '_' . time() . '.' . $company_logo->getClientOriginalExtension();
					$company_logo->storeAs('company_logo', $file_name);
					$data['company_logo'] = $file_name;
				}
			}

			$company = Company::create($data);

			$this->createUserForCompany($request, $company->id);

			return response()->json(['success' => __('Data Added successfully.')]);
		}

		return response()->json(['success' => __('You are not authorized')]);
	}


	/**
	 * Display the specified resource.
	 *
	 * @param int $id
	 * @return \Illuminate\Http\Response
	 */
	public function show($id)
	{
		if (request()->ajax()) {
			$data = Company::with('location.country')->findOrFail($id);

			return response()->json(['data' => $data]);
		}
	}

	/**
	 * Show the form for editing the specified resource.
	 *
	 * @param int $id
	 * @return \Illuminate\Http\Response
	 */
	public function edit($id)
	{

		if (request()->ajax()) {
			$data = Company::with('location')->findOrFail($id);
			$branchUser = User::where('company_id', $id)->where('role_users_id', 11)->first();
			$branchPermissions = $branchUser
				? $branchUser->getAllPermissions()->pluck('name')->unique()->values()->all()
				: [];

			return response()->json([
				'data' => $data,
				'branch_permissions' => $branchPermissions,
			]);
		}
	}

	/**
	 * Update the specified resource in storage.
	 *
	 * @param \Illuminate\Http\Request $request
	 * @param int $id
	 * @return \Illuminate\Http\Response
	 */
	public function update(Request $request)
	{
		$logged_user = auth()->user();

		if ($logged_user->can('edit-company')) {
			$id = $request->hidden_id;
			$this->normalizeComplianceInputs($request);

			$validator = Validator::make(
				$request->all(),
				[
					'username' => [
						'required',
						\Illuminate\Validation\Rule::unique('companies')->ignore($id),
					],
					'password' => 'nullable|min:4', // ✅ optional in update
					'company_name' => 'required',
					'company_type' => 'required',
					'contact_no' => 'required|numeric',
					'location_id' => 'required',
					'company_logo' => 'nullable|image|max:2048|mimes:jpeg,png,jpg,gif',
					...$this->complianceValidationRules(),
					'attendance_radius' => 'required|numeric',
					'is_active' => 'nullable|boolean',
					'payroll_run_date' => 'nullable|integer|between:1,31',
					'state' => 'nullable|string',
					'payroll_run_time' => 'nullable|string',
					'payroll_run_type' => 'nullable|in:current_month,next_month',
				],
				$this->complianceValidationMessages()
			);

			if ($validator->fails()) {
				return response()->json(['errors' => $validator->errors()->all()]);
			}

			$data = [];

			// Basic Info
			$data['username'] = $request->username;

			// ✅ Only update password if provided
			if ($request->filled('password')) {
				$data['password'] = $request->password; // ⚠️ hash if needed
			}

			$data['company_name'] = $request->company_name;
			$data['company_type'] = $request->company_type;
			$data['trading_name'] = $request->trading_name;
			$data['registration_no'] = $request->registration_no;

			// Contact Info
			$data['contact_no'] = $request->contact_no;
			$data['email'] = $request->email;
			$data['website'] = $request->website;

			// Location
			$data['location_id'] = $request->location_id;

			// ✅ Compliance Fields
			$data['gstin'] = $request->gstin;
			$data['esi_code'] = $request->esi_code;
			$data['pf_registration'] = $request->pf_registration;
			$data['tan_number'] = $request->tan_number;

			// ✅ Operational Fields
			$data['attendance_radius'] = $request->attendance_radius ?? 0;
			$data['is_active'] = $request->is_active ?? 1;
			$data['payroll_run_date'] = $request->payroll_run_date;
			$data['state'] = $request->state;
			$data['payroll_run_time'] = $request->payroll_run_time;
			$data['payroll_run_type'] = $request->payroll_run_type ?? 'current_month';

			// File Upload
			$company_logo = $request->company_logo;

			if (isset($company_logo)) {
				if ($company_logo->isValid()) {
					$file_name = preg_replace('/\s+/', '', rand()) . '_' . time() . '.' . $company_logo->getClientOriginalExtension();
					$company_logo->storeAs('company_logo', $file_name);
					$data['company_logo'] = $file_name;
				}
			}

			Company::whereId($id)->update($data);

			$this->syncUserAndPermissionsForCompany($request, (int) $id);

			return response()->json(['success' => __('Data is successfully updated')]);
		}

		return response()->json(['success' => __('You are not authorized')]);
	}


	public function destroy($id)
	{
		if (!env('USER_VERIFIED')) {
			return response()->json(['error' => 'This feature is disabled for demo!']);
		}

		$logged_user = auth()->user();

		if ($logged_user->can('delete-company')) {
			Company::whereId($id)->delete();
			return response()->json(['success' => __('Data is successfully deleted')]);

		}

		return response()->json(['success' => __('You are not authorized')]);

	}


	public function delete_by_selection(Request $request)
	{
		if (!env('USER_VERIFIED')) {
			return response()->json(['error' => 'This feature is disabled for demo!']);
		}
		$logged_user = auth()->user();

		if ($logged_user->can('delete-company')) {

			$company_id = $request['companyIdArray'];
			$company = Company::whereIntegerInRaw('id', $company_id);

			if ($company->delete()) {
				return response()->json(['success' => __('Multi Delete', ['key' => trans('file.Company')])]);
			} else {
				return response()->json(['error' => 'Error,selected users can not be deleted']);
			}
		}
		return response()->json(['success' => __('You are not authorized')]);
	}

	protected function createUserForCompany(Request $request, $company_id)
	{
		$user = new User();
		$user->first_name = $request->company_name;
		$user->last_name = '';
		$user->username = $request->username;
		$user->email = $request->email;
		$user->password = Hash::make($request->password);
		$user->contact_no = $request->contact_no;
		$user->is_active = $request->is_active ?? 1;
		$user->role_users_id = 11; // 11 is the Company/Branch Admin marker
		$user->userType = (auth()->check() && (int) auth()->user()->role_users_id === 1) ? 'company' : 'branch';
		$user->company_id = $company_id;
		$user->save();

		$selectedPermissions = array_values(array_unique((array) $request->input('permissions', [])));
		$permissionIds = Permission::where('guard_name', 'web')
			->whereIn('name', $selectedPermissions)
			->pluck('id')
			->unique()
			->values()
			->all();

		$branchRole = $this->findOrCreateBranchRole((int) $company_id, $request->company_name, auth()->id() ?? 1);
		$branchRole->permissions()->sync($permissionIds);
		$user->syncRoles([$branchRole]);
		app(PermissionRegistrar::class)->forgetCachedPermissions();
	}

	protected function syncUserAndPermissionsForCompany(Request $request, int $companyId): void
	{
		$branchUser = User::where('company_id', $companyId)->where('role_users_id', 11)->first();
		if (!$branchUser) {
			return;
		}

		$userUpdates = [
			'first_name' => $request->company_name,
			'username' => $request->username,
			'email' => $request->email,
			'contact_no' => $request->contact_no,
			'is_active' => $request->is_active ?? 1,
		];
		if ($request->filled('password')) {
			$userUpdates['password'] = Hash::make($request->password);
		}
		$branchUser->update($userUpdates);

		if (!$request->boolean('permissions_submitted')) {
			return;
		}

		$selectedPermissions = array_values(array_unique((array) $request->input('permissions', [])));
		$permissionIds = Permission::where('guard_name', 'web')
			->whereIn('name', $selectedPermissions)
			->pluck('id')
			->unique()
			->values()
			->all();

		$customRole = $branchUser->roles()->where('roles.id', '!=', 11)->first();
		if ($customRole) {
			$customRole->permissions()->sync($permissionIds);
		} else {
			// Branch currently shares Role 11; only split into a dedicated role if permissions were customized
			$companyRole = Role::find(11);
			$companyRolePermIds = $companyRole ? $companyRole->permissions()->pluck('permissions.id')->unique()->sort()->values()->all() : [];
			$submittedSorted = collect($permissionIds)->unique()->sort()->values()->all();

			if ($submittedSorted !== $companyRolePermIds) {
				$branchRole = $this->findOrCreateBranchRole($companyId, $request->company_name, auth()->id() ?? 1);
				$branchRole->permissions()->sync($permissionIds);
				$branchUser->syncRoles([$branchRole]);
			}
		}

		app(PermissionRegistrar::class)->forgetCachedPermissions();
	}

	protected function findOrCreateBranchRole(int $companyId, string $companyName, int $ownerId): Role
	{
		$guardName = 'web_' . $companyId;
		$existing = Role::where('company_id', $companyId)
			->where('guard_name', $guardName)
			->where('name', 'like', '%Admin%')
			->first();

		if ($existing) {
			return $existing;
		}

		$baseName = trim($companyName) !== '' ? trim($companyName) . ' Admin' : 'Branch ' . $companyId . ' Admin';
		$name = $baseName;
		$suffix = 1;
		while (Role::where('name', $name)->where('guard_name', $guardName)->exists()) {
			$name = $baseName . ' (' . $suffix++ . ')';
		}

		return Role::create([
			'name' => $name,
			'guard_name' => $guardName,
			'description' => 'Branch Admin role for ' . $companyName,
			'is_active' => 1,
			'user_id' => $ownerId,
			'company_id' => $companyId,
		]);
	}

	protected function groupedPermissions(): array
	{
		$all = Permission::where('guard_name', 'web')
			->orderBy('name')
			->pluck('name')
			->unique()
			->values()
			->all();

		$rules = [
			'Users & Roles' => ['user', 'role', 'login-user', 'assign-role', 'set-permission'],
			'Employees' => ['employee', 'set-salary'],
			'Organization' => ['company', 'department', 'designation', 'location', 'announcement', 'policy', 'official_document'],
			'Customize Setting & Payroll Masters' => ['customize-setting', 'general-setting', 'mail-setting', 'language', 'variable_', 'payroll-components', 'allowance-master', 'perquisite-master', 'attendance-policies', 'ot-rules', 'module'],
			'Timesheets' => ['timesheet', 'attendance', 'office_shift', 'holiday', 'leave', 'overtime'],
			'Payroll' => ['payroll', 'payslip', 'paylist', 'deduction-preview', 'pt-slabs', 'tax-configuration', 'form16', 'increments'],
			'Core HR & Reimbursements' => ['core_hr', 'promotion', 'award', 'travel', 'transfer', 'resignation', 'complaint', 'warning', 'termination', 'reimbursements', 'expense_categories', 'view-calendar'],
			'Onboarding & Performance' => ['onboarding', 'performance', 'appraisal', 'goal-', 'indicator'],
			'Documents, Assets & Compliance' => ['document-', 'asset', 'expiry-tracker', 'compliance', 'file_', 'file-'],
			'Projects, Tasks & Support' => ['project', 'task', 'client', 'invoice', 'ticket'],
			'HR Reports' => ['hr_report', 'report-'],
			'Admin & Configuration' => ['custom-fields', 'approval-workflows', 'notification-templates', 'api-access', 'subscriptions'],
		];

		$groups = [];
		foreach ($rules as $label => $keywords) {
			$groups[$label] = [];
		}
		$groups['Other'] = [];

		foreach ($all as $perm) {
			$placed = false;
			foreach ($rules as $label => $keywords) {
				foreach ($keywords as $kw) {
					if (str_contains($perm, $kw)) {
						$groups[$label][] = $perm;
						$placed = true;
						break 2;
					}
				}
			}
			if (!$placed) {
				// $groups['Other'][] = $perm;
			}
		}

		return array_filter($groups, fn($items) => count($items) > 0);
	}

	public function toggleStatus($id)
	{
		$logged_user = auth()->user();
		if ($logged_user->can('edit-company')) {
			$company = Company::findOrFail($id);
			$company->is_active = $company->is_active ? 0 : 1;
			$company->save();

			// Also sync associated company user if exists
			User::where('company_id', $company->id)->where('role_users_id', 11)->update(['is_active' => $company->is_active]);

			return response()->json([
				'success' => true,
				'is_active' => $company->is_active,
				'message' => __('Status updated successfully.')
			]);
		}

		return response()->json(['success' => false, 'message' => __('You are not authorized')], 403);
	}

}

