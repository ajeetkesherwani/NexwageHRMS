<?php

namespace App\Http\Controllers\FrontEnd;

use App\Http\Controllers\Controller;
use App\Models\CMS;
use App\Models\Company;
use App\Models\GeneralSetting;
use Illuminate\Http\Request;

class PrivacyPolicyController extends Controller
{
    /**
     * Show the Privacy Policy page.
     */
    public function index()
    {
        $cms = CMS::first();
        $privacyPolicy = $cms ? $cms->privacy_policy : null;
        $general_settings = GeneralSetting::latest()->first();
        $company = Company::where('is_active', 1)->first() ?? Company::first();

        return view('frontend.privacy_policy', compact('privacyPolicy', 'general_settings', 'company'));
    }
}
