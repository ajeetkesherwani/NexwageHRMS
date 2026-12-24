<?php

namespace App\Http\Controllers;


use App\Notifications\TicketAssignedNotification;
use App\Models\Project;
use App\Models\SupportTicket;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Notification;

class EmployeeAssignedController extends Controller {

	public function employeeTicketAssigned(Request $request, SupportTicket $ticket)
	{
		if (auth()->user()->can('assign-ticket') && (int) auth()->user()->role_users_id !== 2)
		{
			$employees = $request->input('employee_id');
			$ticket->assignedEmployees()->sync($employees);
			$notificable = User::where('role_users_id', 1)
				->orWhere('id', $ticket->employee->id)
				->orwhereIntegerInRaw('id', $employees)
				->get();
			Notification::send($notificable, new TicketAssignedNotification($ticket));

			return response()->json(['success' => __('Data Added successfully.')]);
		}

		return response()->json(['success' => __('You are not authorized')]);
	}

	public function employeeProjectAssigned(Request $request, Project $project)
	{
		if (auth()->user()->can('assign-project'))
		{
			$employees = $request->input('employee_id');
			$project->assignedEmployees()->sync($employees);

			return response()->json(['success' => __('Data Added successfully.')]);
		}
		return response()->json(['success' => __('You are not authorized')]);
	}

	public function employeeTaskAssigned(Request $request, Task $task)
	{
		if (auth()->user()->can('assign-task'))
		{
			$employeeIds = array_values(array_unique(array_map('intval', (array) $request->input('employee_id', []))));
			$validator = Validator::make($request->all(), [
				'employee_id' => 'required|array|min:1',
				'employee_id.*' => 'required|integer|distinct|exists:employees,id',
				'primary_employee_id' => ['required', 'integer', 'exists:employees,id', \Illuminate\Validation\Rule::in($employeeIds)],
			]);
			$validator->after(function ($validator) use ($employeeIds, $task) {
				$count = DB::table('employees')
					->whereIn('id', $employeeIds)
					->where('company_id', $task->company_id)
					->where('is_active', 1)
					->whereNull('exit_date')
					->count();
				if ($count !== count($employeeIds)) {
					$validator->errors()->add('employee_id', __('All assigned employees must belong to the task company.'));
				}
			});

			if ($validator->fails()) {
				return response()->json(['errors' => $validator->errors()->all()], 422);
			}

			$pivotData = [];
			foreach ($employeeIds as $employeeId) {
				$pivotData[$employeeId] = ['is_primary' => $employeeId === (int) $request->input('primary_employee_id')];
			}
			DB::transaction(function () use ($task, $pivotData) {
				$task->assignedEmployees()->sync($pivotData);
			});

			return response()->json(['success' => __('Data Added successfully.')]);
		}
		return response()->json(['success' => __('You are not authorized')]);
	}
}
