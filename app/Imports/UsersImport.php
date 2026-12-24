<?php

namespace App\Imports;

use App\Models\Employee;
use App\Models\User;
use App\Models\Company;
use App\Models\department;
use App\Models\designation;
use App\Models\Country;
use App\Models\office_shift;
use Spatie\Permission\Models\Role;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class UsersImport implements ToModel,WithHeadingRow, ShouldQueue,WithChunkReading,WithBatchInserts, WithValidation
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */

	use Importable;

    protected array $allowedCompanyIds = [];
    protected array $roleCompanyIds = [];
    protected bool $isSuperAdmin = false;

    public function __construct(?User $user = null)
    {
        $user = $user ?? auth()->user();

        if (!$user || (int) $user->role_users_id === 1 || !$user->company_id) {
            $this->isSuperAdmin = true;
            return;
        }

        $this->allowedCompanyIds = array_values(array_unique(array_map('intval', Company::accessibleIds($user))));
        $this->roleCompanyIds = $this->allowedCompanyIds;

        if ($user->userType === 'company' && $user->company_id) {
            $this->roleCompanyIds[] = (int) $user->company_id;
            $this->roleCompanyIds = array_values(array_unique($this->roleCompanyIds));
        }
    }

    public function model(array $row)
	{
        $branch_name      =  $row['branch'] ?? $row['company_name'] ?? null;
        $department_name  =  $row['department'] ?? $row['department_name'] ?? null;
        $designation_name =  $row['designation'] ?? $row['designation_name'] ?? null;
        $shift_name       =  $row['office_shift'] ?? $row['shift_name'] ?? null;
        $role_name        =  $row['role'] ?? $row['role_name'] ?? null;

        $companyQuery = Company::where('company_name', $branch_name);
        if (!$this->isSuperAdmin) {
            $companyQuery->whereIn('id', $this->allowedCompanyIds);
        }
        $company = $companyQuery->select('id')->first();

        if (!$company) {
            return null;
        }

        $department = department::where('department_name', $department_name)
            ->where('company_id', $company->id)
            ->select('id')
            ->first();
        $designation = $department
            ? designation::where('designation_name', $designation_name)
                ->where('company_id', $company->id)
                ->where('department_id', $department->id)
                ->select('id')
                ->first()
            : null;
        $office_shift = office_shift::where('name', $shift_name)
            ->where('company_id', $company->id)
            ->select('id')
            ->first();
        $role = Role::where('name', $role_name)
            ->where('company_id', $company->id)
            ->select('id')
            ->first()
            ?? Role::where('name', $role_name)
                ->where(function ($q) {
                    $q->whereNull('company_id');
                    if (!$this->isSuperAdmin && !empty($this->roleCompanyIds)) {
                        $q->orWhereIn('company_id', $this->roleCompanyIds);
                    }
                })
                ->select('id')
                ->first();

        $phone = $row['phone'] ?? $row['contact_no'] ?? null;
        $staffId = $row['empl_id'] ?? $row['staff_id'] ?? null;
        $joiningDate = $row['date_of_joining'] ?? $row['joining_date'] ?? null;
        $dob = $row['dob'] ?? $row['date_of_birth'] ?? null;
        $panNumber = $row['pannumber'] ?? $row['pan_number'] ?? null;
        $aadhaarNumber = $row['aadhar_numner'] ?? $row['aadhaar_number'] ?? $row['aadhar_number'] ?? null;
        $uanNumber = $row['uan_number'] ?? null;
        $esicNumber = $row['esic_number'] ?? null;
        $taxRegimeRaw = $row['taxregim'] ?? $row['tax_regime'] ?? null;
        $taxRegime = $taxRegimeRaw !== null && $taxRegimeRaw !== '' ? strtolower(trim((string) $taxRegimeRaw)) : null;

        $onSite = $row['on_site_attendance'] ?? 0;
        if (is_string($onSite)) {
            $onSite = in_array(strtolower(trim($onSite)), ['1', 'yes', 'true', 'y'], true) ? 1 : 0;
        }

		$user = User::create([
			'first_name' => $row['first_name'],
			'last_name' => $row['last_name'],
			'username' => $row['username'],
			'email' => $row['email'] ?? null,
			'password' => Hash::make($row['password']),
			'contact_no' => $phone,
			'role_users_id'=> $role?->id ?? 2,
			'userType' => 'employee',
			'company_id' => $company?->id,
			'is_active'=> 1,
			'on_site_attendance'=> (int) $onSite,
		]);
		if ($role) {
			$user->syncRoles([$role->id]);
		}

		return new Employee([
			'id' => $user->id,
			'first_name' => $row['first_name'],
			'last_name' => $row['last_name'],
            'staff_id' => $staffId,
			'email' => $row['email'] ?? null,
			'contact_no' => $phone,
			'joining_date' => $joiningDate,
			'date_of_birth' => $dob,
			'gender' => $row['gender'] ?? null,
			'company_id'=> $company?->id,
			'department_id'=> $department?->id,
			'designation_id'=> $designation?->id,
			'office_shift_id'=> $office_shift?->id,
			'role_users_id'=> $role?->id ?? 2,
			'userType' => 'employee',
            'pan_number' => $panNumber,
            'encrypted_pan_number' => $panNumber,
            'aadhaar_number' => $aadhaarNumber,
            'encrypted_aadhaar_number' => $aadhaarNumber,
            'uan_number' => $uanNumber,
            'encrypted_uan_number' => $uanNumber,
            'esic_number' => $esicNumber,
            'encrypted_esic_number' => $esicNumber,
            'tax_regime' => $taxRegime,
            'is_active'=> 1,
		]);
	}

	public function rules(): array
	{
        $branchRule = Rule::exists('companies', 'company_name');
        $departmentRule = Rule::exists('departments', 'department_name');
        $designationRule = Rule::exists('designations', 'designation_name');
        $shiftRule = Rule::exists('office_shifts', 'name');
        $roleRule = Rule::exists('roles', 'name');
        $emplIdRule = Rule::unique('employees', 'staff_id');
        $emailRule = Rule::unique('users', 'email');
        $phoneRule = Rule::unique('users', 'contact_no');
        $usernameRule = Rule::unique('users', 'username');

        if (!$this->isSuperAdmin) {
            $allowedIds = $this->allowedCompanyIds;
            $roleCompanyIds = $this->roleCompanyIds;

            $branchRule->where(fn ($q) => $q->whereIn('id', $allowedIds));
            $departmentRule->where(fn ($q) => $q->whereIn('company_id', $allowedIds));
            $designationRule->where(fn ($q) => $q->whereIn('company_id', $allowedIds));
            $shiftRule->where(fn ($q) => $q->whereIn('company_id', $allowedIds));
            $roleRule->where(function ($q) use ($roleCompanyIds) {
                $q->whereNull('company_id');
                if (!empty($roleCompanyIds)) {
                    $q->orWhereIn('company_id', $roleCompanyIds);
                }
            });
            $emplIdRule->where(fn ($q) => $q->whereIn('company_id', $allowedIds));
            $emailRule->where(fn ($q) => $q->whereIn('company_id', $allowedIds));
            $phoneRule->where(fn ($q) => $q->whereIn('company_id', $allowedIds));
            $usernameRule->where(fn ($q) => $q->whereIn('company_id', $allowedIds));
        }

		return [
			'first_name' => 'required',
			'last_name' => 'required',
            'empl_id' => ['required', $emplIdRule],
            'email'    => ['nullable', 'email', $emailRule],
            'phone' => ['required', $phoneRule],
            'date_of_joining' => 'required',
            'dob' => 'required',
            'gender' => 'nullable|in:Male,Female,Other',
            'branch'=> ['required', $branchRule],
            'department'=> ['required', $departmentRule],
            'designation'=> ['required', $designationRule],
            'office_shift'=> ['required', $shiftRule],
            'username' => ['required', $usernameRule],
            'role'=> ['required', $roleRule],
            'password' => 'required|min:4',
		];
	}

	public function chunkSize(): int
	{
		return 500;
	}

	public function batchSize(): int
	{
		return 1000;
	}
}
