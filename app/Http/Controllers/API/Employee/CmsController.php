<?php

namespace App\Http\Controllers\API\Employee;

use App\Http\Controllers\Controller;
use App\Models\CMS;
use Illuminate\Http\Request;

class CmsController extends Controller
{
    /**
     * Get CMS Pages (Home, About Us, Contact)
     */
    public function getCmsDetails()
    {
        $cms = CMS::find(1);

        if (!$cms) {
            return response()->json([
                'status' => false,
                'message' => 'CMS details not found.',
                'data' => null
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'CMS details fetched successfully',
            'data' => [
                'home' => $cms->home,
                'about' => $cms->about,
                'contact' => $cms->contact,
            ]
        ], 200);
    }
}
