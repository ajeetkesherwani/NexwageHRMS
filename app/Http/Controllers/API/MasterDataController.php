<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\DocumentType;
use App\Models\QualificationSkill;
use App\Models\QualificationLanguage;
use App\Models\QualificationEducationLevel;
use App\Models\Employee;
use Illuminate\Http\Request;

class MasterDataController extends Controller
{
    /**
     * Fetch master data for document types, skills, and languages.
     * All data is filtered by the authenticated user's company_id.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $employee = Employee::where('id', $user->id)->first();
        $companyId = $employee->company_id;
        $type = $request->input('type'); // Available: document_types, skills, languages

        $data = [];

        // Determine which types to fetch
        $fetchDocumentTypes = (!$type || $type === 'document_types');
        $fetchSkills = (!$type || $type === 'skills');
        $fetchLanguages = (!$type || $type === 'languages');
        $fetchQualificationEducationLevel = (!$type || $type === 'qualification_education_level');

        if ($fetchDocumentTypes) {
            $data['document_types'] = DocumentType::where('company_id', $companyId)
                ->select('id', 'document_type as name')
                ->get();
        }

        if ($fetchSkills) {
            $data['skills'] = QualificationSkill::where('company_id', $companyId)
                ->select('id', 'name')
                ->get();
        }

        if ($fetchLanguages) {
            $data['languages'] = QualificationLanguage::where('company_id', $companyId)
                ->select('id', 'name')
                ->get();
        }

        if ($fetchQualificationEducationLevel) {
            $data['qualification_education_level'] = QualificationEducationLevel::where('company_id', $companyId)
                ->select('id', 'name')
                ->get();
        }

        // Handle scenario where an invalid type was requested specifically
        if ($type && empty($data)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid data type requested. Available types: document_types, skills, languages.',
                'data' => (object) []
            ], 400);
        }

        return response()->json([
            'status' => true,
            'message' => 'Master data fetched successfully',
            'data' => $data
        ]);
    }
}
