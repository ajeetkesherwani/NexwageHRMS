<?php

namespace App\Http\Controllers\Variables;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SalaryVariable;
use App\Models\Company;

class SalaryVariableController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = SalaryVariable::with('company:id,company_name');
            if (auth()->check() && auth()->user()->company_id) {
                $ids = \App\Models\Company::accessibleIds(auth()->user());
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
                ->editColumn('variable_type', function ($data) {
                    return ucfirst((string) ($data->variable_type ?: 'general'));
                })
                ->addColumn('company', function ($data) {
                    return $data->company->company_name ?? '';
                })
                ->addColumn('action', function ($data) {
                    if (!auth()->user()->can('access-variable_type')) {
                        return '';
                    }
                    $button = '<button type="button" name="edit" id="' . $data->id . '" class="salary_variable_edit btn btn-primary btn-sm"><i class="dripicons-pencil"></i></button>';
                    $button .= '&nbsp;&nbsp;';
                    $button .= '<button type="button" name="delete" id="' . $data->id . '" class="salary_variable_delete btn btn-danger btn-sm"><i class="dripicons-trash"></i></button>';
                    return $button;
                })
                ->rawColumns(['action'])
                ->make(true);
        }
        return abort('403', __('You are not authorized'));
    }

    public function store(Request $request)
    {
        if (auth()->user()->can('access-variable_type')) {
            $validated = $request->validate([
                'company_id' => 'nullable|exists:companies,id',
                'variable_name' => 'required|string|max:255',
                'variable_type' => 'required|string|max:255',
                'variable_value' => 'required|string|max:255',
            ]);

            $exists = SalaryVariable::where('company_id', $request->company_id)
                ->where('variable_type', $request->variable_type)
                ->exists();

            if ($exists) {
                return response()->json(['errors' => [__('A variable of this type already exists for the selected branch.')]]);
            }

            SalaryVariable::create($validated);

            return response()->json(['success' => __('Data Added successfully.')]);
        }
        return response()->json(['success' => __('You are not authorized')]);
    }

    public function edit($id)
    {
        if (request()->ajax()) {
            $data = SalaryVariable::findOrFail($id);
            return response()->json(['data' => $data]);
        }
    }

    public function update(Request $request)
    {
        if (auth()->user()->can('access-variable_type')) {
            $id = $request->hidden_salary_variable_id;
            $validated = $request->validate([
                'company_id' => 'nullable|exists:companies,id',
                'variable_name' => 'required|string|max:255',
                'variable_type' => 'required|string|max:255',
                'variable_value' => 'required|string|max:255',
            ]);

            $exists = SalaryVariable::where('company_id', $request->company_id)
                ->where('variable_type', $request->variable_type)
                ->where('id', '!=', $id)
                ->exists();

            if ($exists) {
                return response()->json(['errors' => [__('A variable of this type already exists for the selected branch.')]]);
            }

            SalaryVariable::whereId($id)->update($validated);

            return response()->json(['success' => __('Data is successfully updated')]);
        }
        return response()->json(['success' => __('You are not authorized')]);
    }

    public function destroy($id)
    {
        if (auth()->user()->can('access-variable_type')) {
            SalaryVariable::whereId($id)->delete();
            return response()->json(['success' => __('Data is successfully deleted')]);
        }
        return response()->json(['success' => __('You are not authorized')]);
    }
}
