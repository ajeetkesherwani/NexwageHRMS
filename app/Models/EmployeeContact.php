<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeContact extends Model
{
	protected $fillable = [
		'employee_id',
		'relation',
		'contact_name',
		'personal_phone',
		'personal_email',
		'work_email',
		'home_phone',
		'work_phone'
	];

	public function employee()
	{
		return $this->hasOne(Employee::class, 'id', 'employee_id');
	}
}
