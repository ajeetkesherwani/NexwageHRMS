<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Company;
use App\Jobs\ProcessBranchPayrollJob;
use Carbon\Carbon;

class ProcessScheduledPayroll extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payroll:process-scheduled {--force : Force run the command bypassing schedule checks}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically dispatch background jobs to run payroll calculations for configured branches';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = Carbon::now();
        $isForce = $this->option('force');

        $companies = Company::whereNotNull('payroll_run_date')
            ->whereNotNull('payroll_run_time')
            ->where('is_active', true)
            ->where('payroll_enabled', true)
            ->get();

        $dispatchedCount = 0;

        foreach ($companies as $company) {
            try {
                $time = $company->payroll_run_time;
                $runTime = strlen($time) === 5
                    ? Carbon::createFromFormat('H:i', $time)
                    : Carbon::createFromFormat('H:i:s', $time);
            } catch (\Exception $e) {
                logger()->error("Invalid payroll_run_time for company {$company->id}: " . $e->getMessage());
                continue;
            }

            if (!$isForce) {
                // Check if current day matches the configured run date
                if ($now->format('d') !== str_pad($company->payroll_run_date, 2, '0', STR_PAD_LEFT)) {
                    continue;
                }

                // Check if the current time matches the run time (minute precision)
                // We assume this command runs everyMinute()
                if ($now->format('H:i') !== $runTime->format('H:i')) {
                    continue;
                }
            }

            // Target Month calculation
            $targetDate = $now->copy();
            if ($company->payroll_run_date_type === 'next_month') {
                $targetDate->subMonth();
            }
            
            $monthYearDb = $targetDate->format('Y-m'); // 2024-08
            $monthYearPreview = $targetDate->format('F-Y'); // August-2024

            if (!$isForce) {
                // Check if we already ran this today to prevent duplicate dispatches if cron runs twice in the same minute
                if ($company->last_payroll_run_at) {
                    $lastRun = Carbon::parse($company->last_payroll_run_at);
                    if ($lastRun->isSameDay($now)) {
                        continue;
                    }
                }
            }

            // Dispatch the central branch processing job to the queue
            ProcessBranchPayrollJob::dispatch($company->id, $monthYearDb, $monthYearPreview, $targetDate->format('Y-m-d'));
            
            // Mark as dispatched for today
            $company->update(['last_payroll_run_at' => $now]);
            
            $this->info("Dispatched payroll job for Company ID: {$company->id}, Month: {$monthYearPreview}");
            $dispatchedCount++;
        }

        $this->info("Automated scheduled payroll dispatch completed. Dispatched: {$dispatchedCount}");
    }
}
