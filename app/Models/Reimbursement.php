<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Reimbursement extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'category_id', 'expense_date', 
        'amount', 'description', 'receipt_file', 'status', 'approved_by', 'admin_remarks'
    ];

    public function company() { return $this->belongsTo(company::class); }
    public function employee() { return $this->belongsTo(Employee::class); }
    public function category() { return $this->belongsTo(ReimbursementCategory::class); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }

    public function setExpenseDateAttribute($value)
    {
        $date_format = config('app.date_format') ?: env('Date_Format', 'Y-m-d');
        if ($date_format && $value) {
            try {
                $this->attributes['expense_date'] = Carbon::createFromFormat($date_format, $value)->format('Y-m-d');
            } catch (\Exception $e) {
                // fallback if format doesn't match
                $this->attributes['expense_date'] = Carbon::parse($value)->format('Y-m-d');
            }
        } else {
            $this->attributes['expense_date'] = $value;
        }
    }

    public function getExpenseDateAttribute($value)
    {
        $date_format = config('app.date_format') ?: env('Date_Format', 'Y-m-d');
        return $value ? Carbon::parse($value)->format($date_format) : null;
    }
}
