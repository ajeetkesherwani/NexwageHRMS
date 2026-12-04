<?php

namespace App\Console;

use App\Console\Commands\DocumentExpiryReminder;
use App\Models\EmployeeDocument;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
		Commands\DocumentExpiryReminder::class,
        Commands\OfficialDocumentExpiryReminder::class,
        Commands\EmployeeImmigrationExpiryReminder::class,
        Commands\AuditAttendanceLeave::class,
        Commands\AutoPunchOut::class,

	];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
		$schedule->command('document:expiry')->everyMinute();
        $schedule->command('officialDocument:expiry')->everyMinute();
        $schedule->command('employeeImmigration:expiry')->everyMinute();
        $schedule->command('payroll:process-scheduled')->everyMinute();
        $schedule->command('hrms:auto-punch-out')->everyMinute()->withoutOverlapping();
        $schedule->command('hrms:audit-attendance-leave --auto-close-missed')->dailyAt('00:05');
        // Process the previous completed day after the attendance audit so employees
        // with no punch-in receive an absent record and the configured policy action.
        $schedule->command('hrms:mark-missed-absent')->dailyAt('00:10');

        // Expiry / renewal / probation / compliance due reminders (in-app)
        $schedule->command('hrms:expiry-renewal-reminders')->dailyAt('09:00');

        // Production Hardening: Daily Backups
        $schedule->call(function () {
            (new \App\Services\BackupService())->createDatabaseBackup();
        })->dailyAt('02:00');

        // Cleanup failed jobs older than 7 days
        $schedule->command('queue:prune-failed --hours=168')->daily();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
