<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaxType extends Model
{

	protected $fillable = [
		'name','rate','type','description','company_id'
	];

	public function company(){
		return $this->hasOne('App\Models\company','id','company_id');
	}

}
