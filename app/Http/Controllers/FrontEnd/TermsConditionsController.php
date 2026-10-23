<?php

namespace App\Http\Controllers\FrontEnd;

use App\Http\Controllers\Controller;
use App\Models\CMS;
use App\Models\Company;
use App\Models\GeneralSetting;
use Illuminate\Http\Request;

class TermsConditionsController extends Controller
{
    /**
     * Show the Terms and Conditions page.
     */
    public function index()
    {
        $cms = CMS::first();
        $termsCondition = $cms ? $cms->terms_condition : null;
        $general_settings = GeneralSetting::latest()->first();
        $company = Company::where('is_active', 1)->first() ?? Company::first();

        return view('frontend.terms_conditions', compact('termsCondition', 'general_settings', 'company'));
    }
}
