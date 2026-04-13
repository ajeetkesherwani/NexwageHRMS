<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FailedJobService
{
    /**
     * Get recent failed jobs with failure context
     */
    public function getFailedJobs()
    {
        return DB::table('failed_jobs')->latest()->get();
    }

    /**
     * Retry a failed job with logging
     */
    public function retryJob($uuid)
    {
        try {
            $job = DB::table('failed_jobs')->where('uuid', $uuid)->first();
            
            if (!$job) return false;

            Log::channel('queue')->info("Retrying job uuid: " . $uuid);

            \Artisan::call('queue:retry', ['id' => $uuid]);

            return true;
        } catch (\Exception $e) {
            Log::channel('queue')->error("Manual Retry Failed for " . $uuid . ": " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get queue health metrics
     */
    public function getQueueMetrics()
    {
        return [
            'pending_jobs' => DB::table('jobs')->count(),
            'failed_jobs' => DB::table('failed_jobs')->count(),
            'last_failure' => DB::table('failed_jobs')->max('failed_at')
        ];
    }
}
