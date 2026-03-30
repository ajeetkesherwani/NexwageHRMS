<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\leave;
use App\Models\Task;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReportController extends Controller
{
    /**
     * Get Monthly Report Summary
     *
     * @queryParam month int optional Month (1-12). Defaults to current.
     * @queryParam year  int optional Year (e.g. 2026). Defaults to current.
     */
    public function monthlySummary(Request $request)
    {
        $user = $request->user();
        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);

        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        // Optimized: Fetch all relevant data for the month in one go
        $employee = Employee::with([
            'officeShift',
            'employeeAttendance' => function ($query) use ($startDate, $endDate) {
                $query->whereBetween('attendance_date', [$startDate->toDateString(), $endDate->toDateString()]);
            },
            'employeeLeave' => function ($query) use ($startDate, $endDate) {
                $query->where(function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('start_date', [$startDate->toDateString(), $endDate->toDateString()])
                      ->orWhereBetween('end_date', [$startDate->toDateString(), $endDate->toDateString()])
                      ->orWhere(function ($sq) use ($startDate, $endDate) {
                          $sq->where('start_date', '<=', $startDate->toDateString())
                             ->where('end_date', '>=', $endDate->toDateString());
                      });
                })->where('status', 'approved');
            },
            'company.companyHolidays' => function ($query) use ($startDate, $endDate) {
                $query->where(function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('start_date', [$startDate->toDateString(), $endDate->toDateString()])
                      ->orWhereBetween('end_date', [$startDate->toDateString(), $endDate->toDateString()]);
                });
            }
        ])->find($user->id);

        if (!$employee) {
            return response()->json(['status' => false, 'message' => 'Employee not found'], 404);
        }

        $summary = [
            'total_days' => $startDate->daysInMonth,
            'working_days' => 0,
            'present' => 0,
            'absent' => 0,
            'leave' => 0,
            'holiday' => 0,
            'off_day' => 0,
        ];

        $attendances = $employee->employeeAttendance->groupBy(function ($item) {
            return Carbon::parse($item->getRawOriginal('attendance_date'))->toDateString();
        });

        $leaves = $employee->employeeLeave;
        $holidays = $employee->company->companyHolidays ?? collect();
        $shift = $employee->officeShift;

        $period = CarbonPeriod::create($startDate, $endDate);

        foreach ($period as $date) {
            $dateStr = $date->toDateString();
            $dayName = strtolower($date->format('l'));
            $shiftInAttr = $dayName . '_in';

            // 1. Check if Off Day
            if (!$shift || empty($shift->$shiftInAttr)) {
                $summary['off_day']++;
                continue;
            }

            $summary['working_days']++;

            // 2. Check Present
            if (isset($attendances[$dateStr])) {
                $summary['present']++;
            } else {
                // 3. Check Holiday
                $isHoliday = $holidays->contains(function ($h) use ($dateStr) {
                    return $dateStr >= $h->getRawOriginal('start_date') && $dateStr <= $h->getRawOriginal('end_date');
                });

                if ($isHoliday) {
                    $summary['holiday']++;
                } else {
                    // 4. Check Leave
                    $isOnLeave = $leaves->contains(function ($l) use ($dateStr) {
                        return $dateStr >= $l->getRawOriginal('start_date') && $dateStr <= $l->getRawOriginal('end_date');
                    });

                    if ($isOnLeave) {
                        $summary['leave']++;
                    } else {
                        // 5. Absent
                        $summary['absent']++;
                    }
                }
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Monthly attendance summary retrieved successfully.',
            'data' => $summary
        ]);
    }

    /**
     * Get Date-wise Attendance List
     *
     * @queryParam from_date string required Start date (Y-m-d).
     * @queryParam to_date   string required End date (Y-m-d).
     */
    public function dateWiseAttendance(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'from_date' => 'required|date_format:Y-m-d',
            'to_date' => 'required|date_format:Y-m-d|after_or_equal:from_date',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => 'Validation error', 'errors' => $validator->errors()], 422);
        }

        $user = $request->user();
        $from = $request->from_date;
        $to = $request->to_date;

        $employee = Employee::with([
            'officeShift',
            'employeeAttendance' => function ($query) use ($from, $to) {
                $query->whereBetween('attendance_date', [$from, $to]);
            },
            'employeeLeave' => function ($query) use ($from, $to) {
                $query->where('status', 'approved')
                      ->where(function($q) use ($from, $to) {
                          $q->whereBetween('start_date', [$from, $to])
                            ->orWhereBetween('end_date', [$from, $to]);
                      });
            },
            'company.companyHolidays' => function ($query) use ($from, $to) {
                $query->whereBetween('start_date', [$from, $to])
                      ->orWhereBetween('end_date', [$from, $to]);
            }
        ])->find($user->id);

        $attendances = $employee->employeeAttendance->groupBy(function ($item) {
            return Carbon::parse($item->getRawOriginal('attendance_date'))->toDateString();
        });

        $period = CarbonPeriod::create($from, $to);
        $report = [];

        foreach ($period as $date) {
            $dateStr = $date->toDateString();
            $dayName = strtolower($date->format('l'));
            $shiftInAttr = $dayName . '_in';

            $status = 'Absent';
            $checkIn = '---';
            $checkOut = '---';
            $workHours = '00:00';

            if (!$employee->officeShift || empty($employee->officeShift->$shiftInAttr)) {
                $status = 'Off Day';
            } elseif (isset($attendances[$dateStr])) {
                $dayRecords = $attendances[$dateStr];
                $status = 'Present';
                $checkIn = $dayRecords->first()->clock_in;
                $checkOut = $dayRecords->last()->clock_out ?? '---';

                $totalMinutes = 0;
                foreach ($dayRecords as $rec) {
                    if ($rec->total_work) {
                        sscanf($rec->total_work, '%d:%d', $h, $m);
                        $totalMinutes += ($h * 60) + $m;
                    }
                }
                $workHours = sprintf('%02d:%02d', intdiv($totalMinutes, 60), $totalMinutes % 60);
            } else {
                $isHoliday = $employee->company->companyHolidays->contains(function ($h) use ($dateStr) {
                    return $dateStr >= $h->getRawOriginal('start_date') && $dateStr <= $h->getRawOriginal('end_date');
                });

                if ($isHoliday) {
                    $status = 'Holiday';
                } else {
                    $isOnLeave = $employee->employeeLeave->contains(function ($l) use ($dateStr) {
                        return $dateStr >= $l->getRawOriginal('start_date') && $dateStr <= $l->getRawOriginal('end_date');
                    });
                    if ($isOnLeave) {
                        $status = 'Leave';
                    }
                }
            }

            $report[] = [
                'date' => $dateStr,
                'status' => $status,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'work_hours' => $workHours,
            ];
        }

        return response()->json([
            'status' => true,
            'message' => 'Date-wise attendance retrieved successfully.',
            'data' => $report
        ]);
    }

    /**
     * Get Daily Activity Report
     *
     * @queryParam date string required Date (Y-m-d).
     */
    public function dailyReport(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'date' => 'required|date_format:Y-m-d',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => 'Validation error', 'errors' => $validator->errors()], 422);
        }

        $user = $request->user();
        $dateStr = $request->date;

        $records = Attendance::where('employee_id', $user->id)
            ->whereDate('attendance_date', $dateStr)
            ->get();

        $tasks = Task::whereHas('assignedEmployees', function ($q) use ($user) {
                $q->where('employees.id', $user->id);
            })
            ->where(function ($q) use ($dateStr) {
                $q->whereDate('start_date', '<=', $dateStr)
                  ->whereDate('end_date', '>=', $dateStr);
            })
            ->get(['id', 'task_name', 'task_status', 'task_progress', 'description']);

        return response()->json([
            'status' => true,
            'message' => 'Daily activity report for ' . $dateStr,
            'data' => [
                'attendance_logs' => $records,
                'tasks' => $tasks,
                // Add more daily activity fields if needed (e.g. notes, work reports)
            ]
        ]);
    }
}
