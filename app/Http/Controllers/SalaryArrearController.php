<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\SalaryArrear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SalaryArrearController extends Controller
{
    public function index()
    {
        return response()->json(['success' => true]);
    }

    public function show(Employee $employee)
    {
        if (! auth()->user()->can('view-details-employee')) {
            return response()->json(['success' => __('You are not authorized')]);
        }

        if (request()->ajax()) {
            return datatables()->of(
                SalaryArrear::where('employee_id', $employee->id)->latest('id')->get()
            )
                ->setRowId(fn ($arrear) => $arrear->id)
                ->addColumn('month_year', fn ($row) => $row->month_year_for)
                ->addColumn('action', function ($data) {
                    if (! auth()->user()->can('modify-details-employee')) {
                        return '';
                    }

                    return '<button type="button" name="edit" id="'.$data->id.'" class="arrear_edit btn btn-primary btn-sm"><i class="dripicons-pencil"></i></button>'
                        .'&nbsp;&nbsp;<button type="button" name="delete" id="'.$data->id.'" class="arrear_delete btn btn-danger btn-sm"><i class="dripicons-trash"></i></button>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('employee.salary.arrear.index', compact('employee'));
    }

    public function store(Request $request, Employee $employee)
    {
        if (! auth()->user()->can('store-details-employee')) {
            return response()->json(['success' => __('You are not authorized')]);
        }

        $validator = Validator::make($request->only('month_year', 'amount', 'reason'), [
            'month_year' => 'required',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:191',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()]);
        }

        SalaryArrear::create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'month_year_for' => $request->month_year,
            'amount' => $request->amount,
            'reason' => $request->reason,
            'is_processed' => false,
        ]);

        return response()->json(['success' => __('Data Added successfully.')]);
    }

    public function edit($id)
    {
        if (request()->ajax()) {
            $data = SalaryArrear::findOrFail($id);
            return response()->json(['data' => $data]);
        }
    }

    public function update(Request $request)
    {
        if (! auth()->user()->can('modify-details-employee')) {
            return response()->json(['success' => __('You are not authorized')]);
        }

        $validator = Validator::make($request->only('month_year', 'amount', 'reason', 'hidden_id'), [
            'month_year' => 'required',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:191',
            'hidden_id' => 'required|integer|exists:salary_arrears,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()]);
        }

        SalaryArrear::whereId($request->hidden_id)->update([
            'month_year_for' => $request->month_year,
            'amount' => $request->amount,
            'reason' => $request->reason,
            'is_processed' => false,
        ]);

        return response()->json(['success' => __('Data is successfully updated')]);
    }

    public function destroy($id)
    {
        if (! auth()->user()->can('modify-details-employee')) {
            return response()->json(['success' => __('You are not authorized')]);
        }

        SalaryArrear::whereId($id)->delete();
        return response()->json(['success' => __('Data is successfully deleted')]);
    }
}
