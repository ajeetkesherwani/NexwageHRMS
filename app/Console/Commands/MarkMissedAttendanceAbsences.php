<?php

namespace App\Console\Commands;

use App\Services\AttendanceDayStatusService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class MarkMissedAttendanceAbsences extends Command
{
    protected $signature = 'hrms:mark-missed-absent
                            {--date= : Date to process (Y-m-d), defaults to yesterday in app timezone}
                            {--company= : Optional company/branch id filter}';

    protected $description = 'Mark absent for working days with no clock-in (runs after shift day ends).';

    public function handle(AttendanceDayStatusService $service): int
    {
        $tz = config('app.timezone', 'Asia/Kolkata');

        $date = $this->option('date')
            ? Carbon::parse($this->option('date'), $tz)->format('Y-m-d')
            : Carbon::yesterday($tz)->format('Y-m-d');

        $companyId = $this->option('company') ? (int) $this->option('company') : null;

        $this->info("Marking missed absences for {$date} (timezone: {$tz})...");

        $result = $service->markMissedAbsencesForDate($date, $companyId);

        $this->info("Done. Marked: {$result['marked']}, skipped: {$result['skipped']}.");

        return Command::SUCCESS;
    }
}
