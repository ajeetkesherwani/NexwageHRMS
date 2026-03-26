<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AwardType extends Model
{
	protected $fillable = [
        'company_id','award_name'
	];

    public function company()
	{
		return $this->hasOne(Company::class, 'id', 'company_id');
	}
}
