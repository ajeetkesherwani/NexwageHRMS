<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{

	protected $guarded = [];

	public $timestamps = false;

	protected $casts = [
		'is_leave_override' => 'boolean',
		'is_off_day' => 'boolean',
		'worked_on_leave' => 'boolean',
		'overtime_hours' => 'decimal:2',
	];

	public function employee()
	{
		return $this->belongsTo(Employee::class);
	}

	public function overtimeRequest()
	{
		return $this->hasOne(OvertimeRequest::class);
	}

	public function setAttendanceDateAttribute($value)
	{
		// Guard: if already Y-m-d format, store directly
		if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
			$this->attributes['attendance_date'] = $value;
		} else {
			try {
				$this->attributes['attendance_date'] = Carbon::createFromFormat(env('Date_Format'), $value)->format('Y-m-d');
			} catch (\Exception $e) {
				$this->attributes['attendance_date'] = Carbon::parse($value)->format('Y-m-d');
			}
		}
	}

	// public function getAttendanceDateAttribute($value)
	// {
	// 	return Carbon::parse($value)->format(env('Date_Format'));
	// }

	public function getAttendanceDateAttribute($value)
	{
		if (!$value)
			return null;

		$format = env('Date_Format') ?: 'Y-m-d';

		return Carbon::parse($value)->format($format);
	}

	/**
	 * Helper: label for attendance status badge
	 */
	public function getStatusLabelAttribute(): string
	{
		if ($this->worked_on_leave)
			return 'Worked on Leave';
		if ($this->is_off_day)
			return 'Off Day Worked';
		return ucfirst($this->attendance_status ?? 'Present');
	}
}
