<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentType extends Model
{
	protected $fillable = [
		'company_id','document_type'
	];

    public function company()
	{
		return $this->belongsTo(Company::class);
	}
}