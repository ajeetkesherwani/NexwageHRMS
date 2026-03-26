<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\CMS;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CmsController extends Controller
{
    /**
     * Fetch CMS data
     * GET /api/cms
     */
    public function index()
    {
        $cms = CMS::first();

        if (!$cms) {
            return response()->json([
                'status' => false,
                'message' => 'No CMS data found.',
                'data' => null
            ], 404);
        }    

        return response()->json([
            'status' => true,
            'message' => 'CMS data retrieved successfully.',
            'data' => $cms
        ], 200);
    }

    /**
     * Create CMS data (Only allowed if no record exists)
     * POST /api/cms
     */
    public function store(Request $request)
    {
        // Check if a row already exists
        if (CMS::count() > 0) {
            return response()->json([
                'status' => false,
                'message' => 'CMS data already exists. Please use PUT to update.',
                'data' => null
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'privacy_policy' => 'nullable|string',
            'terms_condition' => 'nullable|string',
            'about_us' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $cms = CMS::create($request->only(['privacy_policy', 'terms_condition', 'about_us']));

        return response()->json([
            'status' => true,
            'message' => 'CMS data created successfully.',
            'data' => $cms
        ], 201);
    }

    /**
     * Update existing CMS record
     * PUT /api/cms
     */
    public function update(Request $request)
    {
        $cms = CMS::first();

        if (!$cms) {
            return response()->json([
                'status' => false,
                'message' => 'No CMS data found to update. Please use POST to create it first.',
                'data' => null
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'privacy_policy' => 'nullable|string',
            'terms_condition' => 'nullable|string',
            'about_us' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $cms->update($request->only(['privacy_policy', 'terms_condition', 'about_us']));

        return response()->json([
            'status' => true,
            'message' => 'CMS data updated successfully.',
            'data' => $cms
        ], 200);
    }
}
