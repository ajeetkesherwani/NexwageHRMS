<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\designation;
use App\Models\DesignationSalaryComponentDefault;
use App\Models\SalaryComponent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DesignationSalaryDefaultController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth']);
    }

    public function index()
    {
        if (! auth()->user()->can('customize-setting')) {
            return abort(403, __('You are not authorized'));
        }

        return view('settings.payroll.designation_defaults.index');
    }

    public function load(Request $request)
    {
        $request->validate([
            'company_id' => 'required|exists:companies,id',
            'designation_id' => 'required|exists:designations,id',
        ]);

        $components = SalaryComponent::where('company_id', $request->company_id)
            ->where('is_active', true)
            ->where('type', 'earning')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'category', 'default_value']);

        $defaults = DesignationSalaryComponentDefault::where('company_id', $request->company_id)
            ->where('designation_id', $request->designation_id)
            ->pluck('default_amount', 'salary_component_id');

        return response()->json([
            'components' => $components->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'code' => $c->code,
                'category' => $c->category,
                'component_default' => $c->default_value,
                'designation_default' => $defaults[$c->id] ?? null,
            ]),
        ]);
    }

    public function store(Request $request)
    {
        if (! auth()->user()->can('customize-setting')) {
            return abort(403, __('You are not authorized'));
        }

        $request->validate([
            'company_id' => 'required|exists:companies,id',
            'designation_id' => 'required|exists:designations,id',
            'defaults' => 'required|array',
            'defaults.*.salary_component_id' => 'required|exists:salary_components,id',
            'defaults.*.default_amount' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {
            foreach ($request->defaults as $row) {
                if ((float) $row['default_amount'] <= 0) {
                    DesignationSalaryComponentDefault::where([
                        'company_id' => $request->company_id,
                        'designation_id' => $request->designation_id,
                        'salary_component_id' => $row['salary_component_id'],
                    ])->delete();

                    continue;
                }

                DesignationSalaryComponentDefault::updateOrCreate(
                    [
                        'company_id' => $request->company_id,
                        'designation_id' => $request->designation_id,
                        'salary_component_id' => $row['salary_component_id'],
                    ],
                    ['default_amount' => $row['default_amount']]
                );
            }
        });

        return response()->json(['success' => __('Designation defaults saved successfully.')]);
    }

    public static function defaultsForEmployee(int $companyId, int $designationId): array
    {
        return DesignationSalaryComponentDefault::where('company_id', $companyId)
            ->where('designation_id', $designationId)
            ->pluck('default_amount', 'salary_component_id')
            ->toArray();
    }
}
