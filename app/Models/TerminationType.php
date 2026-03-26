<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TerminationType extends Model
{
	protected $fillable = [
		'company_id','termination_title','employee_id'
	];

    public function company()
	{
		return $this->belongsTo(Company::class);
	}

}
