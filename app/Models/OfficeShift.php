<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfficeShift extends Model
{
    public const DAY_LABELS = [
        0 => 'Sunday',
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
    ];

    protected $table = 'office_shifts';

    protected $fillable = [
        'name',
        'company_id',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    /**
     * Append legacy properties so older parts of the app can keep working
     * against the new normalized office shift schema.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'shift_name',
        'default_shift',
        'sunday_in',
        'sunday_out',
        'monday_in',
        'monday_out',
        'tuesday_in',
        'tuesday_out',
        'wednesday_in',
        'wednesday_out',
        'thursday_in',
        'thursday_out',
        'friday_in',
        'friday_out',
        'saturday_in',
        'saturday_out',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function weekdays(): HasMany
    {
        return $this->hasMany(ShiftWeekday::class, 'shift_id')->orderBy('day_of_week');
    }

    /**
     * Legacy relation alias used by existing controllers/views.
     */
    public function days(): HasMany
    {
        return $this->weekdays();
    }

    public function weekRules(): HasMany
    {
        return $this->hasMany(ShiftWeekRule::class, 'shift_id')
            ->orderBy('day_of_week')
            ->orderBy('week_of_month');
    }

    public static function orderedDays(): array
    {
        return collect(self::DAY_LABELS)
            ->map(fn (string $label, int $value) => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();
    }

    public static function dayLabel(int $dayOfWeek): string
    {
        return self::DAY_LABELS[$dayOfWeek] ?? 'Unknown';
    }

    public function daysByWeek()
    {
        $weekdays = $this->relationLoaded('weekdays') ? $this->weekdays : $this->weekdays()->get();

        return $weekdays->keyBy('day_of_week');
    }

    public function isOffOn(Carbon $date): bool
    {
        $weekday = $this->daysByWeek()->get($date->dayOfWeek);
        if (! $weekday || $weekday->is_off) {
            return true;
        }

        $weekOfMonth = (int) ceil($date->day / 7);
        $rules = $this->relationLoaded('weekRules') ? $this->weekRules : $this->weekRules()->get();

        return $rules->contains(function ($rule) use ($date, $weekOfMonth) {
            return (int) $rule->day_of_week === $date->dayOfWeek
                && (int) $rule->week_of_month === $weekOfMonth
                && (bool) $rule->is_off;
        });
    }

    public function formattedWeekdays()
    {
        $weekdays = $this->daysByWeek();

        return collect(self::orderedDays())->map(function (array $day) use ($weekdays) {
            $weekday = $weekdays->get($day['value']);

            return [
                'label' => $day['label'],
                'summary' => $weekday && ! $weekday->is_off
                    ? $this->formatTimeRange($weekday->in_time, $weekday->out_time)
                    : 'Off',
            ];
        });
    }

    public function formattedWeekRules()
    {
        $rules = $this->relationLoaded('weekRules') ? $this->weekRules : $this->weekRules()->get();

        return $rules
            ->where('is_off', true)
            ->groupBy('day_of_week')
            ->map(function ($group, $dayOfWeek) {
                $weeks = $group
                    ->sortBy('week_of_month')
                    ->pluck('week_of_month')
                    ->map(fn (int $week) => 'Week ' . $week)
                    ->implode(', ');

                return self::dayLabel((int) $dayOfWeek) . ': ' . $weeks;
            })
            ->values();
    }

    public function getShiftNameAttribute(): ?string
    {
        return $this->attributes['name'] ?? null;
    }

    public function setShiftNameAttribute(?string $value): void
    {
        $this->attributes['name'] = $value;
    }

    public function getDefaultShiftAttribute(): bool
    {
        return (bool) ($this->attributes['is_default'] ?? false);
    }

    public function setDefaultShiftAttribute($value): void
    {
        $this->attributes['is_default'] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public function getSundayInAttribute(): ?string
    {
        return $this->weekdayTimeValue(0, 'in_time');
    }

    public function getSundayOutAttribute(): ?string
    {
        return $this->weekdayTimeValue(0, 'out_time');
    }

    public function getMondayInAttribute(): ?string
    {
        return $this->weekdayTimeValue(1, 'in_time');
    }

    public function getMondayOutAttribute(): ?string
    {
        return $this->weekdayTimeValue(1, 'out_time');
    }

    public function getTuesdayInAttribute(): ?string
    {
        return $this->weekdayTimeValue(2, 'in_time');
    }

    public function getTuesdayOutAttribute(): ?string
    {
        return $this->weekdayTimeValue(2, 'out_time');
    }

    public function getWednesdayInAttribute(): ?string
    {
        return $this->weekdayTimeValue(3, 'in_time');
    }

    public function getWednesdayOutAttribute(): ?string
    {
        return $this->weekdayTimeValue(3, 'out_time');
    }

    public function getThursdayInAttribute(): ?string
    {
        return $this->weekdayTimeValue(4, 'in_time');
    }

    public function getThursdayOutAttribute(): ?string
    {
        return $this->weekdayTimeValue(4, 'out_time');
    }

    public function getFridayInAttribute(): ?string
    {
        return $this->weekdayTimeValue(5, 'in_time');
    }

    public function getFridayOutAttribute(): ?string
    {
        return $this->weekdayTimeValue(5, 'out_time');
    }

    public function getSaturdayInAttribute(): ?string
    {
        return $this->weekdayTimeValue(6, 'in_time');
    }

    public function getSaturdayOutAttribute(): ?string
    {
        return $this->weekdayTimeValue(6, 'out_time');
    }

    private function weekdayTimeValue(int $dayOfWeek, string $field): ?string
    {
        $weekday = $this->daysByWeek()->get($dayOfWeek);

        if (! $weekday || $weekday->is_off) {
            return null;
        }

        return $weekday->{$field};
    }

    private function formatTimeRange(?string $inTime, ?string $outTime): string
    {
        return trim($this->formatTime($inTime) . ' - ' . $this->formatTime($outTime));
    }

    private function formatTime(?string $value): string
    {
        if (blank($value)) {
            return '--';
        }

        foreach (['H:i:s', 'H:i'] as $format) {
            try {
                return Carbon::createFromFormat($format, $value)->format('h:i A');
            } catch (\Throwable $exception) {
            }
        }

        return $value;
    }
}
