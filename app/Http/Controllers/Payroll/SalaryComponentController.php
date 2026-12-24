<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\SalaryComponent;
use App\Services\Payroll\ComponentAmountResolver;
use App\Services\Payroll\PayrollOrganizationScope;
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
                    'calculation_type', 'calculation_base', 'default_value',
                    'payment_frequency', 'unit_type', 'unit_rate', 'units_per_period',
                    'is_active', 'deleted_at'
                );

            if ($categoryFilter === 'allowance') {
                $query->allowances();
            }

            return datatables()->of($query->with('company:id,company_name')->get())
                ->setRowId(fn ($row) => $row->id)
                ->addColumn('company', fn ($data) => $data->company->company_name ?? '')
                ->addColumn('payment_frequency', fn ($data) => ComponentAmountResolver::paymentFrequencyLabel($data->payment_frequency ?? 'monthly'))
                ->addColumn('basis', function ($data) {
                    if ($data->calculation_type === 'per_unit') {
                        $label = ComponentAmountResolver::unitTypeLabel($data->unit_type ?? 'none');
                        $rate = (float) ($data->unit_rate ?? 0);
                        $units = (float) ($data->units_per_period ?? 0);
                        if ($rate > 0 && $units > 0) {
                            return $label.' · ₹'.number_format($rate, 2).' × '.number_format($units, 0);
                        }

                        return $label.' · '.__('Per unit');
                    }
                    if ($data->calculation_type === 'percentage') {
                        return rtrim(rtrim(number_format(ComponentAmountResolver::percentageValue($data), 2), '0'), '.').'% '.__('of Basic');
                    }

                    return __('Fixed');
                })
                ->addColumn('default_value', fn ($data) => ComponentAmountResolver::formatDefaultColumn($data))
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

        $this->applyMasterCompanyId($request);
        $this->normalizeCode($request);
        $this->defaultPaymentFrequency($request);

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
        $this->applyMasterCompanyId($request);
        $this->normalizeCode($request);
        $this->defaultPaymentFrequency($request);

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
        $query = SalaryComponent::withTrashed();
        $user = auth()->user();

        if ($user && (int) $user->role_users_id === 1 && !$user->company_id) {
            return $query;
        }

        $ownerId = PayrollOrganizationScope::tenantOwnerUserId($user);
        $orgCompanyIds = \App\Models\Company::where('user_id', $ownerId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $ownerUser = \App\Models\User::find($ownerId);
        if ($ownerUser && $ownerUser->company_id) {
            $orgCompanyIds[] = (int) $ownerUser->company_id;
        }
        if ($user && $user->company_id) {
            $orgCompanyIds[] = (int) $user->company_id;
        }

        $orgCompanyIds = array_values(array_unique(array_filter($orgCompanyIds)));
        if (!empty($orgCompanyIds)) {
            $query->whereIn('company_id', $orgCompanyIds);
        }

        return $query;
    }

    protected function applyMasterCompanyId(Request $request): void
    {
        $masterCompanyId = PayrollOrganizationScope::masterCompanyId();
        if (! $masterCompanyId) {
            return;
        }

        $request->merge([
            'company_id' => $masterCompanyId,
            'company_id_edit' => $masterCompanyId,
        ]);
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
            'payment_frequency' => $request->input('payment_frequency') ?? $request->input('payment_frequency_edit'),
            'unit_type' => $request->input('unit_type') ?? $request->input('unit_type_edit'),
            'unit_rate' => $request->input('unit_rate') ?? $request->input('unit_rate_edit'),
            'units_per_period' => $request->input('units_per_period') ?? $request->input('units_per_period_edit'),
            'exempt_limit' => $request->input('exempt_limit') ?? $request->input('exempt_limit_edit'),
        ]);
    }

    protected function defaultPaymentFrequency(Request $request): void
    {
        if (! $request->filled('payment_frequency')) {
            $request->merge(['payment_frequency' => 'monthly']);
        }
    }

    protected function normalizeCode(Request $request): void
    {
        if ($request->filled('code')) {
            $request->merge(['code' => strtoupper($request->input('code'))]);
        }

        if ($request->filled('code_edit')) {
            $request->merge(['code_edit' => strtoupper($request->input('code_edit'))]);
        }
    }

    protected function validator(Request $request, $id = null, string $category = 'other')
    {
        $companyId = $request->input('company_id');
        if ($id === null && empty($request->input('code')) && !empty($request->input('name'))) {
            $baseCode = strtoupper(trim(preg_replace('/[^A-Za-z0-9]+/', '_', $request->input('name')), '_'));
            $code = substr($baseCode ?: 'COMP', 0, 45);
            $suffix = 1;
            while (SalaryComponent::where('company_id', $companyId)->where('code', $code)->exists()) {
                $code = substr($baseCode ?: 'COMP', 0, 40) . '_' . $suffix++;
            }
            $request->merge(['code' => $code]);
        }

        return Validator::make($request->all(), [
            'company_id' => 'required|exists:companies,id',
            'name' => 'required|max:191',
            'code' => [
                'required',
                'max:50',
                'regex:/^[A-Za-z0-9_]+$/',
                Rule::unique('salary_components', 'code')
                    ->where(fn ($q) => $q->where('company_id', $companyId))
                    ->ignore($id),
            ],
            'type' => Rule::requiredIf($category !== 'allowance'),
            'calculation_type' => 'required|in:fixed,percentage,per_unit',
            'payment_frequency' => 'required|in:monthly,quarterly,half_yearly,annual,one_time',
            'unit_type' => 'nullable|in:none,per_meal,per_day,per_km,per_unit',
            'unit_rate' => 'nullable|numeric|min:0',
            'units_per_period' => 'nullable|numeric|min:0',
            'exempt_limit' => 'nullable|numeric|min:0',
            'calculation_base' => 'nullable|max:50',
            'default_value' => [
                Rule::requiredIf(in_array($request->input('calculation_type'), ['fixed', 'percentage'], true)),
                'nullable',
                'numeric',
                'min:0',
            ],
        ], [
            'code.regex' => __('Code must be uppercase letters, numbers or underscore only.'),
            'default_value.required' => __('Default value is required. For percentage, enter the % number (e.g. 40 for 40% of basic).'),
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
            'calculation_base' => $calcType === 'percentage' ? 'BASIC' : null,
            'is_taxable' => $request->boolean('is_taxable') || $request->boolean('is_taxable_edit'),
            'is_pf_applicable' => $request->boolean('is_pf_applicable') || $request->boolean('is_pf_applicable_edit'),
            'is_esic_applicable' => $request->boolean('is_esic_applicable') || $request->boolean('is_esic_applicable_edit'),
            'is_pt_applicable' => $request->boolean('is_pt_applicable') || $request->boolean('is_pt_applicable_edit'),
            'is_part_of_ctc' => $request->boolean('is_part_of_ctc', true) || $request->boolean('is_part_of_ctc_edit', true),
            'show_on_payslip' => $request->boolean('show_on_payslip', true) || $request->boolean('show_on_payslip_edit', true),
            'is_active' => $request->boolean('is_active', true) || $request->boolean('is_active_edit', true),
            'payslip_order' => (int) ($request->input('payslip_order') ?? $request->input('payslip_order_edit') ?? 0),
            'payment_frequency' => $request->input('payment_frequency', 'monthly'),
            'unit_type' => $request->input('unit_type', 'none'),
            'unit_rate' => $request->input('unit_rate'),
            'units_per_period' => $request->input('units_per_period'),
            'exempt_limit' => $request->input('exempt_limit'),
            'default_value' => $this->resolvedDefaultValue($request),
        ];
    }

    protected function resolvedDefaultValue(Request $request): float
    {
        $calcType = $request->input('calculation_type') ?? $request->input('calculation_type_edit');
        $explicit = $request->input('default_value') ?? $request->input('default_value_edit');

        if ($calcType === 'per_unit') {
            $rate = (float) ($request->input('unit_rate') ?? $request->input('unit_rate_edit') ?? 0);
            $units = (float) ($request->input('units_per_period') ?? $request->input('units_per_period_edit') ?? 0);

            if ($rate > 0 && $units > 0) {
                return round($rate * $units, 2);
            }
        }

        return (float) ($explicit ?? 0);
    }
}
