<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class department extends Model
{
    use HasFactory;

	protected $fillable = [
		'user_id','department_name', 'company_id','createdById','department_head','is_active',
	];

	public function rootCompany(){
		return $this->hasOne('App\Models\user','id','user_id');
	}

	public function company(){
		return $this->hasOne('App\Models\Company','id','company_id');
	}

	public function DepartmentHead(){
		return $this->hasOne('App\Models\Employee','id','department_head');
	}


    public function employees(){
		return $this->hasMany(Employee::class,'company_id')->orderBy("id", "ASC");
	}


}
