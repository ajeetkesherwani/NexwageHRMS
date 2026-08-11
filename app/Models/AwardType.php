<?php

namespace App\Models;
use App\Models\Company as Company;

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
