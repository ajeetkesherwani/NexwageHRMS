<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class EmployeeBankAccount extends Model
{
	protected $guarded=[];

	public function employee(){
		return $this->hasOne('App\Models\Employee','id','employee_id');
	}

	protected function decryptIfNeeded($value)
	{
		if (!is_string($value) || $value === '') {
			return $value;
		}
		try {
			return Crypt::decryptString($value);
		} catch (DecryptException $e) {
			return $value;
		}
	}

	public function getAccountTitleAttribute($value) { return $this->decryptIfNeeded($value); }
	public function getAccountNumberAttribute($value) { return $this->decryptIfNeeded($value); }
	public function getBankNameAttribute($value) { return $this->decryptIfNeeded($value); }
	public function getBankCodeAttribute($value) { return $this->decryptIfNeeded($value); }
	public function getBankBranchAttribute($value) { return $this->decryptIfNeeded($value); }
}
