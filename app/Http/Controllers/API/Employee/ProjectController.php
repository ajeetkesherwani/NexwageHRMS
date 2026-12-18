<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProjectController extends Controller
{
    protected function accessibleCompanyIds($user): array
    {
        if ((int) $user->role_users_id === 1 && !$user->company_id) {
            return Company::where('is_active', 1)->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $ids = array_map('intval', Company::accessibleIds($user));
        if ($user->userType === 'company' && $user->company_id) {
            $ids[] = (int) $user->company_id;
        }

        return array_values(array_unique(array_filter($ids)));
    }

    protected function canManageProjects($user, string $permission): bool
    {
        return (int) $user->role_users_id === 1
            || $user->userType === 'company'
            || $user->can($permission);
    }

    protected function formatDateForProjectModel(string $value): ?string
    {
        $targetFormat = env('Date_Format', 'd-m-Y');
        try {
            return Carbon::createFromFormat($targetFormat, $value)->format($targetFormat);
        } catch (\Throwable $e) {
            try {
                return Carbon::parse($value)->format($targetFormat);
            } catch (\Throwable $e2) {
                return null;
            }
        }
    }

    protected function transformProject(Project $project, bool $withTasks = false): array
    {
        $data = [
            'id' => $project->id,
            'title' => $project->title,
            'company_id' => (int) $project->company_id,
            'company' => $project->company ? [
                'id' => $project->company->id,
                'company_name' => $project->company->company_name,
            ] : null,
            'client_id' => $project->client_id ? (int) $project->client_id : null,
            'client' => $project->client ? [
                'id' => $project->client->id,
                'name' => trim($project->client->first_name . ' ' . $project->client->last_name),
            ] : null,
            'start_date' => $project->getRawOriginal('start_date'),
            'end_date' => $project->getRawOriginal('end_date'),
            'project_priority' => $project->project_priority,
            'project_status' => $project->project_status,
            'project_progress' => $project->project_progress !== null ? (int) $project->project_progress : 0,
            'summary' => $project->summary,
            'description' => $project->description,
            'assigned_employees' => $project->assignedEmployees->map(fn ($emp) => [
                'id' => $emp->id,
                'name' => trim($emp->first_name . ' ' . $emp->last_name),
                'staff_id' => $emp->staff_id,
            ])->values(),
            'created_at' => optional($project->created_at)->toIso8601String(),
            'updated_at' => optional($project->updated_at)->toIso8601String(),
        ];

        if ($withTasks) {
            $data['tasks'] = Task::where('project_id', $project->id)
                ->select('id', 'task_name', 'task_status', 'task_progress', 'start_date', 'end_date')
                ->orderByDesc('id')
                ->get()
                ->map(fn ($t) => [
                    'id' => $t->id,
                    'task_name' => $t->task_name,
                    'task_status' => $t->task_status,
                    'task_progress' => $t->task_progress !== null ? (int) $t->task_progress : 0,
                    'start_date' => $t->getRawOriginal('start_date'),
                    'end_date' => $t->getRawOriginal('end_date'),
                ])->values();
        }

        return $data;
    }

    /** List projects scoped by company/branch (and assigned employee for ESS users). */
    public function index(Request $request)
    {
        $user = $request->user();
        $accessibleIds = $this->accessibleCompanyIds($user);
        $perPage = min(max((int) $request->query('per_page', 25), 1), 100);

        $query = Project::with([
            'company:id,company_name',
            'client:id,first_name,last_name',
            'assignedEmployees:id,first_name,last_name,staff_id',
        ]);

        if ($request->filled('company_id')) {
            $requestedCompanyId = (int) $request->query('company_id');
            if (!in_array($requestedCompanyId, $accessibleIds, true)) {
                return response()->json(['status' => false, 'message' => 'Unauthorized branch/company selected.'], 403);
            }
            $query->where('company_id', $requestedCompanyId);
        } elseif (!empty($accessibleIds)) {
            $query->whereIn('company_id', $accessibleIds);
        } else {
            $query->whereRaw('1 = 0');
        }

        $canViewAllInScope = $this->canManageProjects($user, 'view-project');
        if (!$canViewAllInScope || $request->boolean('assigned_only')) {
            $query->whereHas('assignedEmployees', function ($q) use ($user) {
                $q->where('employees.id', $user->id);
            });
        }

        $rawStatus = $request->query('status', $request->query('project_status'));
        if ($rawStatus !== null && trim((string) $rawStatus) !== '' && strtolower(trim((string) $rawStatus)) !== 'all') {
            $statusMap = [
                'pending'     => 'not started',
                'not_started' => 'not started',
                'not started' => 'not started',
                'inprogress'  => 'ongoing',
                'in_progress' => 'ongoing',
                'in progress' => 'ongoing',
                'ongoing'     => 'ongoing',
                'completed'   => 'completed',
                'on_hold'     => 'on hold',
                'on hold'     => 'on hold',
                'cancelled'   => 'cancelled',
                'canceled'    => 'cancelled',
            ];

            $statuses = array_filter(array_map(function ($item) use ($statusMap) {
                $key = strtolower(trim($item));
                return $statusMap[$key] ?? $key;
            }, explode(',', (string) $rawStatus)));

            if (!empty($statuses)) {
                $query->whereIn('project_status', array_values(array_unique($statuses)));
            }
        }
        if ($request->filled('priority')) {
            $query->where('project_priority', trim((string) $request->query('priority')));
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%");
            });
        }

        $projects = $query->orderByDesc('updated_at')->paginate($perPage);
        $projects->getCollection()->transform(fn (Project $p) => $this->transformProject($p));

        return response()->json([
            'status' => true,
            'message' => 'Projects retrieved successfully.',
            'data' => $projects->items(),
            'meta' => [
                'current_page' => $projects->currentPage(),
                'last_page' => $projects->lastPage(),
                'per_page' => $projects->perPage(),
                'total' => $projects->total(),
            ],
        ]);
    }

    /** Get accessible branches/companies, and optionally clients & employees for a branch. */
    public function branchesAndClients(Request $request)
    {
        $user = $request->user();
        $accessibleIds = $this->accessibleCompanyIds($user);

        $branches = Company::whereIn('id', $accessibleIds)
            ->where('is_active', 1)
            ->orderBy('company_name')
            ->get(['id', 'company_name', 'parent_company_id', 'company_type']);

        $selectedCompanyId = $request->filled('company_id') ? (int) $request->query('company_id') : null;
        if ($selectedCompanyId && !in_array($selectedCompanyId, $accessibleIds, true)) {
            return response()->json(['status' => false, 'message' => 'Unauthorized branch/company selected.'], 403);
        }

        $clients = collect();
        $employees = collect();
        if ($selectedCompanyId) {
            $clientUserIds = User::where('company_id', $selectedCompanyId)
                ->where('role_users_id', 3)
                ->pluck('id');
            $clients = Client::whereIn('id', $clientUserIds)
                ->orderBy('first_name')
                ->get(['id', 'first_name', 'last_name'])
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'name' => trim($c->first_name . ' ' . $c->last_name),
                ]);

            $employees = Employee::where('company_id', $selectedCompanyId)
                ->where('is_active', 1)
                ->orderBy('first_name')
                ->get(['id', 'first_name', 'last_name', 'staff_id'])
                ->map(fn ($e) => [
                    'id' => $e->id,
                    'name' => trim($e->first_name . ' ' . $e->last_name),
                    'staff_id' => $e->staff_id,
                ]);
        }

        return response()->json([
            'status' => true,
            'data' => [
                'branches' => $branches,
                'clients' => $clients,
                'employees' => $employees,
            ],
        ]);
    }

    /** Show single project details. */
    public function show(Request $request, int $id)
    {
        $user = $request->user();
        $accessibleIds = $this->accessibleCompanyIds($user);

        $project = Project::with([
            'company:id,company_name',
            'client:id,first_name,last_name',
            'assignedEmployees:id,first_name,last_name,staff_id',
        ])->find($id);

        if (!$project || !in_array((int) $project->company_id, $accessibleIds, true)) {
            return response()->json(['status' => false, 'message' => 'Project not found.'], 404);
        }

        $canViewAllInScope = $this->canManageProjects($user, 'view-project');
        if (!$canViewAllInScope && !$project->assignedEmployees->contains('id', $user->id)) {
            return response()->json(['status' => false, 'message' => 'Unauthorized to view this project.'], 403);
        }

        return response()->json([
            'status' => true,
            'data' => $this->transformProject($project, true),
        ]);
    }

    /** Create a project under an accessible company/branch. */
    public function store(Request $request)
    {
        $user = $request->user();
        if (!$this->canManageProjects($user, 'store-project')) {
            return response()->json(['status' => false, 'message' => 'Unauthorized to create projects.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'company_id' => 'required|integer|exists:companies,id',
            'client_id' => 'nullable|integer|exists:clients,id',
            'employee_id' => 'required|array|min:1',
            'employee_id.*' => 'integer|exists:employees,id',
            'start_date' => 'required|string',
            'end_date' => 'required|string',
            'project_priority' => 'nullable|string|max:50',
            'project_status' => 'nullable|string|in:not started,ongoing,completed,on hold,cancelled',
            'project_progress' => 'nullable|integer|between:0,100',
            'summary' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => 'Validation error', 'errors' => $validator->errors()], 422);
        }

        $accessibleIds = $this->accessibleCompanyIds($user);
        $companyId = (int) $request->input('company_id');
        if (!in_array($companyId, $accessibleIds, true)) {
            return response()->json(['status' => false, 'message' => 'Selected branch/company is not accessible.'], 403);
        }

        $employeeIds = array_values(array_unique(array_map('intval', $request->input('employee_id', []))));
        $validEmpCount = Employee::where('company_id', $companyId)->whereIn('id', $employeeIds)->count();
        if ($validEmpCount !== count($employeeIds)) {
            return response()->json(['status' => false, 'message' => 'All assigned employees must belong to the selected branch/company.'], 422);
        }

        if ($request->filled('client_id')) {
            $clientBelongs = User::where('id', (int) $request->input('client_id'))
                ->where('company_id', $companyId)
                ->exists();
            if (!$clientBelongs) {
                return response()->json(['status' => false, 'message' => 'Selected client does not belong to the selected branch/company.'], 422);
            }
        }

        $startDate = $this->formatDateForProjectModel($request->input('start_date'));
        $endDate = $this->formatDateForProjectModel($request->input('end_date'));
        if (!$startDate || !$endDate) {
            return response()->json(['status' => false, 'message' => 'Invalid start_date or end_date format.'], 422);
        }

        $project = Project::create([
            'title' => $request->input('title'),
            'company_id' => $companyId,
            'client_id' => $request->input('client_id'),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'project_priority' => $request->input('project_priority', 'medium'),
            'project_status' => $request->input('project_status', 'not started'),
            'project_progress' => $request->input('project_progress', 0),
            'summary' => $request->input('summary'),
            'description' => $request->input('description'),
            'added_by' => $user->id,
        ]);

        $project->assignedEmployees()->sync($employeeIds);
        $project->load(['company:id,company_name', 'client:id,first_name,last_name', 'assignedEmployees:id,first_name,last_name,staff_id']);

        return response()->json([
            'status' => true,
            'message' => 'Project created successfully.',
            'data' => $this->transformProject($project),
        ], 201);
    }

    /** Update a project within accessible company/branch scope. */
    public function update(Request $request, int $id)
    {
        $user = $request->user();
        if (!$this->canManageProjects($user, 'edit-project')) {
            return response()->json(['status' => false, 'message' => 'Unauthorized to update projects.'], 403);
        }

        $accessibleIds = $this->accessibleCompanyIds($user);
        $project = Project::find($id);
        if (!$project || !in_array((int) $project->company_id, $accessibleIds, true)) {
            return response()->json(['status' => false, 'message' => 'Project not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'company_id' => 'sometimes|required|integer|exists:companies,id',
            'client_id' => 'nullable|integer|exists:clients,id',
            'employee_id' => 'sometimes|array|min:1',
            'employee_id.*' => 'integer|exists:employees,id',
            'start_date' => 'sometimes|required|string',
            'end_date' => 'sometimes|required|string',
            'project_priority' => 'nullable|string|max:50',
            'project_status' => 'nullable|string|in:not started,ongoing,completed,on hold,cancelled',
            'project_progress' => 'nullable|integer|between:0,100',
            'summary' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => 'Validation error', 'errors' => $validator->errors()], 422);
        }

        $targetCompanyId = $request->filled('company_id') ? (int) $request->input('company_id') : (int) $project->company_id;
        if (!in_array($targetCompanyId, $accessibleIds, true)) {
            return response()->json(['status' => false, 'message' => 'Selected branch/company is not accessible.'], 403);
        }

        if ($request->has('employee_id')) {
            $employeeIds = array_values(array_unique(array_map('intval', $request->input('employee_id', []))));
            $validEmpCount = Employee::where('company_id', $targetCompanyId)->whereIn('id', $employeeIds)->count();
            if ($validEmpCount !== count($employeeIds)) {
                return response()->json(['status' => false, 'message' => 'All assigned employees must belong to the selected branch/company.'], 422);
            }
        }

        $updateData = $request->only([
            'title', 'client_id', 'project_priority', 'project_status', 'project_progress', 'summary', 'description',
        ]);
        $updateData['company_id'] = $targetCompanyId;

        if ($request->filled('start_date')) {
            $startDate = $this->formatDateForProjectModel($request->input('start_date'));
            if (!$startDate) {
                return response()->json(['status' => false, 'message' => 'Invalid start_date format.'], 422);
            }
            $updateData['start_date'] = $startDate;
        }
        if ($request->filled('end_date')) {
            $endDate = $this->formatDateForProjectModel($request->input('end_date'));
            if (!$endDate) {
                return response()->json(['status' => false, 'message' => 'Invalid end_date format.'], 422);
            }
            $updateData['end_date'] = $endDate;
        }

        $project->update($updateData);
        if ($request->has('employee_id')) {
            $project->assignedEmployees()->sync($employeeIds);
        }

        $project->load(['company:id,company_name', 'client:id,first_name,last_name', 'assignedEmployees:id,first_name,last_name,staff_id']);

        return response()->json([
            'status' => true,
            'message' => 'Project updated successfully.',
            'data' => $this->transformProject($project),
        ]);
    }

    /** Update project status/progress (for managers or assigned employees). */
    public function updateProgress(Request $request, int $id)
    {
        $user = $request->user();
        $accessibleIds = $this->accessibleCompanyIds($user);

        $project = Project::with('assignedEmployees:id')->find($id);
        if (!$project || !in_array((int) $project->company_id, $accessibleIds, true)) {
            return response()->json(['status' => false, 'message' => 'Project not found.'], 404);
        }

        $isAuthorized = $this->canManageProjects($user, 'edit-project')
            || $project->assignedEmployees->contains('id', $user->id);
        if (!$isAuthorized) {
            return response()->json(['status' => false, 'message' => 'Unauthorized to update project progress.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'project_status' => 'sometimes|required|string|in:not started,ongoing,completed,on hold,cancelled',
            'project_progress' => 'sometimes|required|integer|between:0,100',
            'project_note' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => 'Validation error', 'errors' => $validator->errors()], 422);
        }

        if ($request->has('project_status')) {
            $project->project_status = $request->input('project_status');
        }
        if ($request->has('project_progress')) {
            $project->project_progress = (int) $request->input('project_progress');
        }
        if ($project->project_status === 'completed') {
            $project->project_progress = 100;
        }
        if ($request->has('project_note')) {
            $project->project_note = $request->input('project_note');
        }
        $project->save();

        return response()->json([
            'status' => true,
            'message' => 'Project progress updated successfully.',
            'data' => [
                'id' => $project->id,
                'project_status' => $project->project_status,
                'project_progress' => (int) $project->project_progress,
                'project_note' => $project->project_note,
            ],
        ]);
    }

    /** Delete a project within accessible company/branch scope. */
    public function destroy(Request $request, int $id)
    {
        $user = $request->user();
        if (!$this->canManageProjects($user, 'delete-project')) {
            return response()->json(['status' => false, 'message' => 'Unauthorized to delete projects.'], 403);
        }

        $accessibleIds = $this->accessibleCompanyIds($user);
        $project = Project::find($id);
        if (!$project || !in_array((int) $project->company_id, $accessibleIds, true)) {
            return response()->json(['status' => false, 'message' => 'Project not found.'], 404);
        }

        $project->assignedEmployees()->detach();
        $project->delete();

        return response()->json([
            'status' => true,
            'message' => 'Project deleted successfully.',
        ]);
    }
}
