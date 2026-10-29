<?php

namespace App\Http\Controllers;

use App\Models\SubBranch;
use App\Models\Company;
use App\Models\Country;
use App\Models\State;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SubBranchController extends Controller
{
	public function index()
	{
		$companies = Company::all('id','company_name');

		if (request()->ajax())
		{
			return datatables()->of(SubBranch::with('company')->latest()->get())
				->setRowId(function ($branch)
				{
					return $branch->id;
				})
				->addColumn('company', function ($row)
				{
					return $row->company->company_name ?? "";
				})
				->addColumn('gstin', function ($row)
				{
					return $row->gstin ?? "";
				})
				->addColumn('attendance_radius', function ($row)
				{
					return $row->attendance_radius ?? "";
				})
				->addColumn('action', function ($data)
				{
					$button = '<button type="button" name="show" id="' . $data->id . '" class="show btn btn-success btn-sm"><i class="dripicons-preview"></i></button>';
					$button .= '&nbsp;&nbsp;';

					if(auth()->user()->can('edit-sub-branch'))
					{
						$button .= '<button type="button" name="edit" id="' . $data->id . '" class="edit btn btn-primary btn-sm"><i class="dripicons-pencil"></i></button>';
						$button .= '&nbsp;&nbsp;';
					}

					if(auth()->user()->can('delete-sub-branch'))
					{
						$button .= '<button type="button" name="delete" id="' . $data->id . '" class="delete btn btn-danger btn-sm"><i class="dripicons-trash"></i></button>';
					}

					return $button;
				})
				->rawColumns(['action','attendance_radius'])
				->make(true);
		}

		return view('organization.sub_branch.index', compact('companies'));
	}


	public function store(Request $request)
	{
		if(auth()->user()->can('store-sub-branch'))
		{
			$validator = Validator::make($request->only(
				'company_id','branch_code','branch_name','state','address',
				'gstin','pf_code','esi_code','pf_registration','tan_number',
				'attendance_radius','phone','email'
			),
			[
				'company_id' => 'required|exists:companies,id',
				'branch_code' => 'required|unique:sub_branch,branch_code',
				'branch_name' => 'required',
				'state' => 'required',
				'email' => 'nullable|email',
				'phone' => 'nullable|numeric',
				'attendance_radius' => 'required|numeric',
				'gstin' => 'nullable|string|size:15',
			]);

			if ($validator->fails())
			{
				return response()->json(['errors' => $validator->errors()->all()]);
			}

			$data = $request->all();
			$data['is_active'] = $request->input('is_active', 1);
			// If state comes as an ID from dropdown, persist the readable name
			if (is_numeric($request->state)) {
				$data['state'] = State::query()->whereKey($request->state)->value('name') ?? $request->state;
			}

			SubBranch::create($data);

			return response()->json(['success' => __('Data Added successfully.')]);
		}

		return response()->json(['success' => __('You are not authorized')]);
	}


	public function show($id)
	{
		if (request()->ajax())
		{
			$data = SubBranch::with('company')->findOrFail($id);
			return response()->json(['data' => $data]);
		}
	}


	public function edit($id)
	{
		if (request()->ajax())
		{
			$data = SubBranch::findOrFail($id);
			return response()->json(['data' => $data]);
		}
	}


	public function update(Request $request)
	{
		$logged_user = auth()->user();

		if ($logged_user->can('edit-sub-branch'))
		{
			$id = $request->hidden_id;

			$validator = Validator::make($request->only(
				'company_id','branch_code','branch_name','state','address',
				'gstin','pf_code','esi_code','pf_registration','tan_number',
				'attendance_radius','phone','email'
			),
			[
				'company_id' => 'required|exists:companies,id',
				'branch_code' => 'required|unique:sub_branch,branch_code,' . $id,
				'branch_name' => 'required',
				'state' => 'required',
				'email' => 'nullable|email',
				'phone' => 'nullable|numeric',
				'attendance_radius' => 'required|numeric',
				'gstin' => 'nullable|string|size:15',
			]);

			if ($validator->fails())
			{
				return response()->json(['errors' => $validator->errors()->all()]);
			}

			$data = $request->all();
			// If state comes as an ID from dropdown, persist the readable name
			if (is_numeric($request->state)) {
				$data['state'] = State::query()->whereKey($request->state)->value('name') ?? $request->state;
			}

			SubBranch::whereId($id)->update($data);

			return response()->json(['success' => __('Data is successfully updated')]);
		}

		return response()->json(['success' => __('You are not authorized')]);
	}


	public function destroy($id)
	{
		if(!env('USER_VERIFIED'))
		{
			return response()->json(['error' => 'This feature is disabled for demo!']);
		}

		$logged_user = auth()->user();

		if ($logged_user->can('delete-sub-branch'))
		{
			SubBranch::whereId($id)->delete();
			return response()->json(['success' => __('Data is successfully deleted')]);
		}

		return response()->json(['success' => __('You are not authorized')]);
	}


	public function delete_by_selection(Request $request)
	{
		if(!env('USER_VERIFIED'))
		{
			return response()->json(['error' => 'This feature is disabled for demo!']);
		}

		$logged_user = auth()->user();

		if ($logged_user->can('delete-sub-branch'))
		{
			$ids = $request['subBranchIdArray'];

			$branches = SubBranch::whereIntegerInRaw('id', $ids);

			if ($branches->delete())
			{
				return response()->json(['success' => __('Multi Delete',['key'=>trans('file.Sub Branch')])]);
			}
			else
			{
				return response()->json(['error' => 'Error, selected data cannot be deleted']);
			}
		}

		return response()->json(['success' => __('You are not authorized')]);
	}
}