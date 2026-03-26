<?php

namespace App\Http\Controllers;

use App\Models\OfficeShift;
use App\Models\OfficeShiftDay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Throwable;

class OfficeShiftDayController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth']);
    }

    public function index()
    {
        if (! auth()->user()->can('view-office_shift_day')) {
            return abort(403, __('You are not authorized'));
        }

        if (request()->ajax()) {
            $shiftDays = OfficeShiftDay::with(['shift.company'])
                ->orderBy('shift_id')
                ->orderByRaw('CASE day_of_week WHEN 1 THEN 1 WHEN 2 THEN 2 WHEN 3 THEN 3 WHEN 4 THEN 4 WHEN 5 THEN 5 WHEN 6 THEN 6 WHEN 0 THEN 7 END')
                ->get();

            return datatables()->of($shiftDays)
                ->setRowId(fn (OfficeShiftDay $shiftDay) => $shiftDay->id)
                ->addColumn('shift_name', fn (OfficeShiftDay $shiftDay) => optional($shiftDay->shift)->shift_name ?? '')
                ->addColumn('company', fn (OfficeShiftDay $shiftDay) => optional(optional($shiftDay->shift)->company)->company_name ?? '')
                ->addColumn('day_label', fn (OfficeShiftDay $shiftDay) => __(OfficeShift::dayLabel($shiftDay->day_of_week)))
                ->editColumn('in_time', fn (OfficeShiftDay $shiftDay) => $shiftDay->is_off ? '---' : ($shiftDay->in_time ?: '---'))
                ->editColumn('out_time', fn (OfficeShiftDay $shiftDay) => $shiftDay->is_off ? '---' : ($shiftDay->out_time ?: '---'))
                ->addColumn('status_badge', function (OfficeShiftDay $shiftDay) {
                    return $shiftDay->is_off
                        ? '<span class="badge badge-warning">' . __('Off') . '</span>'
                        : '<span class="badge badge-success">' . __('Working') . '</span>';
                })
                ->addColumn('action', fn (OfficeShiftDay $shiftDay) => $this->renderScheduleActions($shiftDay->shift_id))
                ->rawColumns(['status_badge', 'action'])
                ->make(true);
        }

        return view('timesheet.office_shift_days.index');
    }

    public function create()
    {
        if (! auth()->user()->can('store-office_shift_day')) {
            return abort(403, __('You are not authorized'));
        }

        $shifts = OfficeShift::with('company:id,company_name')->get();
        $orderedDays = OfficeShift::orderedDays();

        return view('timesheet.office_shift_days.create', compact('shifts', 'orderedDays'));
    }

    public function store(Request $request)
    {
        if (! auth()->user()->can('store-office_shift_day')) {
            return $this->errorResponse($request, __('You are not authorized'), 403);
        }

        $request->merge([
            'shift_id' => $request->input('shift_id', $request->input('office_shift_id')),
        ]);

        $validator = $this->scheduleValidator($request);

        if ($validator->fails()) {
            return $this->validationResponse($request, $validator);
        }

        try {
            DB::transaction(function () use ($request) {
                $shift = OfficeShift::findOrFail($request->shift_id);
                $this->syncShiftDays($shift, $request->input('days', []));
            });

            return $this->successResponse($request, __('Office Shift Days created successfully.'));
        } catch (Throwable $e) {
            return $this->errorResponse($request, $e->getMessage());
        }
    }

    public function edit($id)
    {
        if (! auth()->user()->can('edit-office_shift_day')) {
            return abort(403, __('You are not authorized'));
        }

        $officeShift = OfficeShift::with(['company:id,company_name', 'days'])->findOrFail($id);
        $shifts = OfficeShift::with('company:id,company_name')->get();
        $orderedDays = OfficeShift::orderedDays();
        $daysByDay = $officeShift->daysByWeek();

        return view('timesheet.office_shift_days.edit', compact('officeShift', 'shifts', 'orderedDays', 'daysByDay'));
    }

    public function update(Request $request, $id)
    {
        if (! auth()->user()->can('edit-office_shift_day')) {
            return $this->errorResponse($request, __('You are not authorized'), 403);
        }

        $request->merge([
            'shift_id' => $request->input('shift_id', $request->input('office_shift_id', $id)),
        ]);

        $validator = $this->scheduleValidator($request);

        if ($validator->fails()) {
            return $this->validationResponse($request, $validator);
        }

        try {
            DB::transaction(function () use ($request) {
                $shift = OfficeShift::findOrFail($request->shift_id);
                $this->syncShiftDays($shift, $request->input('days', []));
            });

            return $this->successResponse($request, __('Office Shift Days updated successfully.'));
        } catch (Throwable $e) {
            return $this->errorResponse($request, $e->getMessage());
        }
    }

    public function destroy($id)
    {
        if (! auth()->user()->can('delete-office_shift_day')) {
            return $this->errorResponse(request(), __('You are not authorized'), 403);
        }

        OfficeShiftDay::where('shift_id', $id)->delete();

        return $this->successResponse(request(), __('Office Shift schedule deleted successfully.'));
    }

    public function delete_by_selection(Request $request)
    {
        if (! auth()->user()->can('delete-office_shift_day')) {
            return response()->json(['error' => __('You are not authorized')], 403);
        }

        $shiftIds = collect($request->officeShiftIdArray ?? $request->officeShiftDayIdArray ?? [])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->values();

        if ($shiftIds->isEmpty()) {
            return response()->json(['error' => __('Please select at least one schedule.')]);
        }

        OfficeShiftDay::whereIn('shift_id', $shiftIds)->delete();

        return response()->json(['success' => __('Multi Delete', ['key' => __('Office Shift Days')])]);
    }

    private function scheduleValidator(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'shift_id' => 'required|exists:office_shifts,id',
            'days' => 'required|array|min:1',
            'days.*.day_of_week' => 'required|integer|between:0,6|distinct',
            'days.*.in_time' => 'nullable|string|max:20',
            'days.*.out_time' => 'nullable|string|max:20',
            'days.*.is_off' => 'nullable|boolean',
        ]);

        $validator->after(function ($validator) use ($request) {
            foreach ($request->input('days', []) as $index => $day) {
                $isOff = (int) ($day['is_off'] ?? 0) === 1;

                if (! $isOff && (blank($day['in_time'] ?? null) || blank($day['out_time'] ?? null))) {
                    $validator->errors()->add("days.$index", __('In time and out time are required for working days.'));
                }
            }
        });

        return $validator;
    }

    private function syncShiftDays(OfficeShift $shift, array $days): void
    {
        $shift->days()->delete();
        $shift->days()->createMany(
            collect($days)
                ->map(function (array $day) {
                    $isOff = (int) ($day['is_off'] ?? 0) === 1;

                    return [
                        'day_of_week' => (int) $day['day_of_week'],
                        'in_time' => $isOff ? null : ($day['in_time'] ?? null),
                        'out_time' => $isOff ? null : ($day['out_time'] ?? null),
                        'is_off' => $isOff,
                    ];
                })
                ->sortBy(fn (array $day) => array_search($day['day_of_week'], OfficeShift::DAY_ORDER, true))
                ->values()
                ->all()
        );
    }

    private function renderScheduleActions(int $shiftId): string
    {
        $buttons = '';

        if (auth()->user()->can('edit-office_shift_day')) {
            $buttons .= '<a class="btn btn-primary btn-sm" href="' . route('office_shift_days.edit', $shiftId) . '">' . __('Edit Schedule') . '</a>';
            $buttons .= '&nbsp;&nbsp;';
        }

        if (auth()->user()->can('delete-office_shift_day')) {
            $buttons .= '<button type="button" class="btn btn-danger btn-sm delete-schedule" data-id="' . $shiftId . '">' . __('Delete Schedule') . '</button>';
        }

        return $buttons;
    }

    private function validationResponse(Request $request, $validator)
    {
        if ($request->ajax()) {
            return response()->json(['errors' => $validator->errors()->all()], 422);
        }

        return redirect()->back()->withErrors($validator)->withInput();
    }

    private function successResponse(Request $request, string $message)
    {
        if ($request->ajax()) {
            return response()->json(['success' => $message]);
        }

        return redirect()->route('office_shift_days.index')->with('success', $message);
    }

    private function errorResponse(Request $request, string $message, int $status = 500)
    {
        if ($request->ajax()) {
            return response()->json(['error' => $message], $status);
        }

        return redirect()->back()->with('error', $message);
    }
}
