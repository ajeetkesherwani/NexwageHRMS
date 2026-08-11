<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobCategory extends Model
{
    //
	protected $guarded=[];

	public $timestamps = false;

	public function company(){
		return $this->hasOne('App\Models\Company','id','company_id');
	}

}
