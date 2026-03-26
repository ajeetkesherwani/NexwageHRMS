<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class status extends Model
{
	protected $fillable = [
		'company_id','status_title','employee_id'
	];

    public function company()
	{
		return $this->belongsTo(Company::class);
	}
}
