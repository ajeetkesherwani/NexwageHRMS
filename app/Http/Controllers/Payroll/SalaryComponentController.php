<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\SalaryComponent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SalaryComponentController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth']);
    }

    public function index(Request $request)
    {
        return $this->handleIndex($request, null);
    }

    public function allowanceIndex(Request $request)
    {
        return $this->handleIndex($request, 'allowance');
    }

    protected function handleIndex(Request $request, ?string $categoryFilter)
    {
        if (! auth()->user()->can('customize-setting')) {
            return abort(403, __('You are not authorized'));
        }

        if ($request->ajax()) {
            $query = $this->scopedQuery()
                ->select(
                    'id', 'company_id', 'name', 'code', 'type', 'category',
                    'calculation_type', 'calculation_base', 'default_value', 'is_active', 'deleted_at'
                );

            if ($categoryFilter === 'allowance') {
                $query->allowances();
            }

            return datatables()->of($query->with('company:id,company_name')->get())
                ->setRowId(fn ($row) => $row->id)
                ->addColumn('company', fn ($data) => $data->company->company_name ?? '')
                ->addColumn('default_value', function ($data) {
                    if ($data->calculation_type === 'percentage') {
                        return number_format((float) $data->default_value, 2).'%';
                    }

                    return number_format((float) $data->default_value, 2);
                })
                ->addColumn('status', function ($data) {
                    if ($data->trashed()) {
                        return '<span class="badge badge-danger">'.__('Deleted').'</span>';
                    }
                    if (! $data->is_active) {
                        return '<span class="badge badge-warning">'.__('Inactive').'</span>';
                    }

                    return '<span class="badge badge-success">'.__('Active').'</span>';
                })
                ->addColumn('action', function ($data) use ($categoryFilter) {
                    if (! auth()->user()->can('customize-setting')) {
                        return '';
                    }

                    $editClass = $categoryFilter === 'allowance' ? 'allowance_edit' : 'component_edit';
                    $deleteClass = $categoryFilter === 'allowance' ? 'allowance_delete' : 'component_delete';
                    $restoreClass = $categoryFilter === 'allowance' ? 'allowance_restore' : 'component_restore';

                    if ($data->trashed()) {
                        return '<button type="button" class="'.$restoreClass.' btn btn-success btn-sm" id="'.$data->id.'">'.__('Restore').'</button>';
                    }

                    $button = '<button type="button" class="'.$editClass.' btn btn-primary btn-sm" id="'.$data->id.'"><i class="dripicons-pencil"></i></button>';
                    $button .= '&nbsp;<button type="button" class="'.$deleteClass.' btn btn-danger btn-sm" id="'.$data->id.'"><i class="dripicons-trash"></i></button>';

                    return $button;
                })
                ->rawColumns(['action', 'status'])
                ->make(true);
        }

        $view = $categoryFilter === 'allowance'
            ? 'settings.payroll.allowances.index'
            : 'settings.payroll.components.index';

        return view($view, ['categoryFilter' => $categoryFilter]);
    }

    public function store(Request $request)
    {
        if (! auth()->user()->can('customize-setting')) {
            return abort(403, __('You are not authorized'));
        }

        $category = $request->input('category', 'other');
        if ($request->boolean('is_allowance_form')) {
            $category = 'allowance';
            $request->merge(['type' => 'earning']);
        }

        $validator = $this->validator($request, null, $category);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()]);
        }

        SalaryComponent::create($this->payload($request, $category));

        return response()->json(['success' => __('Data Added successfully.')]);
    }

    public function edit($id)
    {
        if (request()->ajax()) {
            $data = $this->scopedQuery()->withTrashed()->findOrFail($id);

            return response()->json(['data' => $data]);
        }
    }

    public function restore($id)
    {
        if (! auth()->user()->can('customize-setting')) {
            return abort(403, __('You are not authorized'));
        }

        $component = $this->scopedQuery()->onlyTrashed()->findOrFail($id);
        $component->restore();

        return response()->json(['success' => __('Data is successfully restored')]);
    }

    public function update(Request $request)
    {
        if (! auth()->user()->can('customize-setting')) {
            return abort(403, __('You are not authorized'));
        }

        $id = $request->get('hidden_id');
        $this->normalizeEditRequest($request);

        $category = $request->input('category', 'other');
        if ($request->boolean('is_allowance_form')) {
            $category = 'allowance';
            $request->merge(['type' => 'earning', 'category' => 'allowance']);
        }

        $validator = $this->validator($request, $id, $category);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()]);
        }

        $this->scopedQuery()->withTrashed()->where('id', $id)->update($this->payload($request, $category));

        return response()->json(['success' => __('Data is successfully updated')]);
    }

    public function destroy($id)
    {
        if (! env('USER_VERIFIED')) {
            return response()->json(['error' => 'This feature is disabled for demo!']);
        }

        if (! auth()->user()->can('customize-setting')) {
            return abort(403, __('You are not authorized'));
        }

        $this->scopedQuery()->where('id', $id)->delete();

        return response()->json(['success' => __('Data is successfully deleted')]);
    }

    protected function scopedQuery()
    {
        $user = auth()->user();
        $query = SalaryComponent::withTrashed();

        if ($user->company_id) {
            $query->where('company_id', $user->company_id);
        }

        return $query;
    }

    protected function normalizeEditRequest(Request $request): void
    {
        $request->merge([
            'company_id' => $request->input('company_id') ?? $request->input('company_id_edit'),
            'name' => $request->input('name') ?? $request->input('name_edit'),
            'code' => $request->input('code') ?? $request->input('code_edit'),
            'type' => $request->input('type') ?? $request->input('type_edit'),
            'category' => $request->input('category') ?? $request->input('category_edit'),
            'calculation_type' => $request->input('calculation_type') ?? $request->input('calculation_type_edit'),
            'calculation_base' => $request->input('calculation_base') ?? $request->input('calculation_base_edit'),
            'default_value' => $request->input('default_value') ?? $request->input('default_value_edit'),
        ]);
    }

    protected function validator(Request $request, $id = null, string $category = 'other')
    {
        $companyId = $request->input('company_id');

        return Validator::make($request->all(), [
            'company_id' => 'required|exists:companies,id',
            'name' => 'required|max:191',
            'code' => [
                'required',
                'max:50',
                'regex:/^[A-Z0-9_]+$/',
                Rule::unique('salary_components', 'code')
                    ->where(fn ($q) => $q->where('company_id', $companyId))
                    ->ignore($id),
            ],
            'type' => Rule::requiredIf($category !== 'allowance'),
            'calculation_type' => 'required|in:fixed,percentage',
            'calculation_base' => [
                Rule::requiredIf($request->input('calculation_type') === 'percentage'),
                'nullable',
                'max:50',
            ],
            'default_value' => 'required|numeric|min:0',
        ], [
            'code.regex' => __('Code must be uppercase letters, numbers or underscore only.'),
        ]);
    }

    protected function payload(Request $request, string $category): array
    {
        $companyId = $request->input('company_id') ?? $request->input('company_id_edit');

        return [
            'company_id' => $companyId,
            'name' => $request->input('name') ?? $request->input('name_edit'),
            'description' => $request->input('description') ?? $request->input('description_edit'),
            'code' => strtoupper($request->input('code') ?? $request->input('code_edit')),
            'type' => $category === 'allowance' ? 'earning' : $request->input('type', 'earning'),
            'category' => $request->input('category_edit') ?? $request->input('category', $category),
            'calculation_type' => $calcType = ($request->input('calculation_type') ?? $request->input('calculation_type_edit')),
            'calculation_base' => $calcType === 'percentage'
                ? ($request->input('calculation_base') ?? $request->input('calculation_base_edit'))
                : null,
            'default_value' => $request->input('default_value') ?? $request->input('default_value_edit'),
            'is_taxable' => $request->boolean('is_taxable') || $request->boolean('is_taxable_edit'),
            'is_pf_applicable' => $request->boolean('is_pf_applicable') || $request->boolean('is_pf_applicable_edit'),
            'is_esic_applicable' => $request->boolean('is_esic_applicable') || $request->boolean('is_esic_applicable_edit'),
            'is_pt_applicable' => $request->boolean('is_pt_applicable') || $request->boolean('is_pt_applicable_edit'),
            'is_part_of_ctc' => $request->boolean('is_part_of_ctc', true) || $request->boolean('is_part_of_ctc_edit', true),
            'show_on_payslip' => $request->boolean('show_on_payslip', true) || $request->boolean('show_on_payslip_edit', true),
            'is_active' => $request->boolean('is_active', true) || $request->boolean('is_active_edit', true),
            'payslip_order' => (int) ($request->input('payslip_order') ?? $request->input('payslip_order_edit') ?? 0),
        ];
    }
}
