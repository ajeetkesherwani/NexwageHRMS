<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ManagedDocumentVersion extends Model
{
    protected $table = 'managed_document_versions';

    protected $guarded = ['id'];


    public function uploader() { return $this->belongsTo(User::class, "uploaded_by"); }
}
