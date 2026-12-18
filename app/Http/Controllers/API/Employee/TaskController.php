<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TaskController extends Controller
{
    /** List tasks assigned to the authenticated employee. */
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->query('per_page', 25), 1), 100);
        $query = Task::query()
            ->whereHas('assignedEmployees', function ($q) use ($request) {
                $q->where('employees.id', $request->user()->id);
            });

        if ($request->filled('project_id')) {
            $query->where('tasks.project_id', (int) $request->query('project_id'));
        }

        if ($request->filled('status')) {
            $statusInput = strtolower(trim($request->query('status')));
            $statusMap = [
                'pending'     => 'not started',
                'not started' => 'not started',
                'inprogress'  => 'ongoing',
                'in_progress' => 'ongoing',
                'ongoing'     => 'ongoing',
                'completed'   => 'completed',
            ];
            $mappedStatus = $statusMap[$statusInput] ?? $statusInput;
            $query->where('tasks.task_status', $mappedStatus);
        }

        $tasks = $query
            ->with([
                'project:id,title',
                'assignedEmployees' => function ($query) use ($request) {
                    $query->where('employees.id', $request->user()->id);
                },
            ])
            ->orderByDesc('tasks.updated_at')
            ->paginate($perPage);

        $tasks->getCollection()->transform(function (Task $task) {
            return [
                'id' => $task->id,
                'task_name' => $task->task_name,
                'description' => $task->description,
                'task_status' => $task->task_status,
                'is_primary' => (bool) optional($task->assignedEmployees->first())->pivot?->is_primary,
                'task_progress' => $task->task_progress !== null ? (int) $task->task_progress : null,
                'task_hour' => $task->task_hour,
                'start_date' => $task->getRawOriginal('start_date'),
                'end_date' => $task->getRawOriginal('end_date'),
                'project' => $task->project ? [
                    'id' => $task->project->id,
                    'title' => $task->project->title,
                ] : null,
                'updated_at' => optional($task->updated_at)->toIso8601String(),
            ];
        });

        return response()->json([
            'status' => true,
            'message' => 'Assigned tasks retrieved successfully.',
            'data' => $tasks->items(),
            'meta' => [
                'current_page' => $tasks->currentPage(),
                'last_page' => $tasks->lastPage(),
                'per_page' => $tasks->perPage(),
                'total' => $tasks->total(),
            ],
        ]);
    }

    /** Show details of a single task assigned to the authenticated employee. */
    public function show(Request $request, int $task)
    {
        $employeeId = $request->user()->id;

        $record = Task::query()
            ->where('tasks.id', $task)
            ->whereHas('assignedEmployees', function ($q) use ($employeeId) {
                $q->where('employees.id', $employeeId);
            })
            ->with([
                'project:id,title,project_status',
                'company:id,company_name',
                'assignedEmployees:id,first_name,last_name,staff_id',
            ])
            ->first();

        if (!$record) {
            return response()->json(['status' => false, 'message' => 'Assigned task not found.'], 404);
        }

        $selfPivot = $record->assignedEmployees->firstWhere('id', $employeeId)?->pivot;

        return response()->json([
            'status' => true,
            'message' => 'Task details retrieved successfully.',
            'data' => [
                'id' => $record->id,
                'task_name' => $record->task_name,
                'description' => $record->description,
                'task_status' => $record->task_status,
                'is_primary' => (bool) ($selfPivot?->is_primary ?? false),
                'task_progress' => $record->task_progress !== null ? (int) $record->task_progress : null,
                'task_hour' => $record->task_hour,
                'start_date' => $record->getRawOriginal('start_date'),
                'end_date' => $record->getRawOriginal('end_date'),
                'company' => $record->company ? [
                    'id' => $record->company->id,
                    'company_name' => $record->company->company_name,
                ] : null,
                'project' => $record->project ? [
                    'id' => $record->project->id,
                    'title' => $record->project->title,
                    'project_status' => $record->project->project_status,
                ] : null,
                'assigned_employees' => $record->assignedEmployees->map(fn ($emp) => [
                    'id' => $emp->id,
                    'name' => trim($emp->first_name . ' ' . $emp->last_name),
                    'staff_id' => $emp->staff_id,
                    'is_primary' => (bool) ($emp->pivot?->is_primary ?? false),
                ])->values(),
                'updated_at' => optional($record->updated_at)->toIso8601String(),
            ],
        ]);
    }

    /** Update status/progress only for a task assigned to this employee. */
    public function updateStatus(Request $request, int $task)
    {
        $validator = Validator::make($request->all(), [
            'task_status' => 'required|string|in:not started,ongoing,completed',
            'task_progress' => 'sometimes|nullable|integer|between:0,100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'data' => $validator->errors(),
            ], 422);
        }

        $employeeId = $request->user()->id;
        $isAssigned = DB::table('employee_task')
            ->where('employee_id', $employeeId)
            ->where('task_id', $task)
            ->exists();

        if (!$isAssigned) {
            return response()->json(['status' => false, 'message' => 'Assigned task not found.'], 404);
        }

        $record = Task::find($task);
        if (!$record) {
            return response()->json(['status' => false, 'message' => 'Assigned task not found.'], 404);
        }

        $record->task_status = $request->input('task_status');
        if ($record->task_status === 'completed') {
            $record->task_progress = 100;
        } elseif ($request->exists('task_progress')) {
            $record->task_progress = $request->input('task_progress');
        }
        $record->save();

        return response()->json([
            'status' => true,
            'message' => 'Task status updated successfully.',
            'data' => [
                'id' => $record->id,
                'task_status' => $record->task_status,
                'task_progress' => $record->task_progress !== null ? (int) $record->task_progress : null,
                'updated_at' => optional($record->updated_at)->toIso8601String(),
            ],
        ]);
    }
}
