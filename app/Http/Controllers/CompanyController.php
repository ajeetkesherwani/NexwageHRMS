<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\location;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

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
				->rawColumns(['action', 'attendance_radius'])
				->make(true);
		}

		$states = \App\Models\State::where('country_id', 99)->orderBy('name')->pluck('name');
		return view('organization.company.index', compact('locations', 'states'));
	}


	/**
	 * Store a newly created resource in storage.
	 *
	 * @param \Illuminate\Http\Request $request
	 * @return \Illuminate\Http\Response
	 */

	public function store(Request $request)
	{
		$logged_user = auth()->user();
		if ($logged_user->can('store-company')) {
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
					'gstin' => 'nullable|string|size:15',
					'esi_code' => 'nullable|string',
					'pf_registration' => 'nullable|string',
					'tan_number' => 'nullable|string',
					'attendance_radius' => 'nullable|numeric',
					'is_active' => 'nullable|boolean',
					'payroll_run_date' => 'nullable|integer|between:1,31',
					'state' => 'nullable|string',
					'payroll_run_time' => 'nullable|string',
					'payroll_run_type' => 'nullable|in:current_month,next_month',
				]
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
			$data = Company::findOrFail($id);

			return response()->json(['data' => $data]);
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
					'gstin' => 'nullable|string|size:15',
					'esi_code' => 'nullable|string',
					'pf_registration' => 'nullable|string',
					'tan_number' => 'nullable|string',
					'attendance_radius' => 'nullable|numeric',
					'is_active' => 'nullable|boolean',
					'payroll_run_date' => 'nullable|integer|between:1,31',
					'state' => 'nullable|string',
					'payroll_run_time' => 'nullable|string',
					'payroll_run_type' => 'nullable|in:current_month,next_month',
				]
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
		$user->role_users_id = 11; // 11 is the Company role
		$user->company_id = $company_id;
		$user->save();

		\Spatie\Permission\Models\Role::find(11) ? $user->assignRole(11) : null;
	}

}

