<?php

namespace App\Http\Controllers\FrontEnd;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PrivacyPolicyController extends Controller
{
    /**
     * Show the Privacy Policy page.
     */
    public function index()
    {
        return view('frontend.privacy_policy');
    }
}
