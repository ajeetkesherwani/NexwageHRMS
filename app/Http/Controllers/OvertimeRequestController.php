<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\Attendance;
use App\Models\Company;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use App\Notifications\OvertimeStatusNotification;

class OvertimeRequestController extends Controller
{
    /**
     * List all overtime requests – paginated, with filters.
     * Accessible by manager/admin.
     */
    public function index(Request $request)
    {
        $loggedUser = auth()->user();
        $companyIds = $this->visibleCompanyIds($loggedUser);

        if (request()->ajax()) {
            $query = OvertimeRequest::with(['employee:id,first_name,last_name,company_id', 'attendance', 'approver:id,username'])
                ->whereHas('employee');

            if ($companyIds !== null) {
                $query->whereHas('employee', function ($q) use ($loggedUser) {
                    $this->applyCompanyScope($q, $loggedUser);
                });
            }

            if ($request->status) {
                $query->where('status', $request->status);
            }
            if ($request->employee_id) {
                $query->where('employee_id', $request->employee_id);
            }

            return datatables()->of($query)
                ->setRowId('id')
                ->addColumn('employee_name', fn($row) => $row->employee->full_name ?? '---')
                ->addColumn('attendance_date', fn($row) => $row->attendance?->attendance_date ?? '---')
                ->addColumn('clock_in', fn($row) => $row->attendance?->clock_in ?? '---')
                ->addColumn('clock_out', fn($row) => $row->attendance?->clock_out ?? '---')
                ->addColumn('hours', fn($row) => number_format($row->hours, 2) . ' hrs')
                ->addColumn('status_badge', function ($row) {
                    $map = [
                        'pending'  => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                    ];
                    $color = $map[$row->status] ?? 'secondary';
                    return "<span class=\"badge badge-{$color}\">" . ucfirst($row->status) . "</span>";
                })
                ->addColumn('action', function ($row) use ($loggedUser) {
                    $html = '';
                    if ($row->status === 'pending' && $loggedUser->can('approve-overtime')) {
                        $html .= "<button class=\"btn btn-xs btn-success approve-btn\" data-id=\"{$row->id}\">Approve</button> ";
                        $html .= "<button class=\"btn btn-xs btn-danger reject-btn\" data-id=\"{$row->id}\">Reject</button>";
                    }
                    return $html;
                })
                ->rawColumns(['status_badge', 'action'])
                ->make(true);
        }

        $employees = Employee::select('id', 'first_name', 'last_name')
            ->where('is_active', 1)
            ->whereNull('exit_date')
            ->when($companyIds !== null, function ($query) use ($loggedUser) {
                $this->applyCompanyScope($query, $loggedUser);
            })
            ->get();

        return view('timesheet.overtime.index', compact('employees'));
    }

    /**
     * Approve an overtime request.
     */
    public function approve(Request $request, $id)
    {
        $this->authorize('approve-overtime');

        $overtime = $this->scopedOvertimeRequests(OvertimeRequest::query(), auth()->user())->findOrFail($id);

        if ($overtime->status !== 'pending') {
            return response()->json(['error' => 'Already processed.'], 422);
        }

        $overtime->update([
            'status'      => 'approved',
            'approved_by' => auth()->id(),
        ]);

        // Sync overtime_status on attendance record
        if ($overtime->attendance_id) {
            Attendance::where('id', $overtime->attendance_id)
                ->update(['overtime_status' => 'approved']);
        }

        // Notify employee (optional – silently skips if notification class not wired)
        try {
            $overtime->employee?->notify(new OvertimeStatusNotification($overtime));
        } catch (\Exception $e) {
            // Notification is optional; don't break the flow
        }

        return response()->json(['success' => __('Overtime approved successfully.')]);
    }

    /**
     * Reject an overtime request.
     */
    public function reject(Request $request, $id)
    {
        $this->authorize('approve-overtime');

        $overtime = $this->scopedOvertimeRequests(OvertimeRequest::query(), auth()->user())->findOrFail($id);

        if ($overtime->status !== 'pending') {
            return response()->json(['error' => 'Already processed.'], 422);
        }

        $overtime->update([
            'status'      => 'rejected',
            'approved_by' => auth()->id(),
        ]);

        if ($overtime->attendance_id) {
            Attendance::where('id', $overtime->attendance_id)
                ->update(['overtime_status' => 'rejected']);
        }

        try {
            $overtime->employee?->notify(new OvertimeStatusNotification($overtime));
        } catch (\Exception $e) {}

        return response()->json(['success' => __('Overtime rejected.')]);
    }

    /**
     * Bulk approve selected overtime requests.
     */
    public function bulkApprove(Request $request)
    {
        $this->authorize('approve-overtime');

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct'],
        ]);

        $approvedCount = DB::transaction(function () use ($validated) {
            $requests = $this->scopedOvertimeRequests(OvertimeRequest::query(), auth()->user())
                ->whereIn('id', $validated['ids'])
                ->where('status', 'pending')
                ->get(['id', 'attendance_id']);

            if ($requests->isEmpty()) {
                return 0;
            }

            OvertimeRequest::whereIn('id', $requests->pluck('id'))
                ->update([
                    'status' => 'approved',
                    'approved_by' => auth()->id(),
                    'updated_at' => now(),
                ]);
            Attendance::whereIn('id', $requests->pluck('attendance_id')->filter())
                ->update(['overtime_status' => 'approved']);

            return $requests->count();
        });

        return response()->json(['success' => $approvedCount . ' overtime request(s) approved.']);
    }

    private function scopedOvertimeRequests($query, $user)
    {
        $companyIds = $this->visibleCompanyIds($user);

        if ($companyIds === null) {
            return $query;
        }

        return $query->whereHas('employee', function ($employeeQuery) use ($companyIds) {
            $employeeQuery->whereIn('company_id', $companyIds);
        });
    }

    private function visibleCompanyIds($user): ?array
    {
        if ((int) $user->role_users_id === 1 && !$user->company_id) {
            return null;
        }

        if ($user->company_id) {
            $ids = Company::accessibleIds($user);
            if ($user->userType === 'company') {
                $ids[] = (int) $user->company_id;
            }
            return array_values(array_unique(array_map('intval', $ids)));
        }

        return Company::where('user_id', $user->id)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function applyCompanyScope($query, $user): void
    {
        $companyIds = $this->visibleCompanyIds($user);
        if ($companyIds !== null) {
            $query->whereIn('company_id', $companyIds);
        }
    }
}
