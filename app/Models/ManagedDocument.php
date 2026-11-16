<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ManagedDocument extends Model
{
    use SoftDeletes;

    protected $table = 'managed_documents';

    protected $guarded = ['id'];

    public function versions() { return $this->hasMany(ManagedDocumentVersion::class, 'managed_document_id')->orderByDesc('version'); }
    public function trails() { return $this->hasMany(DocumentAuditTrail::class, 'managed_document_id')->latest(); }
    public function employee() { return $this->belongsTo(Employee::class, 'employee_id'); }
    public function company() { return $this->belongsTo(Company::class, 'company_id'); }
}
