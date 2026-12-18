<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeContact;
use App\Models\EmployeeDocument;
use App\Models\EmployeeQualificaiton;
use App\Models\EmployeeWorkExperience;
use App\Models\EmployeeBankAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Services\FileUploadService;
use Exception;

class EmployeeDetailController extends Controller
{
    protected $fileUploadService;

    public function __construct(FileUploadService $fileUploadService)
    {
        $this->fileUploadService = $fileUploadService;
    }

    /**
     * Get all profile detail info in one go (Optional helper)
     */
    public function getAllDetails(Request $request)
    {
        $user = $request->user();

        $documents = EmployeeDocument::where('employee_id', $user->id)->get();
        foreach ($documents as $doc) {
            $doc->document_file = $doc->document_file ? asset('uploads/document_documents/' . $doc->document_file) : null;
        }

        return response()->json([
            'status' => true,
            'data' => [
                'contacts' => EmployeeContact::where('employee_id', $user->id)->get(),
                'documents' => $documents,
                'qualifications' => EmployeeQualificaiton::where('employee_id', $user->id)->get(),
                'work_experiences' => EmployeeWorkExperience::where('employee_id', $user->id)->get(),
                'bank_details' => EmployeeBankAccount::where('employee_id', $user->id)->first(),
            ]
        ]);
    }

    // --- CONTACT CRUD ---
    public function getContacts(Request $request)
    {
        return response()->json(['status' => true, 'data' => EmployeeContact::where('employee_id', $request->user()->id)->get()]);
    }

    public function storeContact(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'relation' => 'required|string|max:255',
            'contact_name' => 'required|string|max:255',
            'personal_phone' => 'required|string|max:255',
            'personal_email' => 'required|email|max:255',
            // 'work_email' => 'nullable|email|max:255',
            // 'home_phone' => 'nullable|string|max:255',
            // 'work_phone' => 'nullable|string|max:255',
        ]);

        if ($validator->fails())
            return response()->json(['status' => false, 'errors' => $validator->errors()], 422);

        $data = $request->only([
            'relation',
            'contact_name',
            'personal_phone',
            'personal_email',
            'work_email',
            'home_phone',
            'work_phone'
        ]);
        $data['employee_id'] = $request->user()->id;

        $contact = EmployeeContact::create($data);

        return response()->json(['status' => true, 'message' => 'Contact added successfully', 'data' => $contact], 201);
    }

    public function updateContact(Request $request, $id)
    {
        $contact = EmployeeContact::where('id', $id)->where('employee_id', $request->user()->id)->firstOrFail();

        $validator = Validator::make($request->all(), [
            'relation' => 'required|string|max:255',
            'contact_name' => 'required|string|max:255',
            'personal_phone' => 'required|string|max:255',
            'personal_email' => 'required|email|max:255',
            // 'work_email' => 'nullable|email|max:255',
            // 'home_phone' => 'nullable|string|max:255',
            // 'work_phone' => 'nullable|string|max:255',
        ]);

        if ($validator->fails())
            return response()->json(['status' => false, 'errors' => $validator->errors()], 422);

        $data = $request->only([
            'relation',
            'contact_name',
            'personal_phone',
            'personal_email',
            'work_email',
            'home_phone',
            'work_phone'
        ]);

        $contact->update($data);
        return response()->json(['status' => true, 'message' => 'Contact updated successfully', 'data' => $contact]);
    }

    public function deleteContact(Request $request, $id)
    {
        EmployeeContact::where('id', $id)->where('employee_id', $request->user()->id)->delete();
        return response()->json(['status' => true, 'message' => 'Contact deleted successfully']);
    }

    public function getContact(Request $request, $id)
    {
        $contact = EmployeeContact::where('id', $id)->where('employee_id', $request->user()->id)->first();
        if (!$contact) {
            return response()->json(['status' => false, 'message' => 'Contact not found'], 404);
        }
        return response()->json(['status' => true, 'data' => $contact]);
    }

    // --- DOCUMENT CRUD ---
    public function getDocuments(Request $request)
    {
        $documents = EmployeeDocument::where('employee_id', $request->user()->id)->get();
        foreach ($documents as $doc) {
            $doc->document_file = $doc->document_file ? asset('uploads/document_documents/' . $doc->document_file) : null;
        }
        return response()->json(['status' => true, 'data' => $documents]);
    }

    public function storeDocument(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'document_title' => 'required',
            'document_type_id' => 'required',
            // 'expiry_date' => 'required',
            'document_file' => 'nullable|file|max:10240|mimes:jpeg,png,jpg,gif,ppt,pptx,doc,docx,pdf',
        ]);

        if ($validator->fails())
            return response()->json(['status' => false, 'errors' => $validator->errors()], 422);

        $data = [];
        $data['document_title'] = $request->document_title;
        $data['employee_id'] = $request->user()->id;
        $data['document_type_id'] = $request->document_type_id;
        $data['expiry_date'] = $request->expiry_date;
        $data['description'] = $request->description;
        $data['is_notify'] = $request->is_notify;

        if ($request->hasFile('document_file')) {
            $file = $request->document_file;
            $file_name = $data['document_title'] . '.' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/document_documents'), $file_name);
            $data['document_file'] = $file_name;
        }

        $document = EmployeeDocument::create($data);
        if ($document->document_file) {
            $document->document_file = asset('uploads/document_documents/' . $document->document_file);
        }
        return response()->json(['status' => true, 'message' => 'Document uploaded successfully', 'data' => $document], 201);
    }

    public function deleteDocument(Request $request, $id)
    {
        EmployeeDocument::where('id', $id)->where('employee_id', $request->user()->id)->delete();
        return response()->json(['status' => true, 'message' => 'Document deleted successfully']);
    }

    public function updateDocument(Request $request, $id)
    {
        $document = EmployeeDocument::where('id', $id)->where('employee_id', $request->user()->id)->first();
        if (!$document) {
            return response()->json(['status' => false, 'message' => 'Document not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'document_title' => 'required',
            'document_type_id' => 'required',
            // 'expiry_date' => 'required',
            // 'document_file' => 'nullable|file|max:10240|mimes:jpeg,png,jpg,gif,ppt,pptx,doc,docx,pdf',
        ]);

        if ($validator->fails())
            return response()->json(['status' => false, 'errors' => $validator->errors()], 422);

        $data = [];
        $data['document_title'] = $request->document_title ?? $document->document_title;
        $data['document_type_id'] = $request->document_type_id ?? $document->document_type_id;
        $data['expiry_date'] = $request->expiry_date ?? $document->expiry_date;
        $data['description'] = $request->description ?? $document->description;
        $data['is_notify'] = $request->is_notify ?? $document->is_notify;

        if ($request->hasFile('document_file')) {
            // Delete old file if exists
            if ($document->document_file) {
                $file_path = public_path('uploads/document_documents/' . $document->document_file);
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
            $file = $request->document_file;
            $file_name = $data['document_title'] . '.' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/document_documents'), $file_name);
            $data['document_file'] = $file_name;
        }

        $document->update($data);
        if ($document->document_file) {
            $document->document_file = asset('uploads/document_documents/' . $document->document_file);
        }
        return response()->json(['status' => true, 'message' => 'Document updated successfully', 'data' => $document]);
    }

    public function getDocument(Request $request, $id)
    {
        $document = EmployeeDocument::where('id', $id)->where('employee_id', $request->user()->id)->first();
        if (!$document) {
            return response()->json(['status' => false, 'message' => 'Document not found'], 404);
        }
        if ($document->document_file) {
            $document->document_file = asset('uploads/document_documents/' . $document->document_file);
        }
        return response()->json(['status' => true, 'data' => $document]);
    }

    // --- QUALIFICATION CRUD ---
    public function getQualifications(Request $request)
    {
        $user = $request->user();
        $employeeId = $user->id;

        if ($request->filled('employee_id') && (int) $request->query('employee_id') !== (int) $user->id) {
            $requestedId = (int) $request->query('employee_id');
            $accessibleIds = \App\Models\Company::accessibleIds($user);
            if ($user->userType === 'company' && $user->company_id) {
                $accessibleIds[] = $user->company_id;
            }
            $allowed = ((int) $user->role_users_id === 1)
                || Employee::where('id', $requestedId)->whereIn('company_id', array_unique($accessibleIds))->exists();

            if (!$allowed) {
                return response()->json(['status' => false, 'message' => 'Unauthorized to view qualifications for this employee.'], 403);
            }
            $employeeId = $requestedId;
        }

        $documents = EmployeeQualificaiton::with([
            'EducationLevel:id,name',
            'LanguageSkill:id,name',
            'GeneralSkill:id,name',
        ])->where('employee_id', $employeeId)->get();

        foreach ($documents as $doc) {
            if ($doc->attachment) {
                $doc->attachment = file_exists(public_path('uploads/qualifications/' . $doc->attachment))
                    ? asset('uploads/qualifications/' . $doc->attachment)
                    : asset('storage/qualifications/' . $doc->attachment);
            } else {
                $doc->attachment = null;
            }
        }
        return response()->json(['status' => true, 'data' => $documents]);
    }

    public function storeQualification(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'institution_name' => 'required',
            'education_level_id' => 'required',
            'from_date' => 'required',
            'to_date' => 'required',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:2048',
        ]);

        if ($validator->fails())
            return response()->json(['status' => false, 'errors' => $validator->errors()], 422);

        $data = [];
        $data['institution_name'] = $request->institution_name;
        $data['employee_id'] = $request->user()->id;
        $data['education_level_id'] = $request->education_level_id;
        $data['language_skill_id'] = $request->language_skill_id;
        $data['general_skill_id'] = $request->general_skill_id;
        $data['from_year'] = $request->from_date;
        $data['to_year'] = $request->to_date;
        $data['description'] = $request->description;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $file_name = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/qualifications'), $file_name);
            $data['attachment'] = $file_name;
        }

        $qualification = EmployeeQualificaiton::create($data);
        return response()->json(['status' => true, 'message' => 'Qualification added successfully', 'data' => $qualification], 201);
    }

    public function deleteQualification(Request $request, $id)
    {
        $qualification = EmployeeQualificaiton::where('id', $id)->where('employee_id', $request->user()->id)->first();
        if ($qualification) {
            if ($qualification->attachment) {
                \Illuminate\Support\Facades\Storage::delete('public/qualifications/' . $qualification->attachment);
            }
            $qualification->delete();
        }
        return response()->json(['status' => true, 'message' => 'Qualification deleted successfully']);
    }

    public function updateQualification(Request $request, $id)
    {
        $qualification = EmployeeQualificaiton::where('id', $id)->where('employee_id', $request->user()->id)->first();
        if (!$qualification) {
            return response()->json(['status' => false, 'message' => 'Qualification not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'institution_name' => 'required',
            'education_level_id' => 'required',
            'from_date' => 'required',
            'to_date' => 'required',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:2048',
        ]);

        if ($validator->fails())
            return response()->json(['status' => false, 'errors' => $validator->errors()], 422);

        $data = [];
        $data['institution_name'] = $request->institution_name;
        $data['education_level_id'] = $request->education_level_id;
        $data['language_skill_id'] = $request->language_skill_id;
        $data['general_skill_id'] = $request->general_skill_id;
        $data['from_year'] = $request->from_date;
        $data['to_year'] = $request->to_date;
        $data['description'] = $request->description;

        if ($request->hasFile('attachment')) {
            if ($qualification->attachment) {
                $file_path = public_path('uploads/qualifications/' . $qualification->attachment);
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
            $file = $request->file('attachment');
            $file_name = time() . '_' . $file->getClientOriginalName();
            // $file->storeAs('public/qualifications', $file_name);
            $file->move(public_path('uploads/qualifications'), $file_name);
            $data['attachment'] = $file_name;
        }

        $qualification->update($data);
        return response()->json(['status' => true, 'message' => 'Qualification updated successfully', 'data' => $qualification]);
    }

    public function getQualification(Request $request, $id)
    {
        $qualification = EmployeeQualificaiton::with([
            'EducationLevel:id,name',
            'LanguageSkill:id,name',
            'GeneralSkill:id,name',
        ])->where('id', $id)->where('employee_id', $request->user()->id)->first();
        if (!$qualification) {
            return response()->json(['status' => false, 'message' => 'Qualification not found'], 404);
        }
        if ($qualification->attachment) {
            $qualification->attachment = file_exists(public_path('uploads/qualifications/' . $qualification->attachment))
                ? asset('uploads/qualifications/' . $qualification->attachment)
                : asset('storage/qualifications/' . $qualification->attachment);
        }
        return response()->json(['status' => true, 'data' => $qualification]);
    }

    // --- WORK EXPERIENCE CRUD ---
    public function getWorkExperiences(Request $request)
    {
        $experiences = EmployeeWorkExperience::where('employee_id', $request->user()->id)->get();
        foreach ($experiences as $exp) {
            $exp->attachment = $exp->attachment ? asset('uploads/work_experience/' . $exp->attachment) : null;
        }
        return response()->json(['status' => true, 'data' => $experiences]);
    }

    public function storeWorkExperience(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'company_name' => 'required',
            'post' => 'required',
            'from_date' => 'required',
            'to_date' => 'required',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:2048',
        ]);

        if ($validator->fails())
            return response()->json(['status' => false, 'errors' => $validator->errors()], 422);

        $data = [];
        $data['company_name'] = $request->company_name;
        $data['employee_id'] = $request->user()->id;
        $data['post'] = $request->post;
        $data['from_year'] = $request->from_date;
        $data['to_year'] = $request->to_date;
        $data['description'] = $request->description;
        $data['remark'] = $request->remark;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $file_name = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/work_experience'), $file_name);
            $data['attachment'] = $file_name;
        }

        $experience = EmployeeWorkExperience::create($data);
        if ($experience->attachment) {
            $experience->attachment = asset('uploads/work_experience/' . $experience->attachment);
        }
        return response()->json(['status' => true, 'message' => 'Work experience added successfully', 'data' => $experience], 201);
    }

    public function deleteWorkExperience(Request $request, $id)
    {
        $experience = EmployeeWorkExperience::where('id', $id)->where('employee_id', $request->user()->id)->first();
        if ($experience) {
            if ($experience->attachment) {
                \Illuminate\Support\Facades\Storage::delete('public/work_experience/' . $experience->attachment);
            }
            $experience->delete();
        }
        return response()->json(['status' => true, 'message' => 'Work experience deleted successfully']);
    }

    public function getWorkExperience(Request $request, $id)
    {
        $experience = EmployeeWorkExperience::where('id', $id)->where('employee_id', $request->user()->id)->first();
        if (!$experience) {
            return response()->json(['status' => false, 'message' => 'Work experience not found'], 404);
        }
        if ($experience->attachment) {
            $experience->attachment_url = asset('uploads/work_experience/' . $experience->attachment);
        }
        return response()->json(['status' => true, 'data' => $experience]);
    }

    public function updateWorkExperience(Request $request, $id)
    {
        $experience = EmployeeWorkExperience::where('id', $id)->where('employee_id', $request->user()->id)->first();
        if (!$experience) {
            return response()->json(['status' => false, 'message' => 'Work experience not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'company_name' => 'required',
            'post' => 'required',
            'from_date' => 'required',
            'to_date' => 'required',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:2048',
        ]);

        if ($validator->fails())
            return response()->json(['status' => false, 'errors' => $validator->errors()], 422);

        $data = [];
        $data['company_name'] = $request->company_name;
        $data['post'] = $request->post;
        $data['from_year'] = $request->from_date;
        $data['to_year'] = $request->to_date;
        $data['description'] = $request->description;
        $data['remark'] = $request->remark;

        if ($request->hasFile('attachment')) {
            if ($experience->attachment) {
                $file_path = public_path('uploads/work_experience/' . $experience->attachment);
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
            $file = $request->file('attachment');
            $file_name = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/work_experience'), $file_name);
            $data['attachment'] = $file_name;
        }

        $experience->update($data);
        if ($experience->attachment) {
            $experience->attachment = asset('uploads/work_experience/' . $experience->attachment);
        }
        return response()->json(['status' => true, 'message' => 'Work experience updated successfully', 'data' => $experience]);
    }

    // --- BANK ACCOUNT CRUD ---
    public function getBankDetails(Request $request)
    {
        return response()->json(['status' => true, 'data' => EmployeeBankAccount::where('employee_id', $request->user()->id)->first()]);
    }

    public function updateBankDetails(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'account_title' => 'required',
            'bank_branch' => 'required',
            'account_number' => 'required',
            'bank_name' => 'required',
            'bank_code' => 'required',
            'account_type' => 'nullable|in:Saving,Current,Salary'
        ]);

        if ($validator->fails())
            return response()->json(['status' => false, 'errors' => $validator->errors()], 422);

        $bankAccount = EmployeeBankAccount::updateOrCreate(
            ['employee_id' => $request->user()->id],
            [
                'account_title' => $request->account_title,
                'account_number' => $request->account_number,
                'bank_name' => $request->bank_name,
                'bank_code' => $request->bank_code,
                'bank_branch' => $request->bank_branch,
                'account_type' => $request->account_type
            ]
        );

        return response()->json(['status' => true, 'message' => 'Bank details updated successfully', 'data' => $bankAccount]);
    }
}
