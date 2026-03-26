<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Role_User extends Model
{
    //
	protected $table = 'role_users';

	public function headCompany()
	{
		return $this->belongsTo('App\Models\User','user_id');
	}

	public function company()
	{
		return $this->belongsTo('App\Models\Company','company_id');
	}

	public function users()
	{
		return $this->hasMany('App\Models\User','role_users_id');
	}

	public function getCreatedAtAttribute($value)
	{
		return Carbon::parse($value)->format(env('Date_Format'));
	}
}
