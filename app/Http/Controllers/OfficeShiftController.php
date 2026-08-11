<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\OfficeShift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

class OfficeShiftController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display a paginated list of office shifts with weekday and week-rule summaries.
     */
    public function index()
    {
        $this->authorizeAbility('view-office_shift');

        $officeShifts = $this->officeShiftQuery()
            ->with(['company:id,company_name', 'weekdays', 'weekRules'])
            ->latest()
            ->paginate(10);

        return view('timesheet.office_shift.index', compact('officeShifts'));
    }

    /**
     * Show the create form.
     */
    public function create()
    {
        $this->authorizeAbility('store-office_shift');

        $companies = $this->availableCompanies();
        $orderedDays = OfficeShift::orderedDays();
        $weekNumbers = range(1, 5);

        return view('timesheet.office_shift.create', compact('companies', 'orderedDays', 'weekNumbers'));
    }

    /**
     * Persist a shift with weekday timings and week-based off rules.
     */
    public function store(Request $request)
    {
        if (! auth()->user()->can('store-office_shift')) {
            return $this->errorResponse($request, __('You are not authorized'), 403);
        }

        $this->normalizeRequestPayload($request);
        $validator = $this->validator($request);

        if ($validator->fails()) {
            return $this->validationResponse($request, $validator);
        }

        try {
            DB::transaction(function () use ($validator) {
                $validated = $validator->validated();
                $shift = new OfficeShift();

                $this->saveShift($shift, $validated);
            });
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception->getMessage());
        }

        return $this->successResponse($request, __('Office shift created successfully.'));
    }

    /**
     * Load an existing shift with related weekdays and rules for editing.
     */
    public function edit($id)
    {
        $this->authorizeAbility('edit-office_shift');

        $officeShift = $this->findOfficeShift($id);
        $companies = $this->availableCompanies();
        $orderedDays = OfficeShift::orderedDays();
        $weekNumbers = range(1, 5);

        return view('timesheet.office_shift.edit', compact('officeShift', 'companies', 'orderedDays', 'weekNumbers'));
    }

    /**
     * Update a shift and resync weekday timings and week-based rules.
     */
    public function update(Request $request, $id)
    {
        if (! auth()->user()->can('edit-office_shift')) {
            return $this->errorResponse($request, __('You are not authorized'), 403);
        }

        $officeShift = $this->findOfficeShift($id);
        $this->normalizeRequestPayload($request);
        $validator = $this->validator($request, $officeShift);

        if ($validator->fails()) {
            return $this->validationResponse($request, $validator);
        }

        try {
            DB::transaction(function () use ($officeShift, $validator) {
                $validated = $validator->validated();
                $this->saveShift($officeShift, $validated);
            });
        } catch (Throwable $exception) {
            return $this->errorResponse($request, $exception->getMessage());
        }

        return $this->successResponse($request, __('Office shift updated successfully.'));
    }

    /**
     * Compatibility endpoint for the legacy POST update route.
     */
    public function updateLegacy(Request $request)
    {
        return $this->update($request, $request->input('hidden_id'));
    }

    /**
     * Delete the selected office shift. Related weekdays and rules are removed
     * by the foreign key cascade.
     */
    public function destroy($id)
    {
        if (! auth()->user()->can('delete-office_shift')) {
            return $this->errorResponse(request(), __('You are not authorized'), 403);
        }

        $officeShift = $this->findOfficeShift($id);
        $officeShift->delete();

        return $this->successResponse(request(), __('Office shift deleted successfully.'));
    }

    /**
     * Compatibility endpoint for the legacy GET delete route.
     */
    public function destroyLegacy($id)
    {
        return $this->destroy($id);
    }

    /**
     * Compatibility endpoint for the legacy bulk delete action.
     */
    public function delete_by_selection(Request $request)
    {
        if (! auth()->user()->can('delete-office_shift')) {
            return response()->json(['error' => __('You are not authorized')], 403);
        }

        $ids = collect($request->input('officeShiftIdArray', []))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->values();

        if ($ids->isEmpty()) {
            return response()->json(['error' => __('Please select at least one shift.')], 422);
        }

        $deleted = $this->officeShiftQuery()->whereIn('id', $ids)->delete();

        return response()->json([
            'success' => trans_choice('{1} 1 office shift deleted successfully.|[2,*] :count office shifts deleted successfully.', $deleted, ['count' => $deleted]),
        ]);
    }

    /**
     * Build the validator for both store and update requests.
     */
    private function validator(Request $request, ?OfficeShift $officeShift = null)
    {
        $companyIds = $this->availableCompanies()->pluck('id')->all();

        $validator = Validator::make($request->all(), [
            'company_id' => ['required', Rule::in($companyIds)],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('office_shifts', 'name')
                    ->where(fn ($query) => $query->where('company_id', $request->input('company_id')))
                    ->ignore($officeShift?->id),
            ],
            'is_default' => ['nullable', 'boolean'],
            'weekdays' => ['required', 'array', 'size:7'],
            'weekdays.*.day_of_week' => ['required', 'integer', 'between:0,6', 'distinct'],
            'weekdays.*.in_time' => ['nullable', 'date_format:H:i'],
            'weekdays.*.out_time' => ['nullable', 'date_format:H:i'],
            'weekdays.*.is_off' => ['nullable', 'boolean'],
            'week_rules' => ['nullable', 'array'],
            'week_rules.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'week_rules.*.week_of_month' => ['required', 'integer', 'between:1,5'],
            'week_rules.*.is_off' => ['nullable', 'boolean'],
        ], [
            'name.unique' => __('The shift name has already been used for the selected company.'),
        ]);

        $validator->after(function ($validator) use ($request) {
            $seenRules = [];

            foreach ($request->input('weekdays', []) as $index => $weekday) {
                $isOff = (bool) ($weekday['is_off'] ?? false);
                $inTime = $weekday['in_time'] ?? null;
                $outTime = $weekday['out_time'] ?? null;

                if (! $isOff && (blank($inTime) || blank($outTime))) {
                    $validator->errors()->add("weekdays.$index.in_time", __('Working days require both in time and out time.'));
                }
            }

            foreach ($request->input('week_rules', []) as $index => $rule) {
                $compositeKey = ($rule['day_of_week'] ?? 'x') . '-' . ($rule['week_of_month'] ?? 'x');

                if (in_array($compositeKey, $seenRules, true)) {
                    $validator->errors()->add("week_rules.$index.day_of_week", __('Each week/day rule combination may only appear once.'));
                }

                $seenRules[] = $compositeKey;
            }
        });

        return $validator;
    }

    /**
     * Save the main shift record and replace its related weekday/rule records.
     */
    private function saveShift(OfficeShift $officeShift, array $validated): void
    {
        if (! empty($validated['is_default'])) {
            OfficeShift::query()
                ->where('company_id', $validated['company_id'])
                ->when($officeShift->exists, fn ($query) => $query->where('id', '!=', $officeShift->id))
                ->update(['is_default' => false]);
        }

        $officeShift->fill([
            'name' => $validated['name'],
            'company_id' => $validated['company_id'],
            'is_default' => (bool) ($validated['is_default'] ?? false),
        ])->save();

        $officeShift->weekdays()->delete();
        $officeShift->weekdays()->createMany(
            collect($validated['weekdays'])
                ->sortBy('day_of_week')
                ->map(function (array $weekday) {
                    $isOff = (bool) ($weekday['is_off'] ?? false);

                    return [
                        'day_of_week' => (int) $weekday['day_of_week'],
                        'in_time' => $isOff ? null : ($weekday['in_time'] ?? null),
                        'out_time' => $isOff ? null : ($weekday['out_time'] ?? null),
                        'is_off' => $isOff,
                    ];
                })
                ->values()
                ->all()
        );

        $officeShift->weekRules()->delete();
        $officeShift->weekRules()->createMany(
            collect($validated['week_rules'] ?? [])
                ->sortBy([
                    ['day_of_week', 'asc'],
                    ['week_of_month', 'asc'],
                ])
                ->map(fn (array $rule) => [
                    'day_of_week' => (int) $rule['day_of_week'],
                    'week_of_month' => (int) $rule['week_of_month'],
                    'is_off' => (bool) ($rule['is_off'] ?? false),
                ])
                ->values()
                ->all()
        );
    }

    /**
     * Limit office shift access to the logged-in user's companies.
     */
    private function officeShiftQuery()
    {
        return OfficeShift::query()->whereIn('company_id', $this->availableCompanies()->pluck('id'));
    }

    /**
     * Resolve companies available to the current user.
     */
    private function availableCompanies()
    {
        $user = auth()->user();

        if ($user->company_id) {
            return Company::query()
                ->where('id', $user->company_id)
                ->orderBy('company_name')
                ->get(['id', 'company_name']);
        }

        if ($user->id) {
            $companies = Company::query()
                ->where('user_id', $user->id)
                ->orderBy('company_name')
                ->get(['id', 'company_name']);

            if ($companies->isNotEmpty()) {
                return $companies;
            }
        }

        return Company::query()->orderBy('company_name')->get(['id', 'company_name']);
    }

    private function findOfficeShift($id): OfficeShift
    {
        return $this->officeShiftQuery()
            ->with(['company:id,company_name', 'weekdays', 'weekRules'])
            ->findOrFail($id);
    }

    /**
     * Accept both the new field names and the old office_shift payload shape.
     */
    private function normalizeRequestPayload(Request $request): void
    {
        $request->merge([
            'name' => $request->input('name', $request->input('shift_name')),
            'is_default' => $request->input('is_default', $request->input('default_shift', 0)),
            'weekdays' => $request->input('weekdays', $request->input('days', [])),
        ]);
    }

    private function authorizeAbility(string $ability): void
    {
        abort_unless(auth()->user()->can($ability), 403, __('You are not authorized'));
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

        return redirect()->route('office-shifts.index')->with('success', $message);
    }

    private function errorResponse(Request $request, string $message, int $status = 500)
    {
        if ($request->ajax()) {
            return response()->json(['error' => $message], $status);
        }

        return redirect()->back()->with('error', $message)->withInput();
    }
}
