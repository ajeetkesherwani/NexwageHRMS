<?php

namespace App\Http\Controllers\FrontEnd;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\GeneralSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class SupportController extends Controller
{
    /**
     * Display the public Support & Help Center page.
     */
    public function index()
    {
        $general_settings = GeneralSetting::latest()->first();
        $company = Company::where('is_active', 1)->first() ?? Company::first();

        return view('frontend.support', compact('general_settings', 'company'));
    }

    /**
     * Handle public support inquiry / contact message submissions.
     */
    public function submit(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:191',
            'email'    => 'required|email|max:191',
            'category' => 'nullable|string|max:100',
            'subject'  => 'required|string|max:191',
            'message'  => 'required|string|max:3000',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Log the support inquiry
        Log::info('Public support inquiry received', [
            'name'     => $request->name,
            'email'    => $request->email,
            'category' => $request->category,
            'subject'  => $request->subject,
            'ip'       => $request->ip(),
        ]);

        return redirect()->back()->with('success', 'Thank you for reaching out! Your support inquiry has been successfully received. A representative will contact you shortly at ' . e($request->email) . '.');
    }
}
