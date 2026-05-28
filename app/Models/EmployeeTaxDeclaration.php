<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeTaxDeclaration extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'income_type',
        'income_subtype',
        'description',
        'declared_amount',
        'approved_amount',
        'document_path',
        'status',
        'hr_remark'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
