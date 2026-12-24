<?php

namespace App\Http\Controllers\Variables;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\LeaveType;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeLeaveAllocation;
use App\Models\EmployeeLeaveBalance;
use App\Models\EmployeeLeaveTypeDetail;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LeaveTypeController extends Controller
{
    use \App\Http\traits\LeaveTypeDataManageTrait;

    public function syncBalances(Request $request)
    {
        $before = DB::table('employee_leave_balances')->count();
        \Illuminate\Support\Facades\Artisan::call('hrms:sync-leave-balances');
        $after = DB::table('employee_leave_balances')->count();
        $updatedCount = max(0, $after - $before);

        $message = __(':count employee leave balance(s) updated.', ['count' => $updatedCount]);

        if ($request->ajax()) {
            return response()->json(['success' => $message, 'count' => $updatedCount]);
        }

        return redirect()->back()->with('success_message', $message);
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = LeaveType::with('company:id,company_name')
                ->select(['id', 'company_id', 'leave_type', 'allocated_day', 'leave_code', 'max_per_month', 'is_paid', 'allow_exceed']);
            if (auth()->check() && auth()->user()->company_id) {
                $ids = Company::accessibleIds(auth()->user());
                if (auth()->user()->userType === 'company') {
                    $ids[] = auth()->user()->company_id;
                }
                $query->whereIn('company_id', array_unique($ids));
            }
            $data = $query->get();

            return datatables()->of($data)
                ->setRowId(function ($data) {
                    return $data->id;
                })
                ->addColumn('leave_name', function ($data) {
                    return $data->leave_type;
                })
                ->addColumn('leave_code', function ($data) {
                    return $data->leave_code ?: 'N/A';
                })
                ->addColumn('leave_per_year', function ($data) {
                    return $data->allocated_day === null ? 'N/A' : number_format((float) $data->allocated_day, 2, '.', '');
                })
                ->addColumn('max_per_month', function ($data) {
                    return $data->max_per_month === null ? 'N/A' : number_format((float) $data->max_per_month, 2, '.', '');
                })
                ->addColumn('is_paid_badge', function ($data) {
                    return $data->is_paid ? '<span class="badge badge-success">' . __('Yes') . '</span>' : '<span class="badge badge-danger">' . __('No') . '</span>';
                })
                ->addColumn('allow_exceed_badge', function ($data) {
                    return $data->allow_exceed ? '<span class="badge badge-success">' . __('Yes') . '</span>' : '<span class="badge badge-danger">' . __('No') . '</span>';
                })
                ->addColumn('company', function ($data) {
                    return $data->company->company_name ?? '';
                })
                ->addColumn('action', function ($data) {
                    if (! auth()->user()->can('access-variable_type')) {
                        return '';
                    }

                    $button = '<button type="button" name="edit" id="' . $data->id . '" class="leave_edit btn btn-primary btn-sm"><i class="dripicons-pencil"></i></button>';
                    $button .= '&nbsp;&nbsp;';

                    if ($data->leave_type !== 'Others') {
                        $button .= '<button type="button" name="delete" id="' . $data->id . '" class="leave_delete btn btn-danger btn-sm"><i class="dripicons-trash"></i></button>';
                    }

                    return $button;
                })
                ->rawColumns(['action', 'is_paid_badge', 'allow_exceed_badge'])
                ->make(true);
        }

        // $companies = Company::select('id', 'company_name')->get();
        $logged_user = auth()->user();
        if ($logged_user->company_id) {
            $companies = Company::accessibleIds($logged_user);
        } else {
            $companies = Company::where('user_id', $logged_user->id)
                ->pluck('id')
                ->toArray();
        }
        
        $query = LeaveType::with('company');
        
        if ($request->has('company_id') && $request->company_id != '') {
            $query->where('company_id', $request->company_id);
        }

        $leaveTypes = $query->paginate(15);
        
        return view('leave_types.index', compact('leaveTypes', 'companies'));
    }

    public function create()
    {
        $companies = Company::select('id', 'company_name')->get();
        return view('leave_types.create', compact('companies'));
    }

    public function store(Request $request)
    {
        $this->normalizeLeaveTypeInputs($request);

        $validated = $request->validate([ 
            'company_id' => 'nullable|exists:companies,id',
            'leave_type' => 'required|string|max:255',
            'leave_code' => 'nullable|string|max:50',
            'allocated_day' => 'nullable|numeric|min:0',
            'max_per_month' => 'nullable|numeric|min:0',
            'max_consecutive_days' => 'nullable|integer|min:1',
            'applicable_gender' => 'nullable|in:all,male,female',
            'allocation_frequency' => 'required|in:onboarding,monthly,quarterly,yearly',
            'allocation_value' => 'required|numeric|min:0',
            'pro_rata_applicable' => 'nullable|in:0,1',
            'is_accrual_based' => 'nullable|in:0,1',
            'accrual_per_month' => 'nullable|numeric|min:0',
            'carry_forward_allowed' => 'nullable|in:0,1',
            'max_carry_forward' => 'nullable|numeric|min:0',
            'is_paid' => 'nullable|boolean',
            'allow_exceed' => 'nullable|boolean',
            'is_system_generated' => 'nullable|boolean',
            'allow_half_day' => 'nullable|boolean',
            'requires_approval' => 'nullable|boolean',
            'allocation_day' => 'nullable|integer|min:1|max:31',
            'allocation_month' => 'nullable|integer|min:1|max:12',
            'allocation_offset_days' => 'nullable|integer|min:0|max:30',
            'year_type' => 'required|in:financial,calendar',
            'financial_year_start_month' => 'required_if:year_type,financial|nullable|integer|min:1|max:12',
        ]);

        // Specific validation logic depending on frequency
        if ($request->allocation_frequency === 'monthly') {
            $request->merge(['allocation_day' => $request->input('allocation_day') ?: 1]);
        } elseif ($request->allocation_frequency === 'yearly') {
            $request->merge([
                'allocation_day' => $request->input('allocation_day') ?: 1,
                'allocation_month' => $request->input('allocation_month') ?: ($request->input('financial_year_start_month') ?: 1),
            ]);
        }

        $validated['pro_rata_applicable'] = $request->pro_rata_applicable ?? 0;
        $validated['is_accrual_based'] = $request->is_accrual_based ?? 0;
        $validated['carry_forward_allowed'] = $request->carry_forward_allowed ?? 0;
        $validated['is_paid'] = $request->boolean('is_paid');
        $validated['allow_exceed'] = $request->boolean('allow_exceed');
        $validated['is_system_generated'] = $request->boolean('is_system_generated');
        $validated['allow_half_day'] = $request->boolean('allow_half_day');
        $validated['requires_approval'] = $request->boolean('requires_approval');

        // Capture new fields
        $validated['allocation_day'] = $request->allocation_day;
        $validated['allocation_month'] = $request->allocation_month;
        $validated['allocation_offset_days'] = $request->allocation_offset_days;
        $validated['year_type'] = $request->year_type;
        $validated['financial_year_start_month'] = $request->year_type === 'financial'
            ? (int) ($request->financial_year_start_month ?: 4)
            : 1;

        DB::beginTransaction();
        try {
            $leaveType = LeaveType::create($validated);

            if ($leaveType->allocation_frequency == 'onboarding') {
                $employeesQuery = Employee::query();
                if ($leaveType->company_id) {
                    $employeesQuery->where('company_id', $leaveType->company_id);
                }
                
                $employees = $employeesQuery->get();
                foreach($employees as $emp) {
                    $allocation = $leaveType->allocation_value;
                    
                    if ($leaveType->pro_rata_applicable && $emp->joining_date) {
                        $joiningMonth = \Carbon\Carbon::parse($emp->joining_date)->month;
                        $remainingMonths = 12 - $joiningMonth + 1;
                        $allocation = round(($leaveType->allocation_value / 12) * $remainingMonths, 2);
                    }

                    EmployeeLeaveAllocation::create([
                        'employee_id' => $emp->id,
                        'leave_type_id' => $leaveType->id,
                        'allocation_amount' => $allocation,
                        'remaining_leave' => $allocation,
                    ]);
                }
            }

            $this->syncLeaveBalancesForLeaveType($leaveType);
            DB::commit();

            if ($request->ajax()) {
                return response()->json(['success' => __('Data Added successfully.')]);
            }
            return redirect()->route('leave_type.index')->with('success', __('Leave type created successfully.'));
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax()) {
                return response()->json(['error' => __('Error creating leave type: ') . $e->getMessage()], 400);
            }
            return back()->with('error', __('Error creating leave type: ') . $e->getMessage());
        }
    }

    public function edit(Request $request, $id)
    {
        $leaveType = LeaveType::findOrFail($id);
        
        if ($request->ajax()) {
            return response()->json(['data' => $leaveType]);
        }
        
        $companies = Company::select('id', 'company_name')->get();
        return view('leave_types.edit', compact('leaveType', 'companies'));
    }

    public function update(Request $request, $id)
    {
        $leaveType = LeaveType::findOrFail($id);
        
        // If this request comes from the modal, use the _edit suffix fields.
        // We can just merge them into standard names before validating to support both Modal and Standard Page.
        if ($request->has('leave_type_edit')) {
            $mapped = [];
            foreach($request->all() as $key => $value) {
                if(str_ends_with($key, '_edit')) {
                    $newKey = substr($key, 0, -5);
                    $mapped[$newKey] = $value;
                }
            }
            $request->merge($mapped);
        }

        $this->normalizeLeaveTypeInputs($request);

        $validated = $request->validate([
            'company_id' => 'nullable|exists:companies,id',
            'leave_type' => 'required|string|max:255',
            'leave_code' => 'nullable|string|max:50',
            'allocated_day' => 'nullable|numeric|min:0',
            'max_per_month' => 'nullable|numeric|min:0',
            'max_consecutive_days' => 'nullable|integer|min:1',
            'applicable_gender' => 'nullable|in:all,male,female',
            'allocation_frequency' => 'required|in:onboarding,monthly,quarterly,yearly',
            'allocation_value' => 'required|numeric|min:0',
            'pro_rata_applicable' => 'nullable|in:0,1',
            'is_accrual_based' => 'nullable|in:0,1',
            'accrual_per_month' => 'nullable|numeric|min:0',
            'carry_forward_allowed' => 'nullable|in:0,1',
            'max_carry_forward' => 'nullable|numeric|min:0',
            'is_paid' => 'nullable|boolean',
            'allow_exceed' => 'nullable|boolean',
            'is_system_generated' => 'nullable|boolean',
            'allow_half_day' => 'nullable|boolean',
            'requires_approval' => 'nullable|boolean',
            'allocation_day' => 'nullable|integer|min:1|max:31',
            'allocation_month' => 'nullable|integer|min:1|max:12',
            'allocation_offset_days' => 'nullable|integer|min:0|max:30',
            'year_type' => 'required|in:financial,calendar',
            'financial_year_start_month' => 'required_if:year_type,financial|nullable|integer|min:1|max:12',
        ]);

        // Specific validation logic depending on frequency
        if ($request->allocation_frequency === 'monthly') {
            $request->merge(['allocation_day' => $request->input('allocation_day') ?: 1]);
        } elseif ($request->allocation_frequency === 'yearly') {
            $request->merge([
                'allocation_day' => $request->input('allocation_day') ?: 1,
                'allocation_month' => $request->input('allocation_month') ?: ($request->input('financial_year_start_month') ?: 1),
            ]);
        }

        $validated['pro_rata_applicable'] = $request->pro_rata_applicable ?? 0;
        $validated['is_accrual_based'] = $request->is_accrual_based ?? 0;
        $validated['carry_forward_allowed'] = $request->carry_forward_allowed ?? 0;
        $validated['is_paid'] = $request->boolean('is_paid');
        $validated['allow_exceed'] = $request->boolean('allow_exceed');
        $validated['is_system_generated'] = $request->boolean('is_system_generated');
        $validated['allow_half_day'] = $request->boolean('allow_half_day');
        $validated['requires_approval'] = $request->boolean('requires_approval');

        // Capture new fields
        $validated['allocation_day'] = $request->allocation_day;
        $validated['allocation_month'] = $request->allocation_month;
        $validated['allocation_offset_days'] = $request->allocation_offset_days;
        $validated['year_type'] = $request->year_type;
        $validated['financial_year_start_month'] = $request->year_type === 'financial'
            ? (int) ($request->financial_year_start_month ?: 4)
            : 1;

        $leaveType->update($validated);
        $this->syncLeaveBalancesForLeaveType($leaveType->fresh());
        
        if ($request->ajax()) {
            return response()->json(['success' => __('Data is successfully updated')]);
        }
        return redirect()->route('leave_type.index')->with('success', __('Leave type updated successfully.'));
    }

    public function destroy(Request $request, $id)
    {
        $leaveType = LeaveType::findOrFail($id);
        
        $leaveType->delete();

        if ($request->ajax()) {
            return response()->json(['success' => __('Data is successfully deleted')]);
        }
        return redirect()->route('leave_type.index')->with('success', __('Leave type deleted successfully.'));
    }

    protected function normalizeLeaveTypeInputs(Request $request): void
    {
        $frequency = $request->input('allocation_frequency');
        $allocatedDay = (float) $request->input('allocated_day', 0);
        $allocationValue = (float) $request->input('allocation_value', 0);

        $normalized = [];

        if ($allocationValue <= 0 && $allocatedDay > 0) {
            $normalized['allocation_value'] = $allocatedDay;
        }

        if (! in_array($frequency, ['monthly', 'yearly'], true)) {
            $normalized['allocation_day'] = null;
        }

        if ($frequency !== 'yearly') {
            $normalized['allocation_month'] = null;
        }

        if ($frequency !== 'quarterly') {
            $normalized['allocation_offset_days'] = null;
        }

        if ($request->input('year_type') !== 'financial') {
            $normalized['financial_year_start_month'] = 1;
        }

        foreach (['allocated_day', 'max_per_month', 'accrual_per_month', 'max_carry_forward'] as $field) {
            if ($request->input($field) === '') {
                $normalized[$field] = null;
            }
        }

        if ($request->input('max_consecutive_days') === '') {
            $normalized['max_consecutive_days'] = null;
        }

        if (! $request->filled('applicable_gender')) {
            $normalized['applicable_gender'] = 'all';
        }

        if ($normalized) {
            $request->merge($normalized);
        }
    }

    protected function syncLeaveBalancesForLeaveType(LeaveType $leaveType): void
    {
        $currentYear = Carbon::now()->year;

        $employeesQuery = Employee::query()->where('is_active', 1);
        if ($leaveType->company_id) {
            $employeesQuery->where('company_id', $leaveType->company_id);
        }

        $employeesQuery->chunkById(100, function ($employees) use ($leaveType, $currentYear) {
            foreach ($employees as $employee) {
                $openingBalance = $this->calculateOpeningBalance($leaveType, $employee, $currentYear);

                $existing = EmployeeLeaveBalance::where('employee_id', $employee->id)
                    ->where('leave_type_id', $leaveType->id)
                    ->where('year', $currentYear)
                    ->first();

                $used = (float) ($existing->used ?? 0);

                EmployeeLeaveBalance::updateOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'leave_type_id' => $leaveType->id,
                        'year' => $currentYear,
                    ],
                    [
                        'opening_balance' => $openingBalance,
                        'used' => $used,
                        'remaining' => max($openingBalance - $used, 0),
                    ]
                );

                $this->syncEmployeeLeaveTypeDetail($employee);
            }
        });
    }

    protected function calculateOpeningBalance(LeaveType $leaveType, Employee $employee, int $currentYear): float
    {
        if ($leaveType->is_accrual_based) {
            return 0;
        }

        $allocationValue = (float) ($leaveType->allocation_value ?: $leaveType->allocated_day);
        $joiningDate = $this->employeeJoiningDate($employee);
        $isNewJoinerThisYear = $joiningDate->year === $currentYear;

        $yearEnd = Carbon::create($currentYear, 12, 31);
        $daysInYear = $joiningDate->isLeapYear() ? 366 : 365;
        $remainingDays = $joiningDate->greaterThan($yearEnd) ? 0 : $joiningDate->diffInDays($yearEnd) + 1;
        $proRataFactor = min($remainingDays / $daysInYear, 1);

        $remainingQuarters = 4 - (int) ceil($joiningDate->month / 3) + 1;

        $openingBalance = match ($leaveType->allocation_frequency) {
            'onboarding' => $leaveType->pro_rata_applicable && $isNewJoinerThisYear
                ? $allocationValue * $proRataFactor
                : $allocationValue,
            'quarterly' => $leaveType->pro_rata_applicable && $isNewJoinerThisYear
                ? ($allocationValue / 4) * $remainingQuarters
                : $allocationValue,
            'monthly', 'yearly' => $leaveType->pro_rata_applicable && $isNewJoinerThisYear
                ? $allocationValue * $proRataFactor
                : $allocationValue,
            default => $allocationValue,
        };

        return round(max($openingBalance, 0), 2);
    }

    protected function employeeJoiningDate(Employee $employee): Carbon
    {
        try {
            return $employee->joining_date ? Carbon::parse($employee->joining_date) : Carbon::now();
        } catch (\Throwable) {
            return Carbon::now();
        }
    }

    protected function syncEmployeeLeaveTypeDetail(Employee $employee): void
    {
        $currentYear = Carbon::now()->year;

        $rows = LeaveType::query()
            ->leftJoin('employee_leave_balances', function ($join) use ($employee, $currentYear) {
                $join->on('employee_leave_balances.leave_type_id', '=', 'leave_types.id')
                    ->where('employee_leave_balances.employee_id', '=', $employee->id)
                    ->where('employee_leave_balances.year', '=', $currentYear);
            })
            ->where(function ($query) use ($employee) {
                $query->where('leave_types.company_id', $employee->company_id)
                    ->orWhereNull('leave_types.company_id');
            })
            ->orderBy('leave_types.leave_type')
            ->get([
                'leave_types.id as leave_type_id',
                'leave_types.leave_type',
                DB::raw('COALESCE(NULLIF(leave_types.allocation_value, 0), leave_types.allocated_day, employee_leave_balances.opening_balance, 0) as allocated_day'),
                DB::raw('COALESCE(employee_leave_balances.remaining, COALESCE(NULLIF(leave_types.allocation_value, 0), leave_types.allocated_day, 0)) as remaining_allocated_day'),
            ])
            ->map(function ($row) {
                return [
                    'leave_type_id' => $row->leave_type_id,
                    'leave_type' => $row->leave_type,
                    'allocated_day' => round((float) $row->allocated_day, 2),
                    'remaining_allocated_day' => round(max((float) $row->remaining_allocated_day, 0), 2),
                ];
            })
            ->all();

        if (! empty($rows)) {
            EmployeeLeaveTypeDetail::updateOrCreate(
                ['employee_id' => $employee->id],
                ['leave_type_detail' => serialize($rows)]
            );
        }
    }
}
