<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\IpSetting;
use App\Providers\RouteServiceProvider;
use App\Models\User;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{

    use AuthenticatesUsers;

    //redirect to the login page

    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }
    

     // over riding the method for custom redirecting after login
    protected function authenticated(Request $request, $user)
    {
        if ((int) $user->is_active === 0) {
            \Illuminate\Support\Facades\Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->withErrors([
                $this->username() => __('Your account is inactive or resigned. Please contact HR.'),
            ]);
        }

        $employee = \App\Models\Employee::with('status')->find($user->id);
        if ($employee) {
            $statusTitle = strtolower(trim((string) optional($employee->status)->status_title));
            if ((int) $employee->is_active === 0 || in_array($statusTitle, ['inactive', 'resigned'], true)) {
                \Illuminate\Support\Facades\Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect('/login')->withErrors([
                    $this->username() => __('Your employee account is :status and cannot log in.', [
                        'status' => $statusTitle ?: 'inactive',
                    ]),
                ]);
            }
        }

        //saving login timestamps and ip after login
        $user->timestamps = false;
        $user->last_login_date = Carbon::now()->toDateTimeString();
        // $user->last_login_ip = $request->ip();
        $user->last_login_ip = request()->ip();
        $user->save();

        if ($user->role_users_id == 1)
        {
            return redirect('/admin/dashboard');
        }
        elseif($user->role_users_id == 11 || $user->role_users_id == "11")
        {
            return redirect('/company/dashboard');
        }
        elseif ($user->role_users_id == 3)
        {
            return redirect('/client/dashboard');
        } //if employee
        else
        {
            return redirect('/employee/dashboard');
        }
    }


	public function username()
	{
		return 'username';
	}

}
