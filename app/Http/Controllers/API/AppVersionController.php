<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AppVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AppVersionController extends Controller
{
    /**
     * Get Latest App Version
     * GET /api/version
     */
    public function index()
    {
        $version = AppVersion::orderBy('created_at', 'desc')->first();

        if (!$version) {
            return response()->json([
                'status' => false,
                'message' => 'No versions found.',
                'data' => null
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Latest version fetched successfully.',
            'data' => [
                'version' => $version->version,
                'force_update' => (bool) $version->force_update,
                'message' => $version->message,
            ]
        ], 200);
    }

    /**
     * Create New Version Entry
     * POST /api/version
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'version' => 'required|string',
            'force_update' => 'boolean',
            'message' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $version = AppVersion::create([
            'version' => $request->version,
            'force_update' => $request->boolean('force_update'),
            'message' => $request->message,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'New version recorded successfully.',
            'data' => $version
        ], 201);
    }

    /**
     * Update Version
     * PUT /api/version/{id}
     */
    public function update(Request $request, $id)
    {
        $version = AppVersion::find($id);

        if (!$version) {
            return response()->json([
                'status' => false,
                'message' => 'Version not found.',
                'data' => null
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'version' => 'sometimes|required|string',
            'force_update' => 'boolean',
            'message' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $version->update($request->only(['version', 'force_update', 'message']));

        return response()->json([
            'status' => true,
            'message' => 'Version updated successfully.',
            'data' => $version
        ], 200);
    }
}
