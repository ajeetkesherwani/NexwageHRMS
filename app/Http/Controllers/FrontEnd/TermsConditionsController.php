<?php

namespace App\Http\Controllers\FrontEnd;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class TermsConditionsController extends Controller
{
    /**
     * Show the Terms and Conditions page.
     */
    public function index()
    {
        return view('frontend.terms_conditions');
    }
}
