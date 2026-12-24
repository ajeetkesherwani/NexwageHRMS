<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Employee;
use App\Models\SupportTicket;
use App\Models\TicketComments;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class TicketController extends Controller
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
        if ($user->company_id) {
            $ids[] = (int) $user->company_id;
        }

        return array_values(array_unique(array_filter($ids)));
    }

    protected function canManageTickets($user, string $permission = 'view-ticket'): bool
    {
        return (int) $user->role_users_id === 1
            || $user->userType === 'company'
            || $user->can($permission);
    }

    protected function generateTicketCode(): string
    {
        $prefix = 'TKT-' . date('Y') . '-';
        $lastCode = SupportTicket::where('ticket_code', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('ticket_code');

        $nextNumber = 1;
        if ($lastCode && preg_match('/(\d+)$/', $lastCode, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        do {
            $code = $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $nextNumber++;
        } while (SupportTicket::where('ticket_code', $code)->exists());

        return $code;
    }

    protected function attachmentUrl(?string $filename): ?string
    {
        if (!$filename) {
            return null;
        }
        if (file_exists(public_path('uploads/ticket_attachments/' . $filename))) {
            return asset('uploads/ticket_attachments/' . $filename);
        }
        return asset('storage/ticket_attachments/' . $filename);
    }

    protected function resolveCompanyAndBranch(int $selectedId): array
    {
        $branch = Company::find($selectedId);
        $parentCompanyId = $selectedId;

        if ($branch && $branch->user_id) {
            $ownerUser = User::find($branch->user_id);
            if ($ownerUser && $ownerUser->company_id) {
                $parentCompanyId = (int) $ownerUser->company_id;
            }
        }

        return [
            'company_id' => $parentCompanyId,
            'branch_id' => $selectedId,
        ];
    }

    protected function findScopedTicket($user, string $idOrCode): ?SupportTicket
    {
        $accessibleIds = $this->accessibleCompanyIds($user);

        $query = SupportTicket::with([
            'company:id,company_name',
            'branch:id,company_name',
            'department:id,department_name',
            'employee:id,first_name,last_name,staff_id',
            'assignedEmployees:id,first_name,last_name,staff_id',
        ]);

        if (is_numeric($idOrCode)) {
            $query->where('id', (int) $idOrCode);
        } else {
            $query->where('ticket_code', $idOrCode);
        }

        $ticket = $query->first();
        if (!$ticket) {
            return null;
        }
        $ticketBranchOrCo = (int) ($ticket->branch_id ?: $ticket->company_id);
        if (!empty($accessibleIds) && !in_array($ticketBranchOrCo, $accessibleIds, true) && !in_array((int) $ticket->company_id, $accessibleIds, true)) {
            return null;
        }

        return $ticket;
    }

    protected function canAccessTicket($user, SupportTicket $ticket): bool
    {
        if ($this->canManageTickets($user, 'view-ticket')) {
            return true;
        }

        return (int) $ticket->employee_id === (int) $user->id
            || $ticket->assignedEmployees->contains('id', $user->id);
    }

    protected function transformTicket(SupportTicket $ticket, bool $withComments = false): array
    {
        $data = [
            'id' => $ticket->id,
            'ticket_code' => $ticket->ticket_code,
            'subject' => $ticket->subject,
            'description' => $ticket->description,
            'ticket_status' => $ticket->ticket_status,
            'ticket_priority' => $ticket->ticket_priority,
            'ticket_note' => $ticket->ticket_note,
            'ticket_remarks' => $ticket->ticket_remarks,
            'ticket_attachment' => $this->attachmentUrl($ticket->ticket_attachment),
            'company_id' => (int) $ticket->company_id,
            'branch_id' => $ticket->branch_id ? (int) $ticket->branch_id : null,
            'company' => $ticket->company ? [
                'id' => $ticket->company->id,
                'company_name' => $ticket->company->company_name,
            ] : null,
            'branch' => $ticket->branch ? [
                'id' => $ticket->branch->id,
                'company_name' => $ticket->branch->company_name,
            ] : null,
            'department_id' => $ticket->department_id ? (int) $ticket->department_id : null,
            'department' => $ticket->department ? [
                'id' => $ticket->department->id,
                'department_name' => $ticket->department->department_name,
            ] : null,
            'employee_id' => $ticket->employee_id ? (int) $ticket->employee_id : null,
            'employee' => $ticket->employee ? [
                'id' => $ticket->employee->id,
                'name' => trim($ticket->employee->first_name . ' ' . $ticket->employee->last_name),
                'staff_id' => $ticket->employee->staff_id,
            ] : null,
            'assigned_employees' => $ticket->assignedEmployees->map(fn ($emp) => [
                'id' => $emp->id,
                'name' => trim($emp->first_name . ' ' . $emp->last_name),
                'staff_id' => $emp->staff_id,
            ])->values(),
            'created_at' => $ticket->getRawOriginal('created_at'),
            'updated_at' => optional($ticket->updated_at)->toIso8601String(),
        ];

        if ($withComments) {
            $comments = TicketComments::with('user:id,first_name,last_name,username')
                ->where('ticket_id', $ticket->id)
                ->orderByDesc('id')
                ->get();

            $data['comments'] = $comments->map(fn ($c) => [
                'id' => $c->id,
                'ticket_id' => (int) $c->ticket_id,
                'user_id' => (int) $c->user_id,
                'user_name' => $c->user ? trim($c->user->first_name . ' ' . $c->user->last_name) : null,
                'ticket_comments' => $c->ticket_comments,
                'created_at' => $c->getRawOriginal('created_at'),
            ])->values();
        }

        return $data;
    }

    /** List support tickets (company/branch scoped, or employee's own/assigned tickets). */
    public function index(Request $request)
    {
        $user = $request->user();
        $accessibleIds = $this->accessibleCompanyIds($user);
        $perPage = min(max((int) $request->query('per_page', 25), 1), 100);

        $query = SupportTicket::with([
            'company:id,company_name',
            'branch:id,company_name',
            'department:id,department_name',
            'employee:id,first_name,last_name,staff_id',
            'assignedEmployees:id,first_name,last_name,staff_id',
        ]);

        if ($request->filled('company_id') || $request->filled('branch_id')) {
            $branchOrCoId = (int) ($request->query('branch_id') ?: $request->query('company_id'));
            if (!in_array($branchOrCoId, $accessibleIds, true)) {
                return response()->json(['status' => false, 'message' => 'Unauthorized branch/company selected.'], 403);
            }
            $query->where(function ($q) use ($branchOrCoId) {
                $q->where('branch_id', $branchOrCoId)
                    ->orWhere(function ($legacy) use ($branchOrCoId) {
                        $legacy->whereNull('branch_id')->where('company_id', $branchOrCoId);
                    })
                    ->orWhere('company_id', $branchOrCoId);
            });
        } elseif (!empty($accessibleIds)) {
            $query->where(function ($q) use ($accessibleIds) {
                $q->whereIn('branch_id', $accessibleIds)
                    ->orWhereIn('company_id', $accessibleIds);
            });
        } else {
            $query->whereRaw('1 = 0');
        }

        if (!$this->canManageTickets($user, 'view-ticket') || $request->boolean('mine_only')) {
            $query->where(function ($q) use ($user) {
                $q->where('employee_id', $user->id)
                    ->orWhereHas('assignedEmployees', fn ($aq) => $aq->where('employees.id', $user->id));
            });
        }

        $rawStatus = $request->query('status', $request->query('ticket_status'));
        if ($rawStatus !== null && trim((string) $rawStatus) !== '' && strtolower(trim((string) $rawStatus)) !== 'all') {
            $statuses = array_filter(array_map(fn ($s) => strtolower(trim($s)), explode(',', (string) $rawStatus)));
            if (!empty($statuses)) {
                $query->whereIn('ticket_status', array_values(array_unique($statuses)));
            }
        }

        $rawPriority = $request->query('priority', $request->query('ticket_priority'));
        if ($rawPriority !== null && trim((string) $rawPriority) !== '') {
            $query->where('ticket_priority', trim((string) $rawPriority));
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', (int) $request->query('department_id'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('ticket_code', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $tickets = $query->orderByDesc('id')->paginate($perPage);
        $tickets->getCollection()->transform(fn (SupportTicket $t) => $this->transformTicket($t));

        return response()->json([
            'status' => true,
            'message' => 'Tickets retrieved successfully.',
            'data' => $tickets->items(),
            'meta' => [
                'current_page' => $tickets->currentPage(),
                'last_page' => $tickets->lastPage(),
                'per_page' => $tickets->perPage(),
                'total' => $tickets->total(),
            ],
        ]);
    }

    /** Create a new support ticket. */
    public function store(Request $request)
    {
        $user = $request->user();
        $employee = Employee::find($user->id);

        $validator = Validator::make($request->all(), [
            'subject' => 'required|string|max:255',
            'ticket_priority' => 'required|string|max:50',
            'description' => 'nullable|string',
            'ticket_note' => 'nullable|string',
            'company_id' => 'nullable|integer|exists:companies,id',
            'department_id' => 'nullable|integer|exists:departments,id',
            'employee_id' => 'nullable|integer|exists:employees,id',
            'ticket_attachment' => 'nullable|file|max:10240|mimes:jpeg,png,jpg,gif,ppt,pptx,doc,docx,pdf',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => 'Validation error', 'errors' => $validator->errors()], 422);
        }

        $accessibleIds = $this->accessibleCompanyIds($user);
        $companyId = $request->filled('company_id')
            ? (int) $request->input('company_id')
            : (int) ($employee?->company_id ?? $user->company_id);

        if (!$companyId || (!empty($accessibleIds) && !in_array($companyId, $accessibleIds, true))) {
            return response()->json(['status' => false, 'message' => 'Selected branch/company is not accessible.'], 403);
        }

        $targetEmployeeId = $this->canManageTickets($user, 'store-ticket') && $request->filled('employee_id')
            ? (int) $request->input('employee_id')
            : (int) ($employee?->id ?? $user->id);

        $targetEmployee = Employee::find($targetEmployeeId);
        $departmentId = $request->filled('department_id')
            ? (int) $request->input('department_id')
            : (int) ($targetEmployee?->department_id ?? 0);

        $resolvedIds = $this->resolveCompanyAndBranch($companyId);

        $data = [
            'ticket_code' => $this->generateTicketCode(),
            'subject' => $request->input('subject'),
            'company_id' => $resolvedIds['company_id'],
            'branch_id' => $resolvedIds['branch_id'],
            'department_id' => $departmentId ?: null,
            'employee_id' => $targetEmployeeId,
            'description' => $request->input('description'),
            'ticket_note' => $request->input('ticket_note'),
            'ticket_status' => 'pending',
            'ticket_priority' => $request->input('ticket_priority'),
        ];

        $file = $request->file('ticket_attachment') ?? $request->file('ticket_attachments');
        if ($file && $file->isValid()) {
            $fileName = time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/ticket_attachments'), $fileName);
            $data['ticket_attachment'] = $fileName;
        }

        $ticket = SupportTicket::create($data);
        $ticket->load([
            'company:id,company_name',
            'department:id,department_name',
            'employee:id,first_name,last_name,staff_id',
            'assignedEmployees:id,first_name,last_name,staff_id',
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Ticket created successfully.',
            'data' => $this->transformTicket($ticket),
        ], 201);
    }

    /** Get full ticket detail (by id or ticket_code) including comments. */
    public function show(Request $request, string $id)
    {
        $user = $request->user();
        $ticket = $this->findScopedTicket($user, $id);

        if (!$ticket || !$this->canAccessTicket($user, $ticket)) {
            return response()->json(['status' => false, 'message' => 'Ticket not found.'], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $this->transformTicket($ticket, true),
        ]);
    }

    /** Update ticket status, remarks, or progress note. */
    public function updateStatus(Request $request, string $id)
    {
        $user = $request->user();
        $ticket = $this->findScopedTicket($user, $id);

        if (!$ticket) {
            return response()->json(['status' => false, 'message' => 'Ticket not found.'], 404);
        }

        $isAuthorized = $this->canManageTickets($user, 'edit-ticket')
            || (int) $ticket->employee_id === (int) $user->id
            || $ticket->assignedEmployees->contains('id', $user->id);

        if (!$isAuthorized) {
            return response()->json(['status' => false, 'message' => 'Unauthorized to update this ticket.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'ticket_status' => 'required|string|in:pending,open,in_progress,in progress,ongoing,closed',
            'ticket_remarks' => 'nullable|string',
            'ticket_note' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => 'Validation error', 'errors' => $validator->errors()], 422);
        }

        $status = strtolower(trim((string) $request->input('ticket_status')));
        if ($status === 'in progress') {
            $status = 'in_progress';
        }

        $ticket->ticket_status = $status;
        if ($request->has('ticket_remarks')) {
            $ticket->ticket_remarks = $request->input('ticket_remarks');
        }
        if ($request->has('ticket_note')) {
            $ticket->ticket_note = $request->input('ticket_note');
        }
        $ticket->save();

        return response()->json([
            'status' => true,
            'message' => 'Ticket status updated successfully.',
            'data' => [
                'id' => $ticket->id,
                'ticket_code' => $ticket->ticket_code,
                'ticket_status' => $ticket->ticket_status,
                'ticket_remarks' => $ticket->ticket_remarks,
                'ticket_note' => $ticket->ticket_note,
                'updated_at' => optional($ticket->updated_at)->toIso8601String(),
            ],
        ]);
    }

    /** Add a progress comment to a ticket. */
    public function addComment(Request $request, string $id)
    {
        $user = $request->user();
        $ticket = $this->findScopedTicket($user, $id);

        if (!$ticket || !$this->canAccessTicket($user, $ticket)) {
            return response()->json(['status' => false, 'message' => 'Ticket not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'ticket_comments' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => 'Validation error', 'errors' => $validator->errors()], 422);
        }

        $comment = TicketComments::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'ticket_comments' => $request->input('ticket_comments'),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Comment added successfully.',
            'data' => [
                'id' => $comment->id,
                'ticket_id' => (int) $comment->ticket_id,
                'user_id' => (int) $comment->user_id,
                'user_name' => trim($user->first_name . ' ' . $user->last_name),
                'ticket_comments' => $comment->ticket_comments,
                'created_at' => $comment->getRawOriginal('created_at'),
            ],
        ], 201);
    }

    /** Update ticket details. */
    public function update(Request $request, string $id)
    {
        $user = $request->user();
        $ticket = $this->findScopedTicket($user, $id);

        if (!$ticket) {
            return response()->json(['status' => false, 'message' => 'Ticket not found.'], 404);
        }

        $isAuthorized = $this->canManageTickets($user, 'edit-ticket')
            || ((int) $ticket->employee_id === (int) $user->id && $ticket->ticket_status === 'pending');

        if (!$isAuthorized) {
            return response()->json(['status' => false, 'message' => 'Unauthorized to update this ticket.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'subject' => 'sometimes|required|string|max:255',
            'ticket_priority' => 'sometimes|required|string|max:50',
            'ticket_status' => 'sometimes|required|string|in:pending,open,in_progress,in progress,ongoing,closed',
            'description' => 'nullable|string',
            'ticket_note' => 'nullable|string',
            'ticket_remarks' => 'nullable|string',
            'ticket_attachment' => 'nullable|file|max:10240|mimes:jpeg,png,jpg,gif,ppt,pptx,doc,docx,pdf',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => 'Validation error', 'errors' => $validator->errors()], 422);
        }

        $updateData = $request->only(['subject', 'ticket_priority', 'description', 'ticket_note', 'ticket_remarks']);
        if ($request->filled('ticket_status')) {
            $status = strtolower(trim((string) $request->input('ticket_status')));
            $updateData['ticket_status'] = $status === 'in progress' ? 'in_progress' : $status;
        }

        $file = $request->file('ticket_attachment') ?? $request->file('ticket_attachments');
        if ($file && $file->isValid()) {
            $fileName = time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/ticket_attachments'), $fileName);
            $updateData['ticket_attachment'] = $fileName;
        }

        $ticket->update($updateData);

        return response()->json([
            'status' => true,
            'message' => 'Ticket updated successfully.',
            'data' => $this->transformTicket($ticket->fresh(['company:id,company_name', 'department:id,department_name', 'employee:id,first_name,last_name,staff_id', 'assignedEmployees:id,first_name,last_name,staff_id'])),
        ]);
    }

    /** Delete a ticket. */
    public function destroy(Request $request, string $id)
    {
        $user = $request->user();
        $ticket = $this->findScopedTicket($user, $id);

        if (!$ticket) {
            return response()->json(['status' => false, 'message' => 'Ticket not found.'], 404);
        }

        $isAuthorized = $this->canManageTickets($user, 'delete-ticket')
            || ((int) $ticket->employee_id === (int) $user->id && $ticket->ticket_status === 'pending');

        if (!$isAuthorized) {
            return response()->json(['status' => false, 'message' => 'Unauthorized to delete this ticket.'], 403);
        }

        $ticket->assignedEmployees()->detach();
        TicketComments::where('ticket_id', $ticket->id)->delete();
        $ticket->delete();

        return response()->json([
            'status' => true,
            'message' => 'Ticket deleted successfully.',
        ]);
    }
}
