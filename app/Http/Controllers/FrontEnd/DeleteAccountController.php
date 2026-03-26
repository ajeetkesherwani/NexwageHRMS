<?php

namespace App\Http\Controllers\FrontEnd;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class DeleteAccountController extends Controller
{
    /**
     * Show Delete Account UI
     */
    public function index()
    {
        return view('frontend.delete_account');
    }

    /**
     * Handle Delete Account Request
     */
    public function submit(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Fetch user based on username
        $user = User::where('username', $request->username)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return redirect()->back()
                ->with('error', 'Invalid username or password.')
                ->withInput();
        }

        DB::beginTransaction();
        try {
            // Revoke all tokens if Sanctum is used
            if(method_exists($user, 'tokens')) {
                $user->tokens()->delete();
            }

            // Remove Employee matching the ID
            Employee::where('id', $user->id)->delete();

            // Delete User record
            // Profile photo removal is skipped here based on existing project conventions, 
            // but can be added if needed via unlink()
            User::where('id', $user->id)->delete();

            DB::commit();

            return redirect()->route('frontend.delete-account')->with('success', 'Your account has been deleted permanently.');

        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with('error', 'Something went wrong: ' . $e->getMessage());
        }
    }
}
