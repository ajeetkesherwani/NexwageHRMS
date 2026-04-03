<?php

namespace App\Http\Controllers\Variables;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\LeaveType;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeLeaveAllocation;
use Illuminate\Support\Facades\DB;

class LeaveTypeController extends Controller
{
    use \App\Http\traits\LeaveTypeDataManageTrait;

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = LeaveType::with('company:id,company_name')
                ->select(['id', 'company_id', 'leave_type', 'allocated_day', 'leave_code', 'max_per_month', 'is_paid', 'allow_exceed'])
                ->get();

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

        $companies = Company::select('id', 'company_name')->get();
        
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
        $validated = $request->validate([
            'company_id' => 'nullable|exists:companies,id',
            'leave_type' => 'required|string|max:255',
            'leave_code' => 'nullable|string|max:50',
            'allocation_frequency' => 'required|in:onboarding,monthly,quarterly,yearly',
            'allocation_value' => 'required|numeric|min:0',
            'pro_rata_applicable' => 'nullable|in:0,1',
            'is_accrual_based' => 'nullable|in:0,1',
            'accrual_per_month' => 'nullable|numeric|min:0',
            'carry_forward_allowed' => 'nullable|in:0,1',
            'max_carry_forward' => 'nullable|numeric|min:0',
            'is_paid' => 'nullable|boolean',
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
            $request->validate(['allocation_day' => 'required|integer|min:1|max:31']);
        } elseif ($request->allocation_frequency === 'yearly') {
            $request->validate([
                'allocation_day' => 'required|integer|min:1|max:31',
                'allocation_month' => 'required|integer|min:1|max:12'
            ]);
        }

        $validated['pro_rata_applicable'] = $request->pro_rata_applicable ?? 0;
        $validated['is_accrual_based'] = $request->is_accrual_based ?? 0;
        $validated['carry_forward_allowed'] = $request->carry_forward_allowed ?? 0;
        $validated['is_paid'] = $request->has('is_paid');
        $validated['allow_half_day'] = $request->has('allow_half_day');
        $validated['requires_approval'] = $request->has('requires_approval');

        // Capture new fields
        $validated['allocation_day'] = $request->allocation_day;
        $validated['allocation_month'] = $request->allocation_month;
        $validated['allocation_offset_days'] = $request->allocation_offset_days;
        $validated['year_type'] = $request->year_type;
        $validated['financial_year_start_month'] = $request->year_type == 'financial' ? $request->financial_year_start_month : null;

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

        $validated = $request->validate([
            'company_id' => 'nullable|exists:companies,id',
            'leave_type' => 'required|string|max:255',
            'leave_code' => 'nullable|string|max:50',
            'allocation_frequency' => 'required|in:onboarding,monthly,quarterly,yearly',
            'allocation_value' => 'required|numeric|min:0',
            'pro_rata_applicable' => 'nullable|in:0,1',
            'is_accrual_based' => 'nullable|in:0,1',
            'accrual_per_month' => 'nullable|numeric|min:0',
            'carry_forward_allowed' => 'nullable|in:0,1',
            'max_carry_forward' => 'nullable|numeric|min:0',
            'is_paid' => 'nullable|boolean',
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
            $request->validate(['allocation_day' => 'required|integer|min:1|max:31']);
        } elseif ($request->allocation_frequency === 'yearly') {
            $request->validate([
                'allocation_day' => 'required|integer|min:1|max:31',
                'allocation_month' => 'required|integer|min:1|max:12'
            ]);
        }

        $validated['pro_rata_applicable'] = $request->pro_rata_applicable ?? 0;
        $validated['is_accrual_based'] = $request->is_accrual_based ?? 0;
        $validated['carry_forward_allowed'] = $request->carry_forward_allowed ?? 0;
        $validated['is_paid'] = $request->has('is_paid');
        $validated['allow_half_day'] = $request->has('allow_half_day');
        $validated['requires_approval'] = $request->has('requires_approval');

        // Capture new fields
        $validated['allocation_day'] = $request->allocation_day;
        $validated['allocation_month'] = $request->allocation_month;
        $validated['allocation_offset_days'] = $request->allocation_offset_days;
        $validated['year_type'] = $request->year_type;
        $validated['financial_year_start_month'] = $request->year_type == 'financial' ? $request->financial_year_start_month : null;

        $leaveType->update($validated);
        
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
}
