<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\EmployeeOldRegimeDeclaration;
use Illuminate\Support\Facades\Validator;
use Exception;

class EmployeeOldRegimeDeclarationController extends Controller
{
    const SECTIONS = ['80C', '80CCD1', '80CCD1B', '80CCD2', '80D', '80DD', '80DDB', '80E', '80G100', '80G50', '80G50OTHER', '80G100OTHER', 'LTA', '24B'];

    const SINGLE_RECORD_SECTIONS = ['80CCD1', '80CCD1B', '80CCD2', '80DD', '80DDB', 'LTA', '24B'];

    const DONEE_NAMES = ['family_planning', 'sports_infra'];

    const DDB_DISEASES = [
        'dementia', 'dystonia_musculorum_deformans', 'motor_neuron_disease', 'ataxia', 'chorea',
        'hemiballismus', 'aphasia', 'parkinsons_disease', 'malignant_cancers', 'aids',
        'chronic_renal_failure', 'hematological_disorders', 'hemophilia', 'thalassaemia'
    ];

    // Fields shared by the different sections, assigned unconditionally (nullable columns).
    const EXTENDED_FIELDS = [
        'premium_self_amount', 'premium_parent_amount', 'checkup_self_amount', 'checkup_parent_amount',
        'medical_exp_self_amount', 'medical_exp_parent_amount',
        'nature_of_disability', 'type_of_disability', 'dependent_type', 'dependent_pan', 'dependent_aadhar',
        'form_10ia_date', 'form_10ia_ack_no', 'udid_number',
        'loan_from', 'loan_account_no', 'loan_date', 'total_loan_amount', 'loan_outstanding_amount',
        'donee_name', 'donee_address', 'donee_city', 'donee_pin', 'donee_state',
        'donation_other_mode', 'donation_cash', 'pan_of_donee', 'transaction_reference_number', 'ifsc_code',
        'lta_excess_fair_amount', 'lta_excess_frequency_amount', 'lta_recovered_amount', 'lta_exempt_amount',
    ];

    public function index(Employee $employee)
    {
        $declarations = EmployeeOldRegimeDeclaration::where('employee_id', $employee->id)->get();

        return response()->json(['data' => $declarations]);
    }

    public function store(Request $request, $employee)
    {
        $logged_user = auth()->user();

        if (!($logged_user->can('modify-details-employee') || $logged_user->id == Employee::find($employee)->id)) {
            return response()->json(['error' => __('You are not authorized')]);
        }

        if (!request()->ajax()) {
            return response()->json(['error' => __('You are not authorized')]);
        }

        $section = $request->section;

        if (!in_array($section, self::SECTIONS)) {
            return response()->json(['errors' => [__('Invalid section.')]]);
        }

        if (in_array($section, self::SINGLE_RECORD_SECTIONS)) {
            $exists = EmployeeOldRegimeDeclaration::where('employee_id', $employee)
                ->where('section', $section)
                ->exists();

            if ($exists) {
                return response()->json(['error' => __('Only one record is allowed for this section. Please edit the existing entry.')]);
            }
        }

        $validator = Validator::make($request->all(), $this->rulesForSection($section));

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()->all()]);
        }

        try {
            $declaration = new EmployeeOldRegimeDeclaration();
            $declaration->employee_id = $employee;
            $declaration->section = $section;
            $declaration->description = $request->description;
            $declaration->document_number = $request->document_number;
            $declaration->pran_number = $request->pran_number;
            $declaration->user_type = $request->user_type;
            $declaration->disease_name = $request->disease_name;
            $declaration->amount = $request->amount;
            $declaration->status = 'pending';
            $declaration->is_senior_citizen = $request->boolean('is_senior_citizen');
            $declaration->is_family_senior_citizen = $request->boolean('is_family_senior_citizen');

            foreach (self::EXTENDED_FIELDS as $field) {
                $declaration->$field = $request->input($field);
            }

            if ($request->hasFile('attachment')) {
                $declaration->attachment = $this->storeAttachment($request->file('attachment'));
            }

            $declaration->save();

            return response()->json(['success' => __('Declaration added successfully.')]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()]);
        }
    }

    public function update(Request $request, $id)
    {
        $logged_user = auth()->user();

        try {
            $declaration = EmployeeOldRegimeDeclaration::findOrFail($id);
            $employee = Employee::find($declaration->employee_id);

            if (!($logged_user->can('modify-details-employee') || $logged_user->id == $employee->id)) {
                return response()->json(['error' => __('You are not authorized')]);
            }

            if (!$logged_user->can('modify-details-employee') && !in_array($declaration->status, ['draft', 'pending'])) {
                return response()->json(['error' => __('Cannot edit submitted declarations.')]);
            }

            if (!request()->ajax()) {
                return response()->json(['error' => __('You are not authorized')]);
            }

            $validator = Validator::make($request->all(), $this->rulesForSection($declaration->section));

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()->all()]);
            }

            $declaration->description = $request->description;
            $declaration->document_number = $request->document_number;
            $declaration->pran_number = $request->pran_number;
            $declaration->user_type = $request->user_type;
            $declaration->disease_name = $request->disease_name;
            $declaration->amount = $request->amount;
            $declaration->is_senior_citizen = $request->boolean('is_senior_citizen');
            $declaration->is_family_senior_citizen = $request->boolean('is_family_senior_citizen');

            foreach (self::EXTENDED_FIELDS as $field) {
                $declaration->$field = $request->input($field);
            }

            if ($logged_user->can('modify-details-employee')) {
                if ($request->has('approved_amount')) {
                    $declaration->approved_amount = $request->approved_amount;
                }
                if ($request->has('status')) {
                    $declaration->status = $request->status;
                }
                if ($request->has('hr_remark')) {
                    $declaration->hr_remark = $request->hr_remark;
                }
            }

            if ($request->hasFile('attachment')) {
                $this->deleteAttachment($declaration->attachment);
                $declaration->attachment = $this->storeAttachment($request->file('attachment'));
            }

            $declaration->save();

            return response()->json(['success' => __('Declaration updated successfully.')]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()]);
        }
    }

    public function destroy($id)
    {
        $logged_user = auth()->user();

        try {
            $declaration = EmployeeOldRegimeDeclaration::findOrFail($id);
            $employee = Employee::find($declaration->employee_id);

            if (!($logged_user->can('modify-details-employee') || $logged_user->id == $employee->id)) {
                return response()->json(['error' => __('You are not authorized')]);
            }

            if (!in_array($declaration->status, ['draft', 'pending'])) {
                return response()->json(['error' => __('Cannot delete submitted declarations.')]);
            }

            $this->deleteAttachment($declaration->attachment);
            $declaration->delete();

            return response()->json(['success' => __('Declaration deleted successfully.')]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()]);
        }
    }

    public function download($id)
    {
        $logged_user = auth()->user();
        $declaration = EmployeeOldRegimeDeclaration::findOrFail($id);
        $employee = Employee::find($declaration->employee_id);

        if (!($logged_user->can('modify-details-employee') || $logged_user->id == $employee->id)) {
            return abort('403', __('You are not authorized'));
        }

        $download_path = public_path('uploads/old_regime_declarations/' . $declaration->attachment);

        if ($declaration->attachment && file_exists($download_path)) {
            return response()->download($download_path);
        }

        return abort('404', __('File not Found'));
    }

    protected function rulesForSection($section)
    {
        $rules = [
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
        ];

        switch ($section) {
            case '80C':
                $rules['description'] = 'required|string|max:255';
                $rules['document_number'] = 'nullable|string|max:100';
                $rules['amount'] = 'required|numeric|min:0';
                break;
            case '80CCD1':
                $rules['pran_number'] = 'required|string|max:50';
                $rules['amount'] = 'required|numeric|min:0';
                break;
            case '80CCD1B':
                $rules['pran_number'] = 'required|string|max:50';
                $rules['amount'] = 'required|numeric|min:0|max:50000';
                break;
            case '80CCD2':
                $rules['pran_number'] = 'required|string|max:50';
                $rules['amount'] = 'required|numeric|min:0';
                break;
            case '80D':
                $rules['premium_self_amount'] = 'nullable|numeric|min:0';
                $rules['premium_parent_amount'] = 'nullable|numeric|min:0';
                $rules['checkup_self_amount'] = 'nullable|numeric|min:0';
                $rules['checkup_parent_amount'] = 'nullable|numeric|min:0';
                $rules['medical_exp_self_amount'] = 'nullable|numeric|min:0';
                $rules['medical_exp_parent_amount'] = 'nullable|numeric|min:0';
                $rules['is_senior_citizen'] = 'nullable|boolean';
                $rules['is_family_senior_citizen'] = 'nullable|boolean';
                $rules['amount'] = 'nullable|numeric|min:0';
                break;
            case '80DD':
                $rules['nature_of_disability'] = 'required|in:normal,severe';
                $rules['type_of_disability'] = 'required|string|max:255';
                $rules['dependent_type'] = 'required|string|max:100';
                $rules['dependent_pan'] = 'nullable|string|max:20';
                $rules['dependent_aadhar'] = 'nullable|string|max:20';
                $rules['form_10ia_date'] = 'nullable|date';
                $rules['form_10ia_ack_no'] = 'nullable|string|max:100';
                $rules['udid_number'] = 'nullable|string|max:50';
                $rules['amount'] = 'nullable|numeric|min:0';
                break;
            case '80DDB':
                $rules['user_type'] = 'required|in:self,dependent';
                $rules['disease_name'] = 'required|in:' . implode(',', self::DDB_DISEASES);
                $rules['amount'] = 'required|numeric|min:0';
                break;
            case '80E':
                $rules['loan_from'] = 'required|string|max:255';
                $rules['loan_account_no'] = 'required|string|max:100';
                $rules['loan_date'] = 'required|date';
                $rules['total_loan_amount'] = 'required|numeric|min:0';
                $rules['loan_outstanding_amount'] = 'nullable|numeric|min:0';
                $rules['amount'] = 'required|numeric|min:0';
                break;
            case 'LTA':
                $rules['lta_excess_fair_amount'] = 'nullable|numeric|min:0';
                $rules['lta_excess_frequency_amount'] = 'nullable|numeric|min:0';
                $rules['lta_recovered_amount'] = 'nullable|numeric|min:0';
                $rules['lta_exempt_amount'] = 'nullable|numeric|min:0';
                break;
            case '24B':
                $rules['loan_from'] = 'required|string|max:255';
                $rules['loan_account_no'] = 'required|string|max:100';
                $rules['loan_date'] = 'required|date';
                $rules['loan_outstanding_amount'] = 'nullable|numeric|min:0';
                $rules['amount'] = 'required|numeric|min:0';
                break;
            case '80G100':
            case '80G50':
            case '80G50OTHER':
            case '80G100OTHER':
                $rules['donee_name'] = 'required|string|max:255';
                $rules['donee_address'] = 'required|string|max:255';
                $rules['donee_city'] = 'required|string|max:100';
                $rules['donee_pin'] = 'required|string|max:10';
                $rules['donee_state'] = 'required|string|max:100';
                $rules['amount'] = 'required|numeric|min:0';
                $rules['donation_other_mode'] = 'nullable|numeric|min:0';
                $rules['donation_cash'] = 'nullable|numeric|min:0|max:2000';
                $rules['pan_of_donee'] = 'nullable|string|max:20';
                $rules['transaction_reference_number'] = 'nullable|string|max:100';
                $rules['ifsc_code'] = 'nullable|string|max:20';
                break;
        }

        return $rules;
    }

    protected function storeAttachment($file)
    {
        $filename = time() . '_' . $file->getClientOriginalName();
        $file->storeAs('old_regime_declarations', $filename);

        return $filename;
    }

    protected function deleteAttachment($filename)
    {
        if (!$filename) {
            return;
        }

        $path = public_path('uploads/old_regime_declarations/' . $filename);

        if (file_exists($path)) {
            unlink($path);
        }
    }
}
