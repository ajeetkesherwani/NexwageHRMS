<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\Attendance;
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

        if (request()->ajax()) {
            $query = OvertimeRequest::with(['employee:id,first_name,last_name,company_id', 'attendance', 'approver:id,username'])
                ->whereHas('employee');

            // Company-scoped for non-admins
            if ($loggedUser->company_id) {
                $query->whereHas('employee', function ($q) use ($loggedUser) {
                    $q->where('company_id', $loggedUser->company_id);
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
            ->get();

        return view('timesheet.overtime.index', compact('employees'));
    }

    /**
     * Approve an overtime request.
     */
    public function approve(Request $request, $id)
    {
        $this->authorize('approve-overtime');

        $overtime = OvertimeRequest::findOrFail($id);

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

        $overtime = OvertimeRequest::findOrFail($id);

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

        $ids = $request->ids ?? [];
        if (empty($ids)) {
            return response()->json(['error' => 'No items selected.'], 422);
        }

        OvertimeRequest::whereIn('id', $ids)
            ->where('status', 'pending')
            ->update([
                'status'      => 'approved',
                'approved_by' => auth()->id(),
                'updated_at'  => now(),
            ]);

        // Update attendance records too
        $attendanceIds = OvertimeRequest::whereIn('id', $ids)->pluck('attendance_id');
        Attendance::whereIn('id', $attendanceIds)->update(['overtime_status' => 'approved']);

        return response()->json(['success' => count($ids) . ' overtime request(s) approved.']);
    }
}
