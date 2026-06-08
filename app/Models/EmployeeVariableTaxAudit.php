<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeVariableTaxAudit extends Model
{
    use HasFactory;

    protected $table = 'employee_variable_tax_audits';
    protected $guarded = [];
}
