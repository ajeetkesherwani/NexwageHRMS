<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfferLetter extends Model
{
    protected $table = 'offer_letters';

    protected $guarded = ['id'];


    public function designation() { return $this->belongsTo(designation::class, "designation_id"); }
    public function department() { return $this->belongsTo(department::class, "department_id"); }
    public function company() { return $this->belongsTo(Company::class, "company_id"); }
}
