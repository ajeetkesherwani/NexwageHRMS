<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShiftWeekRule extends Model
{
    protected $table = 'shift_week_rules';

    protected $fillable = [
        'shift_id',
        'day_of_week',
        'week_of_month',
        'is_off',
    ];

    protected $casts = [
        'is_off' => 'boolean',
    ];

    public function shift(): BelongsTo
    {
        return $this->belongsTo(OfficeShift::class, 'shift_id');
    }
}
