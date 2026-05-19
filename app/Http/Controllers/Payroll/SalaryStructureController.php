<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\SalaryComponent;
use App\Models\SalaryStructure;
use App\Imports\SalaryStructuresImport;
use App\Models\SalaryStructureComponent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalaryStructureController extends Controller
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
            $structures = $this->scopedQuery()
                ->with(['company:id,company_name', 'structureComponents.salaryComponent:id,name,code'])
                ->latest()
                ->get();

            return datatables()->of($structures)
                ->setRowId(fn ($row) => $row->id)
                ->addColumn('company', fn ($data) => $data->company->company_name ?? '')
                ->addColumn('ctc_range', function ($data) {
                    if ($data->min_ctc === null && $data->max_ctc === null) {
                        return __('Any');
                    }

                    return number_format((float) $data->min_ctc, 0).' - '.number_format((float) $data->max_ctc, 0);
                })
                ->addColumn('components_count', fn ($data) => $data->structureComponents->count())
                ->addColumn('action', function ($data) {
                    if (! auth()->user()->can('customize-setting')) {
                        return '';
                    }

                    $button = '<button type="button" class="structure_edit btn btn-primary btn-sm" id="'.$data->id.'"><i class="dripicons-pencil"></i></button>';
                    $button .= '&nbsp;<button type="button" class="structure_delete btn btn-danger btn-sm" id="'.$data->id.'"><i class="dripicons-trash"></i></button>';

                    return $button;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        $companyId = auth()->user()->company_id;
        $components = SalaryComponent::query()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'company_id', 'default_value', 'calculation_type']);

        return view('settings.payroll.salary_structures.index', compact('components'));
    }

    public function store(Request $request)
    {
        if (! auth()->user()->can('customize-setting')) {
            return abort(403, __('You are not authorized'));
        }

        $validator = $this->structureValidator($request);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()]);
        }

        $components = $this->parseComponents($request);

        DB::transaction(function () use ($request, $components) {
            if ($request->boolean('is_default')) {
                SalaryStructure::where('company_id', $request->company_id)->update(['is_default' => false]);
            }

            $structure = SalaryStructure::create([
                'company_id' => $request->company_id,
                'name' => $request->name,
                'description' => $request->description,
                'min_ctc' => $request->min_ctc,
                'max_ctc' => $request->max_ctc,
                'is_active' => $request->boolean('is_active', true),
                'is_default' => $request->boolean('is_default'),
                'effective_from' => $request->effective_from,
            ]);

            $this->syncComponents($structure, $components);
        });

        return response()->json(['success' => __('Data Added successfully.')]);
    }

    public function edit($id)
    {
        if (! request()->ajax()) {
            return;
        }

        $structure = $this->scopedQuery()
            ->with(['structureComponents.salaryComponent:id,name,code,default_value'])
            ->findOrFail($id);

        return response()->json([
            'data' => $structure,
            'components' => $structure->structureComponents->map(fn ($row) => [
                'salary_component_id' => $row->salary_component_id,
                'name' => $row->salaryComponent->name ?? '',
                'code' => $row->salaryComponent->code ?? '',
                'override_value' => $row->override_value,
                'sort_order' => $row->sort_order,
                'is_mandatory' => $row->is_mandatory,
            ]),
        ]);
    }

    public function update(Request $request)
    {
        if (! auth()->user()->can('customize-setting')) {
            return abort(403, __('You are not authorized'));
        }

        $id = $request->get('hidden_id');
        $validator = $this->structureValidator($request, $id);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()]);
        }

        $components = $this->parseComponents($request);

        DB::transaction(function () use ($request, $id, $components) {
            if ($request->boolean('is_default')) {
                SalaryStructure::where('company_id', $request->company_id)
                    ->where('id', '!=', $id)
                    ->update(['is_default' => false]);
            }

            $structure = $this->scopedQuery()->findOrFail($id);
            $structure->update([
                'company_id' => $request->company_id,
                'name' => $request->name,
                'description' => $request->description,
                'min_ctc' => $request->min_ctc,
                'max_ctc' => $request->max_ctc,
                'is_active' => $request->boolean('is_active', true),
                'is_default' => $request->boolean('is_default'),
                'effective_from' => $request->effective_from,
            ]);

            $structure->structureComponents()->delete();
            $this->syncComponents($structure, $components);
        });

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

        $structure = $this->scopedQuery()->findOrFail($id);
        $structure->structureComponents()->delete();
        $structure->delete();

        return response()->json(['success' => __('Data is successfully deleted')]);
    }

    protected function scopedQuery()
    {
        $user = auth()->user();
        $query = SalaryStructure::query();

        if ($user->company_id) {
            $query->where('company_id', $user->company_id);
        }

        return $query;
    }

    protected function structureValidator(Request $request, $id = null)
    {
        return Validator::make($request->all(), [
            'company_id' => 'required|exists:companies,id',
            'name' => [
                'required',
                'max:191',
                Rule::unique('salary_structures', 'name')
                    ->where(fn ($q) => $q->where('company_id', $request->company_id))
                    ->ignore($id),
            ],
            'min_ctc' => 'nullable|numeric|min:0',
            'max_ctc' => 'nullable|numeric|min:0',
            'effective_from' => 'nullable|date',
        ]);
    }

    protected function parseComponents(Request $request): array
    {
        $components = $request->input('components', []);

        if (is_string($components)) {
            $components = json_decode($components, true) ?: [];
        }

        return is_array($components) ? $components : [];
    }

    protected function syncComponents(SalaryStructure $structure, array $components): void
    {
        foreach ($components as $index => $row) {
            if (empty($row['salary_component_id'])) {
                continue;
            }

            SalaryStructureComponent::create([
                'salary_structure_id' => $structure->id,
                'salary_component_id' => $row['salary_component_id'],
                'override_value' => $row['override_value'] ?? null,
                'sort_order' => $row['sort_order'] ?? ($index + 1),
                'is_mandatory' => isset($row['is_mandatory']) ? (bool) $row['is_mandatory'] : true,
            ]);
        }
    }

    public function import(Request $request)
    {
        if (! auth()->user()->can('customize-setting')) {
            return abort(403, __('You are not authorized'));
        }

        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv']);

        $import = new SalaryStructuresImport(auth()->user()->company_id);
        Excel::import($import, $request->file('file'));

        if ($import->errors) {
            return response()->json(['errors' => $import->errors]);
        }

        return response()->json([
            'success' => __('Imported :count salary structure(s) successfully.', ['count' => $import->imported]),
        ]);
    }

    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="salary_structure_import_template.csv"',
        ];

        $companyId = auth()->user()->company_id ?? 1;

        $callback = function () use ($companyId) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'company_id', 'structure_name', 'description', 'min_ctc', 'max_ctc',
                'effective_from', 'is_default', 'component_code', 'override_value', 'sort_order',
            ]);
            fputcsv($out, [$companyId, 'Manager Band', 'For managers', '500000', '1500000', '2026-04-01', 'no', 'BASIC', '30000', '1']);
            fputcsv($out, [$companyId, 'Manager Band', '', '', '', '', '', 'HRA', '40', '2']);
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}
