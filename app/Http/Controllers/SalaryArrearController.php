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
                ->addColumn('period', function ($row) {
                    $from = $row->from_month ?: $row->month_year_for;
                    $to = $row->to_month ?: $from;

                    return $from === $to ? $from : $from.' - '.$to;
                })
                ->addColumn('type', function ($row) {
                    return $row->arrear_type === 'recovery'
                        ? '<span class="badge badge-danger">'.__('Recovery').'</span>'
                        : '<span class="badge badge-success">'.__('Payment').'</span>';
                })
                ->addColumn('component', fn ($row) => $row->component ?: 'General')
                ->editColumn('amount', fn ($row) => number_format((float) $row->amount, 2, '.', ''))
                ->addColumn('action', function ($data) {
                    if (! auth()->user()->can('modify-details-employee')) {
                        return '';
                    }

                    return '<button type="button" name="edit" id="'.$data->id.'" class="arrear_edit btn btn-primary btn-sm"><i class="dripicons-pencil"></i></button>'
                        .'&nbsp;&nbsp;<button type="button" name="delete" id="'.$data->id.'" class="arrear_delete btn btn-danger btn-sm"><i class="dripicons-trash"></i></button>';
                })
                ->rawColumns(['action', 'type'])
                ->make(true);
        }

        return view('employee.salary.arrear.index', compact('employee'));
    }

    public function store(Request $request, Employee $employee)
    {
        if (! auth()->user()->can('store-details-employee')) {
            return response()->json(['success' => __('You are not authorized')]);
        }

        $validator = Validator::make($request->only('arrear_type', 'component', 'from_month', 'to_month', 'month_year', 'amount', 'reason'), [
            'arrear_type' => 'required|in:payment,recovery',
            'component' => 'nullable|string|max:50',
            'from_month' => 'nullable|string|max:20',
            'to_month' => 'nullable|string|max:20',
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
            'arrear_type' => $request->arrear_type,
            'component' => $request->component,
            'from_month' => $request->from_month,
            'to_month' => $request->to_month ?: $request->from_month,
            'month_year_for' => $request->month_year,
            'amount' => $this->signedAmount($request),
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

        $validator = Validator::make($request->only('arrear_type', 'component', 'from_month', 'to_month', 'month_year', 'amount', 'reason', 'hidden_id'), [
            'arrear_type' => 'required|in:payment,recovery',
            'component' => 'nullable|string|max:50',
            'from_month' => 'nullable|string|max:20',
            'to_month' => 'nullable|string|max:20',
            'month_year' => 'required',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:191',
            'hidden_id' => 'required|integer|exists:salary_arrears,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()]);
        }

        SalaryArrear::whereId($request->hidden_id)->update([
            'arrear_type' => $request->arrear_type,
            'component' => $request->component,
            'from_month' => $request->from_month,
            'to_month' => $request->to_month ?: $request->from_month,
            'month_year_for' => $request->month_year,
            'amount' => $this->signedAmount($request),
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

    protected function signedAmount(Request $request): float
    {
        $amount = abs((float) $request->amount);

        return $request->arrear_type === 'recovery' ? -1 * $amount : $amount;
    }
}
