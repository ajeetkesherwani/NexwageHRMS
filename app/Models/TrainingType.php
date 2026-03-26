<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrainingType extends Model
{
	protected $fillable = [
		'type','company_id','status'
	];

    public function company()
	{
		return $this->belongsTo(Company::class);
	}
}
