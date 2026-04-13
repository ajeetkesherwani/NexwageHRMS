<?php

namespace App\Http\Controllers\API\System;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Services\AuditService;

class DownloadController extends Controller
{
    /**
     * Download a private file via signed URL
     */
    public function download(Request $request)
    {
        // 1. Signature check (already done by middleware 'signed' if passed)
        if (!$request->hasValidSignature()) {
            return response()->json(['message' => 'Invalid or expired signature.'], 403);
        }

        $user = auth()->user();
        $filePath = $request->query('file');
        $companyId = $request->query('company_id');
        $employeeId = $request->query('employee_id');

        // 2. Cross-tenant isolation check
        if ($user->company_id != $companyId && !$user->can('super-admin')) {
            return response()->json(['message' => 'Cross-tenant access denied.'], 403);
        }

        // 3. Ownership check (if employee is accessing)
        if ($user->role_users_id == 5) { // Employee role ID assumed from previous turnout
             if ($user->emp_id != $employeeId) {
                return response()->json(['message' => 'Ownership check failed.'], 403);
             }
        }

        // 4. File existence
        if (!Storage::disk('local')->exists($filePath)) {
            return response()->json(['message' => 'File not found.'], 404);
        }

        // 5. Audit Log (Security enrichment)
        AuditService::log('Security', 'File Downloaded', $employeeId, null, [
            'file_path' => $filePath,
            'ip' => $request->ip()
        ]);

        return Storage::disk('local')->download($filePath);
    }
}
