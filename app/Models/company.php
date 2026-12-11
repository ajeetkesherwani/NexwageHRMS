<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
	public function scopeAccessibleFor($query, $user = null)
	{
		$user = $user ?? auth()->user();
		if ($user && $user->company_id) {
			if ($user->userType === 'company') {
				$query->where('user_id', $user->id)
					->where('id', '!=', $user->company_id);
			} else {
				$query->where('id', $user->company_id);
			}
		}
		return $query;
	}

	public static function accessibleIds($user = null): array
	{
		return self::accessibleFor($user)->pluck('id')->toArray();
	}

	protected $fillable = [
		'user_id',
		'username',
		'password',
		'company_name',
		'company_type',
		'trading_name',
		'registration_no',	
		'contact_no',
		'pan_number', // ✅ fixed (was pan_number)
		'email',
		'website',
		'location_id',
		'company_logo',

		// ✅ NEW Compliance Fields
		'gstin',
		'pf_code',
		'esi_code',
		'pf_registration',
		'tan_number',

		// ✅ NEW Operational Fields
		'attendance_radius',
		'office_latitude',
		'office_longitude',
		'allow_outside_location',
		'allow_work_on_leave',
		'auto_cancel_leave_if_worked',
		'overtime_min_minutes',
		'lop_days_basis',
		'is_active',
		'payroll_run_date',
		'financial_year_id',
		'state',
		'payroll_run_time',
		'payroll_run_type',
	];

	public function companyHolidays()
	{
		return $this->hasMany(Holiday::class)
			->select('id','start_date','end_date','is_publish','company_id')
			->where('is_publish','=',1);
	}

	public function Location()
	{
		return $this->hasOne('App\Models\location','id','location_id');
	}

    public function branchJoiningLeaveRules()
    {
        return $this->hasMany(BranchJoiningLeaveRule::class, 'company_id');
    }
}
