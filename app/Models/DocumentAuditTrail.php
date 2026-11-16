<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentAuditTrail extends Model
{
    protected $table = 'document_audit_trails';

    protected $guarded = ['id'];


    public function user() { return $this->belongsTo(User::class, "user_id"); }
}
