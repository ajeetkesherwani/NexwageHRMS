<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WarningType extends Model
{
	protected $table = 'warnings_type';
	protected $fillable = [
		'company_id','warning_title'
	];

    public function company()
	{
		return $this->belongsTo(Company::class);
	}
}
