<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TravelType extends Model
{
	protected $fillable = [
		'arrangement_type','company_id'
	];

	public function company(){
		return $this->hasOne('App\Models\Company','id','company_id');
	}
}
