<?php

namespace App\Http\Controllers\API\System;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Services\FailedJobService;
use Illuminate\Http\Request;

class HealthCheckController extends Controller
{
    protected $failedJobService;

    public function __construct(FailedJobService $failedJobService)
    {
        $this->failedJobService = $failedJobService;
    }

    /**
     * Check System Health (Protected by Token)
     */
    public function check(Request $request)
    {
        // Simple security hardening for Health API
        $token = $request->header('X-Health-Token');
        if ($token !== env('HEALTH_CHECK_TOKEN', 'internal-secret')) {
            return response()->json(['status' => 'Unauthorized'], 401);
        }

        $health = [
            'status' => 'OK',
            'timestamp' => now()->toIso8601String(),
            'database' => $this->checkDatabase(),
            'storage' => $this->checkStorage(),
            'queue' => $this->failedJobService->getQueueMetrics(),
            'environment' => $this->checkEnvSafety()
        ];

        // System Failure conditions
        if ($health['database'] !== 'OK' || $health['storage'] !== 'OK') {
            $health['status'] = 'Critical';
        } elseif ($health['queue']['failed_jobs'] > 10) {
            $health['status'] = 'Warning';
        }

        return response()->json($health);
    }

    private function checkDatabase()
    {
        try {
            DB::connection()->getPdo();
            return 'OK';
        } catch (\Exception $e) {
            return 'Error: ' . $e->getMessage();
        }
    }

    private function checkStorage()
    {
        try {
            Storage::disk('local')->put('private/healthcheck.txt', 'test');
            Storage::disk('local')->delete('private/healthcheck.txt');
            return 'OK';
        } catch (\Exception $e) {
            return 'Error: ' . $e->getMessage();
        }
    }

    private function checkEnvSafety()
    {
        // Hardening rule: Production + APP_DEBUG must be FALSE
        if (app()->environment('production') && config('app.debug')) {
            return 'UNSAFE: APP_DEBUG enabled in production!';
        }
        return 'Secure';
    }
}
