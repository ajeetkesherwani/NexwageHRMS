<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Policy extends Model
{
	protected $fillable = [
		'title','description','attachment','company_id','createdById','added_by'
	];

	public function company(){
		return $this->hasOne('App\Models\Company','id','company_id');
	}

	public function getCreatedAtAttribute($value)
	{
		return Carbon::parse($value)->format(env('Date_Format'));
	}
}
