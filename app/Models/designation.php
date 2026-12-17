<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class designation extends Model
{
	protected $fillable = [
		'designation_name',
		'company_id',
		'createdById',
		'department_id',
		'is_active',
		'user_id'
	];

	public function company()
	{
		return $this->hasOne('App\Models\Company', 'id', 'company_id');
	}

	public function department()
	{
		return $this->hasOne('App\Models\department', 'id', 'department_id');
	}

	public function employees()
	{
		return $this->hasMany(Employee::class);
	}
}
