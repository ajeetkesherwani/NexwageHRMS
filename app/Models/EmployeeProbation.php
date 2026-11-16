<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeProbation extends Model
{
    protected $table = 'employee_probations';

    protected $guarded = ['id'];


    public function employee() { return $this->belongsTo(Employee::class, "employee_id"); }

    public function effectiveEnd()
    {
        return $this->extended_till ?: $this->probation_end;
    }
}
