<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShiftWeekday extends Model
{
    protected $table = 'shift_weekdays';

    protected $fillable = [
        'shift_id',
        'day_of_week',
        'in_time',
        'out_time',
        'is_off',
    ];

    protected $casts = [
        'is_off' => 'boolean',
    ];

    protected $appends = [
        'office_shift_id',
    ];

    public function shift(): BelongsTo
    {
        return $this->belongsTo(OfficeShift::class, 'shift_id');
    }

    public function getOfficeShiftIdAttribute(): ?int
    {
        return $this->attributes['shift_id'] ?? null;
    }

    public function setOfficeShiftIdAttribute($value): void
    {
        $this->attributes['shift_id'] = $value;
    }
}
