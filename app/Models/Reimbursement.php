<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Reimbursement extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'category_id', 'start_date', 'end_date',
        'amount', 'description', 'receipt_file', 'status', 'approved_by', 'admin_remarks'
    ];

    public function company() { return $this->belongsTo(company::class); }
    public function employee() { return $this->belongsTo(Employee::class); }
    public function category() { return $this->belongsTo(ReimbursementCategory::class); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }

    public function setStartDateAttribute($value)
    {
        $date_format = config('app.date_format') ?: env('Date_Format', 'Y-m-d');
        if ($date_format && $value) {
            try {
                $this->attributes['start_date'] = Carbon::createFromFormat($date_format, $value)->format('Y-m-d');
            } catch (\Exception $e) {
                $this->attributes['start_date'] = Carbon::parse($value)->format('Y-m-d');
            }
        } else {
            $this->attributes['start_date'] = $value;
        }
    }

    public function getStartDateAttribute($value)
    {
        $date_format = config('app.date_format') ?: env('Date_Format', 'Y-m-d');
        return $value ? Carbon::parse($value)->format($date_format) : null;
    }

    public function setEndDateAttribute($value)
    {
        $date_format = config('app.date_format') ?: env('Date_Format', 'Y-m-d');
        if ($date_format && $value) {
            try {
                $this->attributes['end_date'] = Carbon::createFromFormat($date_format, $value)->format('Y-m-d');
            } catch (\Exception $e) {
                $this->attributes['end_date'] = Carbon::parse($value)->format('Y-m-d');
            }
        } else {
            $this->attributes['end_date'] = $value;
        }
    }

    public function getEndDateAttribute($value)
    {
        $date_format = config('app.date_format') ?: env('Date_Format', 'Y-m-d');
        return $value ? Carbon::parse($value)->format($date_format) : null;
    }
}
