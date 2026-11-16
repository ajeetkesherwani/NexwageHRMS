<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\CompanyPerquisiteDefinition;
use App\Services\Payroll\ComponentAmountResolver;
use App\Services\Payroll\PayrollOrganizationScope;
use App\Services\Payroll\PerquisiteRuleCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PerquisiteDefinitionController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth']);
    }

    public function index(Request $request)
    {
        if (! auth()->user()->can('customize-setting')) {
            return abort(403, __('You are not authorized'));
        }

        if ($request->ajax()) {
            $query = $this->scopedQuery()
                ->select(
                    'id', 'company_id', 'code', 'name', 'category', 'valuation_method',
                    'fixed_amount', 'percentage_value', 'percentage_base',
                    'payment_frequency', 'unit_type', 'unit_rate', 'units_per_period',
                    'taxable_new_regime', 'taxable_old_regime', 'is_active', 'deleted_at', 'meta'
                );

            return datatables()->of($query->with('company:id,company_name')->get())
                ->setRowId(fn ($row) => $row->id)
                ->addColumn('company', fn ($data) => $data->company->company_name ?? '')
                ->addColumn('payment_frequency', fn ($data) => ComponentAmountResolver::paymentFrequencyLabel($data->payment_frequency ?? 'monthly'))
                ->addColumn('basis', function ($data) {
                    if (PerquisiteRuleCalculator::isRuleBased($data)) {
                        return __('As per IT rule chart');
                    }
                    if ($data->valuation_method === 'per_unit') {
                        $label = ComponentAmountResolver::unitTypeLabel($data->unit_type ?? 'none');
                        $rate = (float) ($data->unit_rate ?? 0);
                        $units = (float) ($data->units_per_period ?? 0);
                        if ($rate > 0 && $units > 0) {
                            return $label.' · ₹'.number_format($rate, 2).' × '.number_format($units, 0);
                        }

                        return $label;
                    }
                    if ($data->valuation_method === 'percentage') {
                        return rtrim(rtrim(number_format(ComponentAmountResolver::percentageValue($data), 2), '0'), '.').'% '.__('of Basic');
                    }

                    return __('Fixed');
                })
                ->addColumn('default_amount', fn ($data) => PerquisiteRuleCalculator::isRuleBased($data)
                    ? __('Calculated per employee')
                    : ComponentAmountResolver::formatDefaultColumn($data))
                ->addColumn('status', function ($data) {
                    if ($data->trashed()) {
                        return '<span class="badge badge-danger">'.__('Deleted').'</span>';
                    }

                    $status = $data->is_active
                        ? '<span class="badge badge-success">'.__('Active').'</span>'
                        : '<span class="badge badge-warning">'.__('Inactive').'</span>';

                    $taxable = ($data->taxable_new_regime || $data->taxable_old_regime)
                        ? '<span class="badge badge-info ml-1">'.__('Taxable').'</span>'
                        : '<span class="badge badge-secondary ml-1">'.__('Non-Taxable').'</span>';

                    return $status.$taxable;
                })
                ->addColumn('action', function ($data) {
                    if ($data->trashed()) {
                        return '<button type="button" class="perquisite_restore btn btn-success btn-sm" id="'.$data->id.'">'.__('Restore').'</button>';
                    }

                    return '<button type="button" class="perquisite_edit btn btn-primary btn-sm" id="'.$data->id.'"><i class="dripicons-pencil"></i></button>'
                        .'&nbsp;<button type="button" class="perquisite_delete btn btn-danger btn-sm" id="'.$data->id.'"><i class="dripicons-trash"></i></button>';
                })
                ->rawColumns(['action', 'status'])
                ->make(true);
        }

        return view('settings.payroll.perquisites.index');
    }

    public function store(Request $request)
    {
        if (! auth()->user()->can('customize-setting')) {
            return abort(403, __('You are not authorized'));
        }

        $this->applyMasterCompanyId($request);
        $this->normalizeCode($request);

        $validator = $this->validator($request);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()]);
        }

        CompanyPerquisiteDefinition::create($this->payload($request));

        return response()->json(['success' => __('Data Added successfully.')]);
    }

    public function edit($id)
    {
        if (request()->ajax()) {
            return response()->json([
                'data' => $this->scopedQuery()->withTrashed()->findOrFail($id),
            ]);
        }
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
        $validator = $this->validator($request, $id);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()]);
        }

        $this->scopedQuery()->withTrashed()->where('id', $id)->update($this->payload($request));

        return response()->json(['success' => __('Data is successfully updated')]);
    }

    public function destroy($id)
    {
        if (! env('USER_VERIFIED')) {
            return response()->json(['error' => 'This feature is disabled for demo!']);
        }

        $this->scopedQuery()->where('id', $id)->delete();

        return response()->json(['success' => __('Data is successfully deleted')]);
    }

    public function restore($id)
    {
        $this->scopedQuery()->onlyTrashed()->findOrFail($id)->restore();

        return response()->json(['success' => __('Data is successfully restored')]);
    }

    protected function scopedQuery()
    {
        $query = CompanyPerquisiteDefinition::withTrashed();

        $masterCompanyId = PayrollOrganizationScope::masterCompanyId();
        if ($masterCompanyId) {
            $query->where('company_id', $masterCompanyId);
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
            'code' => $request->input('code') ?? $request->input('code_edit'),
            'name' => $request->input('name') ?? $request->input('name_edit'),
            'category' => $request->input('category') ?? $request->input('category_edit'),
            'valuation_method' => $request->input('valuation_method') ?? $request->input('valuation_method_edit'),
            'fixed_amount' => $request->input('fixed_amount') ?? $request->input('fixed_amount_edit'),
            'percentage_base' => $request->input('percentage_base') ?? $request->input('percentage_base_edit'),
            'percentage_value' => $request->input('percentage_value') ?? $request->input('percentage_value_edit'),
            'payment_frequency' => $request->input('payment_frequency') ?? $request->input('payment_frequency_edit'),
            'unit_type' => $request->input('unit_type') ?? $request->input('unit_type_edit'),
            'unit_rate' => $request->input('unit_rate') ?? $request->input('unit_rate_edit'),
            'units_per_period' => $request->input('units_per_period') ?? $request->input('units_per_period_edit'),
            'exempt_limit' => $request->input('exempt_limit') ?? $request->input('exempt_limit_edit'),
            'taxable' => $request->input('taxable') ?? $request->input('taxable_edit'),
            'meta' => $request->input('meta') ?? $request->input('meta_edit'),
        ]);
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

    protected function validator(Request $request, $id = null)
    {
        $companyId = $request->input('company_id');

        return Validator::make($request->all(), [
            'company_id' => 'required|exists:companies,id',
            'code' => [
                'required', 'max:50', 'regex:/^[A-Z0-9_]+$/',
                Rule::unique('company_perquisite_definitions', 'code')
                    ->where(fn ($q) => $q->where('company_id', $companyId))
                    ->ignore($id),
            ],
            'name' => 'required|max:191',
            'category' => 'required|max:50',
            'valuation_method' => [
                'required',
                'in:fixed,percentage,per_unit,'.PerquisiteRuleCalculator::METHOD,
                function ($attribute, $value, $fail) use ($request) {
                    if ($value === PerquisiteRuleCalculator::METHOD
                        && ! in_array($request->input('category'), PerquisiteRuleCalculator::CATEGORIES, true)) {
                        $fail(__('"As per IT rule chart" is available only for Accommodation and Vehicle.'));
                    }
                },
            ],
            'meta' => 'nullable|array',
            'payment_frequency' => 'required|in:monthly,quarterly,half_yearly,annual,one_time',
            'unit_type' => 'nullable|in:none,per_meal,per_day,per_km,per_unit',
            'unit_rate' => 'nullable|numeric|min:0',
            'units_per_period' => 'nullable|numeric|min:0',
            'exempt_limit' => 'nullable|numeric|min:0',
            'fixed_amount' => 'nullable|numeric|min:0',
            'percentage_value' => [
                Rule::requiredIf($request->input('valuation_method') === 'percentage'),
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],
        ], [
            'percentage_value.required' => __('Enter percentage value (e.g. 8 for 8% of employee basic salary).'),
        ]);
    }

    protected function payload(Request $request): array
    {
        return [
            'company_id' => $request->input('company_id'),
            'code' => strtoupper($request->input('code')),
            'name' => $this->perquisiteName($request),
            'category' => $request->input('category'),
            'valuation_method' => $request->input('valuation_method'),
            'fixed_amount' => $request->input('fixed_amount'),
            'percentage_base' => $request->input('valuation_method') === 'percentage' ? 'basic' : null,
            'percentage_value' => $request->input('valuation_method') === 'percentage'
                ? $request->input('percentage_value')
                : null,
            'taxable_new_regime' => $request->has('taxable') || $request->has('taxable_edit'),
            'taxable_old_regime' => $request->has('taxable') || $request->has('taxable_edit'),
            'show_on_payslip' => $request->boolean('show_on_payslip', true),
            'payslip_label' => $request->input('payslip_label'),
            'is_active' => $request->has('is_active') || $request->has('is_active_edit'),
            'effective_from' => $request->input('effective_from'),
            'effective_to' => $request->input('effective_to'),
            'payment_frequency' => $request->input('payment_frequency', 'monthly'),
            'unit_type' => $request->input('unit_type', 'none'),
            'unit_rate' => $request->input('unit_rate'),
            'units_per_period' => $request->input('units_per_period'),
            'exempt_limit' => $request->input('exempt_limit'),
            'fixed_amount' => $this->resolvedFixedAmount($request),
            'meta' => $request->input('valuation_method') === PerquisiteRuleCalculator::METHOD
                ? PerquisiteRuleCalculator::sanitize(
                    (string) $request->input('category'),
                    (array) $request->input('meta', []),
                    PerquisiteRuleCalculator::masterKeys((string) $request->input('category'))
                )
                : null,
        ];
    }

    protected function resolvedFixedAmount(Request $request): ?float
    {
        if ($request->input('valuation_method') === 'per_unit') {
            $rate = (float) ($request->input('unit_rate') ?? 0);
            $units = (float) ($request->input('units_per_period') ?? 0);
            if ($rate > 0 && $units > 0) {
                return round($rate * $units, 2);
            }
        }

        $amount = $request->input('fixed_amount');

        return $amount !== null && $amount !== '' ? (float) $amount : null;
    }

    protected function perquisiteName(Request $request): string
    {
        $category = $request->input('category') ?: $request->input('name');

        return [
            'vehicle' => 'Vehicle',
            'accommodation' => 'Accommodation',
            'food' => 'Food / Meal',
            'gift' => 'Gift',
            'utilities' => 'Utilities',
            'loan' => 'Loan',
            'other' => 'Other',
        ][$category] ?? (string) $request->input('name');
    }
}
