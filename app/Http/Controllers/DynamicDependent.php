<?php

namespace App\Http\Controllers;

use App\Models\department;
use App\Models\designation;
use App\Models\Employee;
use App\Models\FinanceBankCash;
use App\Models\JobCandidate;
use App\Models\State;
use App\Models\office_shift;
use App\Models\SupportTicket;
use App\Models\TaxType;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class DynamicDependent extends Controller {

	public function fetchDepartment(Request $request)
	{
		$value = $request->get('value');
		$dependent = $request->get('dependent');
		$data = department::whereCompany_id($value)->groupBy('department_name')->get();
		$output = '';
		foreach ($data as $row)
		{
			$output .= '<option value=' . $row->id . '>' . $row->$dependent . '</option>';
		}

		return $output;
	}

	public function fetchOfficeShifts(Request $request)
	{
		$value = $request->get('value');
		$dependent = $request->get('dependent');
		$data = office_shift::whereCompany_id($value)->groupBy('name')->get();
		$output = '';
		foreach ($data as $row)
		{
			$output .= '<option value=' . $row->id . '>' . $row->$dependent . '</option>';
		}

		return $output;
	}

	public function fetchEmployee(Request $request)
	{
		$value = $request->get('value');
		$first_name = $request->get('first_name') ?: 'first_name';
		$last_name = $request->get('last_name') ?: 'last_name';
		$data = Employee::whereCompany_id($value)
                            ->where('is_active',1)
                            ->where(function ($q) {
                                $q->whereNull('exit_date')
                                  ->orWhere('exit_date', '')
                                  ->orWhere('exit_date', '0000-00-00');
                            })
                            ->orderBy('first_name')
                            ->get();
		$output = '<option value="">' . __('All Employees') . '</option>';
		foreach ($data as $row)
		{
			$output .= '<option value=' . $row->id . '>' . $row->$first_name . ' ' . $row->$last_name . '</option>';
		}

		return $output;
	}

	public function fetchEmployeeDepartment(Request $request)
	{
		$value = $request->get('value');
		$first_name = $request->get('first_name') ?: 'first_name';
		$last_name = $request->get('last_name') ?: 'last_name';
		$data = Employee::wheredepartment_id($value)
                    ->where('is_active',1)
                    ->where('exit_date',NULL)
                    ->get();
		$output = '';
		foreach ($data as $row)
		{
			$output .= '<option value=' . $row->id . '>' . $row->$first_name . ' ' . $row->$last_name . '</option>';
		}

		return $output;
	}

	public function fetchDesignationDepartment(Request $request)
	{
		$value = $request->get('value');
		$designation_name = $request->get('designation_name');
		$data = designation::wheredepartment_id($value)->groupBy('designation_name')->get();
		$output = '';

		foreach ($data as $row)
		{
			$output .= '<option value=' . $row->id . '>' . $row->$designation_name . '</option>';
		}

		return $output;
	}

	public function fetchRoles(Request $request)
	{
		$companyId = $request->get('company_id');
		$data = Role::query()
			->where('id', '!=', 3)
			->where('id', '!=', 11)
			->where('id', '!=', 1)
			->where('is_active', 1)
			->where(function ($query) use ($companyId) {
				$query->whereNull('company_id');

				if ($companyId) {
					$query->orWhere('company_id', $companyId);
				}
			})
			->orderByRaw('CASE WHEN company_id IS NULL THEN 0 ELSE 1 END')
			->orderBy('name')
			->get(['id', 'name']);

		$output = '<option value="" selected disabled>' . __('Select Role') . '</option>';
		foreach ($data as $row)
		{
			$output .= '<option value="' . $row->id . '">' . e($row->name) . '</option>';
		}

		return $output;
	}

	public function fetchBalance(Request $request)
	{
		$value = $request->get('value');
		$dependent = $request->get('dependent');
		$data = FinanceBankCash::whereId($value)->pluck('account_balance')->first();
		$output = '';
		$output .= '<p> (Available Balance ' . $data  .  ' )</p>';
		return $output;
	}

	public function companyEmployee(SupportTicket $ticket){
		$value = $ticket->company_id;
		$data = Employee::whereCompany_id($value)
                ->where('is_active',1)
                ->where('exit_date',NULL)
                ->get();
		$output = '';
		foreach ($data as $row)
		{
			$output .= '<option value=' . $row->id . '>' . $row->first_name . ' ' . $row->last_name . '</option>';
		}

		return $output;
	}


	public function getTaxRate(Request $request)
	{
		$value = $request->get('value');
		$qty = $request->get('qty');
		$unit_price = $request->get('unit_price');

		$data = TaxType::findorFail($value);
		$total_cost = $qty * $unit_price;
		if($data->type=='fixed')
		{
			$tax = $data->rate;
			$sub_total = $total_cost + $tax;
		}
		else {
			$tax = (($total_cost)*($data->rate/100));
			$sub_total = $total_cost + $tax;
		}

		return response()->json(['data'=>$data,'sub_total'=>$sub_total,'tax'=>$tax,'total_cost'=>$total_cost]);

	}


	public function fetchCandidate(Request $request)
	{
		$value = $request->get('value');

		$data = JobCandidate::whereJob_id($value)->groupBy('full_name')->get();
		$output = '';
		foreach ($data as $row)
		{
			$output .= '<option value=' . $row->id . '>' . $row->full_name . '</option>';
		}

		return $output;
	}

	public function fetchState(Request $request)
	{
		$country_id = $request->get('value');
		$data = State::query()
			->where('country_id', $country_id)
			->orderBy('name')
			->get(['id', 'name']);

		$output = '';
		foreach ($data as $row)
		{
			$output .= '<option value="' . e($row->name) . '">' . e($row->name) . '</option>';
		}

		return $output;
	}

}
