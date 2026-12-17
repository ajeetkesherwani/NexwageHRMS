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

    public function model(array $row)
	{
        $branch_name      =  $row['branch'] ?? $row['company_name'] ?? null;
        $department_name  =  $row['department'] ?? $row['department_name'] ?? null;
        $designation_name =  $row['designation'] ?? $row['designation_name'] ?? null;
        $shift_name       =  $row['office_shift'] ?? $row['shift_name'] ?? null;
        $role_name        =  $row['role'] ?? $row['role_name'] ?? null;

        $company = Company::where('company_name', $branch_name)->select('id')->first();
        $department = $company ? department::where('department_name', $department_name)->where('company_id', $company->id)->select('id')->first() : null;
        $designation = ($company && $department) ? designation::where('designation_name', $designation_name)->where('company_id', $company->id)->where('department_id', $department->id)->select('id')->first() : null;
        $office_shift = $company ? office_shift::where('name', $shift_name)->where('company_id', $company->id)->select('id')->first() : null;
        $role = ($company ? Role::where('name', $role_name)->where('company_id', $company->id)->select('id')->first() : null)
            ?? Role::where('name', $role_name)->select('id')->first();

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
		return [
			'first_name' => 'required',
			'last_name' => 'required',
            'empl_id' => 'required|unique:employees,staff_id',
            'email'    => 'nullable|email|unique:users',
            'phone' => 'required|unique:users,contact_no',
            'date_of_joining' => 'required',
            'dob' => 'required',
            'gender' => 'nullable|in:Male,Female,Other',
            'branch'=> 'required|exists:companies,company_name',
            'department'=> 'required|exists:departments,department_name',
            'designation'=> 'required|exists:designations,designation_name',
            'office_shift'=> 'required|exists:office_shifts,name',
            'username' => 'required|unique:users',
            'role'=> 'required|exists:roles,name',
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
