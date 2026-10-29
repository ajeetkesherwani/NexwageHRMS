<?php

namespace App\Models;
 
use App\Casts\LegacyEncrypted;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;


class Employee extends Model
{
	use Notifiable;
	protected $fillable = [
		'id',
		'first_name',
		'last_name',
		'staff_id',
		'email',
		'contact_no',
		'date_of_birth',
		'gender',
		'status_id',
		'office_shift_id',
		'salary_id',
		'location_id',
		'designation_id',
		'company_id',
		'department_id',
		'is_active',
		'role_users_id',
		'permission_role_id',
		'joining_date',
		'exit_date',
		'marital_status',
		'address',
		'city',
		'state',
		'country',
		'zip_code',
		'cv',
		'skype_id',
		'fb_id',
		'twitter_id',
		'linkedIn_id',
		'whatsapp_id',
		'basic_salary',
		'payslip_type',
		'leave_id',
		'attendance_id',
		'performance_id',
		'award_id',
		'transfer_id',
		'resignation_id',
		'travel_id',
		'promotion_id',
		'complain_id',
		'warning_id',
		'termination_id',
		'attendance_type',
		'total_leave',
		'remaining_leave',
		'pension_type',
		'pension_amount',
		'on_site_attendance',
		'esic_number',
		'pf_number',
		'uan_number',
		'pf_enabled',
		'pf_wage_basis',
		'pf_deduct_lop',
		'esi_enabled',
		'esi_deduct_lop',
		'esi_deduct_above_ceiling',
		'pan_number',
		'aadhaar_number',
		'tax_regime',
		'professional_tax_state',
		'hra_residence_city_type',
		'blood_grp',
		'encrypted_pan_number',
		'encrypted_aadhaar_number',
		'encrypted_uan_number',
		'encrypted_pf_number',
		'encrypted_esic_number',
		'is_pt_applicable',
	];

    protected $casts = [
        'is_active' => 'boolean',
        'pf_enabled' => 'boolean',
        'pf_deduct_lop' => 'boolean',
        'esi_enabled' => 'boolean',
        'esi_deduct_lop' => 'boolean',
        'esi_deduct_above_ceiling' => 'boolean',
        'is_pt_applicable' => 'boolean',
        'encrypted_pf_number' => LegacyEncrypted::class,
        'encrypted_uan_number' => LegacyEncrypted::class,
        'encrypted_pan_number' => LegacyEncrypted::class,
        'encrypted_aadhaar_number' => LegacyEncrypted::class,
        'encrypted_esic_number' => LegacyEncrypted::class,
    ];

	public function getFullNameAttribute()
	{
		return ucfirst($this->first_name) . ' ' . ucfirst($this->last_name);
	}

	public function getBirthDateAttribute()
	{
		return $this->date_of_birth;
	}

	public function department()
	{
		return $this->hasOne('App\Models\department', 'id', 'department_id');
	}

	public function officeShift()
	{
		return $this->hasOne('App\Models\office_shift', 'id', 'office_shift_id')->with('weekdays');
	}

	public function company()
	{
		return $this->hasOne('App\Models\Company', 'id', 'company_id');
	}

	public function location()
	{
		return $this->belongsTo('App\Models\location', 'location_id', 'id');
	}

	public function designation()
	{
		return $this->belongsTo('App\Models\designation', 'designation_id', 'id');
	}

	public function status()
	{
		return $this->hasOne('App\Models\status', 'id', 'status_id');
	}

	// Employee statuses (Settings > Employee Status) that are not allowed to apply for leave.
	public const LEAVE_BLOCKED_STATUSES = ['inactive', 'blocked', 'terminated', 'resigned'];

	public function isLeaveBlockedByStatus(): bool
	{
		$title = strtolower(trim($this->status->status_title ?? ''));

		return in_array($title, self::LEAVE_BLOCKED_STATUSES, true);
	}

	public function user()
	{
		return $this->hasOne('App\Models\User', 'id', 'id');
	}

	public function role()
	{
		return $this->hasOne('Spatie\Permission\Models\Role', 'id', 'role_users_id');
	}

	public function salaryBasic()
	{
		return $this->hasMany(SalaryBasic::class);
	}

	public function allowances()
	{
		return $this->hasMany(SalaryAllowance::class);
	}
	public function deductions()
	{
		return $this->hasMany(SalaryDeduction::class);
	}
	public function commissions()
	{
		return $this->hasMany(SalaryCommission::class);
	}
	public function loans()
	{
		return $this->hasMany(SalaryLoan::class);
	}
	public function otherPayments()
	{
		return $this->hasMany(SalaryOtherPayment::class);
	}
	public function overtimes()
	{
		return $this->hasMany(SalaryOvertime::class);
	}
	public function salaryArrears()
	{
		return $this->hasMany(SalaryArrear::class);
	}
	public function payslips()
	{
		return $this->hasMany(Payslip::class);
	}

	public function payslipNew()
	{
		return $this->hasOne(Payslip::class);
	}

	public function employeeAttendance()
	{
		return $this->hasMany(Attendance::class);
	}

	public function employeeLeave()
	{
		return $this->hasMany(leave::class)
			->select('id', 'start_date', 'end_date', 'status', 'employee_id', 'leave_type_id', 'total_days')
			->whereStatus('approved');
	}
	public function employeeLeaveTypeDetail()
	{
		return $this->hasOne(EmployeeLeaveTypeDetail::class);
	}



	public function setDateOfBirthAttribute($value)
	{
		if (empty($value)) {
			$this->attributes['date_of_birth'] = null;
		} else {
			try {
				$this->attributes['date_of_birth'] = Carbon::createFromFormat(env('Date_Format'), $value)->format('Y-m-d');
			} catch (\Exception $e) {
				try {
					$this->attributes['date_of_birth'] = Carbon::parse($value)->format('Y-m-d');
				} catch (\Exception $ex) {
					$this->attributes['date_of_birth'] = $value;
				}
			}
		}
	}

	public function getDateOfBirthAttribute($value)
	{
		return Carbon::parse($value)->format(env('Date_Format'));
	}

	public function setJoiningDateAttribute($value)
	{
		if (empty($value)) {
			$this->attributes['joining_date'] = null;
		} else {
			try {
				$this->attributes['joining_date'] = Carbon::createFromFormat(env('Date_Format'), $value)->format('Y-m-d');
			} catch (\Exception $e) {
				try {
					$this->attributes['joining_date'] = Carbon::parse($value)->format('Y-m-d');
				} catch (\Exception $ex) {
					$this->attributes['joining_date'] = $value;
				}
			}
		}
	}

	public function getJoiningDateAttribute($value)
	{
		if ($value === null) {
			return '';
		} else {
			return Carbon::parse($value)->format(env('Date_Format'));
		}
	}

	public function setExitDateAttribute($value)
	{
		if (empty($value)) {
			$this->attributes['exit_date'] = null;
		} else {
			try {
				$this->attributes['exit_date'] = Carbon::createFromFormat(env('Date_Format'), $value)->format('Y-m-d');
			} catch (\Exception $e) {
				try {
					$this->attributes['exit_date'] = Carbon::parse($value)->format('Y-m-d');
				} catch (\Exception $ex) {
					$this->attributes['exit_date'] = $value;
				}
			}
		}
	}

	public function getExitDateAttribute($value)
	{
		if ($value === null) {
			return '';
		} else {
			return Carbon::parse($value)->format(env('Date_Format'));
		}
	}
	// Employee's manager / head
	public function manager()
	{
		return $this->belongsTo(Employee::class, 'reporting_to', 'id');
	}

	// Employees reporting to this employee
	public function subordinates()
	{
		return $this->hasMany(Employee::class, 'reporting_to');
	}

	public function bankAccount()
	{
		return $this->hasOne(EmployeeBankAccount::class, 'employee_id', 'id');
	}

	public function taxDeclarations()
	{
		return $this->hasMany(EmployeeTaxDeclaration::class, 'employee_id', 'id');
	}

	public function previousEmployerIncomes()
	{
		return $this->hasMany(EmployeePreviousEmployerIncome::class, 'employee_id', 'id');
	}
}
