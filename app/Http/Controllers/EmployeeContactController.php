<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeContact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EmployeeContactController extends Controller
{

	/**
	 * Display a listing of the resource.
	 *
	 * @param Employee $employee
	 * @return \Illuminate\Http\Response
	 * @throws \Exception
	 */
	public function show(Employee $employee)
	{
		$logged_user = auth()->user();
		$employee_id = $employee->id;

		if ($logged_user->can('view-details-employee')||$logged_user->id==$employee_id)
		{
			if (request()->ajax())
			{
				return datatables()->of(EmployeeContact::where('employee_id', $employee->id)->get())
					->setRowId(function ($contact)
					{
						return $contact->id;
					})
					->addColumn('action', function ($data) use ($logged_user,$employee_id)
					{
						if ($logged_user->can('modify-details-employee')||$logged_user->id==$employee_id)
						{
						$button = '<button type="button" name="edit" id="' . $data->id . '" class="contact_edit btn btn-primary btn-sm"><i class="dripicons-pencil"></i></button>';
						$button .= '&nbsp;&nbsp;';
						$button .= '<button type="button" name="delete" id="' . $data->id . '" class="contact_delete btn btn-danger btn-sm"><i class="dripicons-trash"></i></button>';

						return $button;
						}
						else
						{
							return '';
						}
					})
					->rawColumns(['action'])
					->make(true);
			}
		}

	}

	/**
	 * @param Request $request
	 * @param $employee
	 * @return \Illuminate\Http\JsonResponse|void
	 */
	public function store(Request $request, $employee)
	{
		$logged_user = auth()->user();
		if ($logged_user->can('store-details-employee')||$logged_user->id==$employee)
		{
			$validator = Validator::make($request->all(),
				[
					'relation' => 'required|string|max:255',
					'contact_name' => 'required|string|max:255',
					'personal_phone' => [
						'required',
						'digits:10',
						\Illuminate\Validation\Rule::unique('employee_contacts', 'personal_phone')->where(function ($query) use ($employee) {
							return $query->where('employee_id', $employee);
						})
					],
					'personal_email' => 'required|email|max:255',
				]
			);


			if ($validator->fails())
			{
				return response()->json(['errors' => $validator->errors()->all()]);
			}


			$data = $request->only([
				'relation',
				'contact_name',
				'personal_phone',
				'personal_email',
				'work_email',
				'home_phone',
				'work_phone'
			]);
			$data['employee_id'] =  $employee;


			EmployeeContact::create($data);

			return response()->json(['success' => __('Data is successfully added')]);
		}

		return abort('403', __('You are not authorized'));

	}

	public function edit($id)
	{
		if(request()->ajax())
		{
			$data = EmployeeContact::findOrFail($id);
			return response()->json(['data' => $data]);
		}
	}

	public function update(Request $request)
	{
		$id = $request->hidden_id;
		$logged_user = auth()->user();
		$contact = EmployeeContact::findOrFail($id);
		if ($logged_user->can('modify-details-employee')||$logged_user->id==$id)
		{
			$validator = Validator::make($request->all(),
				[
					'relation' => 'required|string|max:255',
					'contact_name' => 'required|string|max:255',
					'personal_phone' => [
						'required',
						'digits:10',
						\Illuminate\Validation\Rule::unique('employee_contacts', 'personal_phone')->where(function ($query) use ($contact) {
							return $query->where('employee_id', $contact->employee_id);
						})->ignore($id)
					],
					'personal_email' => 'required|email|max:255',
				]
			);

			if ($validator->fails())
			{
				return response()->json(['errors' => $validator->errors()->all()]);
			}


			$data = $request->only([
				'relation',
				'contact_name',
				'personal_phone',
				'personal_email',
				'work_email',
				'home_phone',
				'work_phone'
			]);

			EmployeeContact::whereId($id)->update($data);

			return response()->json(['success' => __('Data is successfully updated')]);
		} else
		{

			return response()->json(['success' => __('You are not authorized')]);
		}
	}

	/**
	 * Remove the specified resource from storage.
	 *
	 * @param int $id
	 * @return \Illuminate\Http\Response
	 */
	public function destroy($id)
	{
		$logged_user = auth()->user();
		if ($logged_user->can('modify-details-employee')||$logged_user->id==$id)
		{
			EmployeeContact::whereId($id)->delete();
			return response()->json(['success' => __('Data is successfully deleted')]);
		}

		return response()->json(['success' => __('You are not authorized')]);
	}

}
