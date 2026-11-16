<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplianceEvent extends Model
{
    protected $table = 'compliance_events';

    protected $guarded = ['id'];


    public function company() { return $this->belongsTo(Company::class, "company_id"); }
}
