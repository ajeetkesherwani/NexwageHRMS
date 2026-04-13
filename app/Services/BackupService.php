<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use App\Models\BackupLog;
use Carbon\Carbon;

class BackupService
{
    /**
     * Create a database snapshot with verification and logging
     */
    public function createDatabaseBackup()
    {
        $fileName = 'backup_' . now()->format('Y_m_d_H_i_s') . '.sql';
        $filePath = 'private/backups/' . $fileName; // Moving to private as per security requirement

        try {
            // Placeholder: In real production, use mysqldump - mysqldump ... > $absPath
            Storage::disk('local')->put($filePath, "-- SQL Backup Placeholder --\n-- Date: " . now() . "\n");

            // 1. Verification
            if (Storage::disk('local')->exists($filePath)) {
                $size = Storage::disk('local')->size($filePath);
                
                BackupLog::create([
                    'file_path' => $filePath,
                    'size' => $size,
                    'status' => 'success'
                ]);

                // 2. Cleanup old backups (> 7 days)
                $this->cleanupOldBackups();

                return true;
            } else {
                 throw new \Exception("Backup file not found after generation.");
            }

        } catch (\Exception $e) {
            BackupLog::create([
                'file_path' => $filePath,
                'status' => 'failed',
                'error_message' => $e->getMessage()
            ]);
            
            \Log::channel('security')->error("Backup Failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Auto-delete backups older than 7 days
     */
    protected function cleanupOldBackups()
    {
        $oldBackups = BackupLog::where('created_at', '<', Carbon::now()->subDays(7))
            ->where('status', 'success')
            ->get();

        foreach ($oldBackups as $backup) {
            Storage::disk('local')->delete($backup->file_path);
            $backup->delete();
        }
    }

    /**
     * Store Payroll Batch Snapshot
     */
    public function snapshotPayrollBatch($batchId)
    {
        $batch = \App\Models\PayrollBatch::with('items')->findOrFail($batchId);
        
        $snapshot = [
            'batch' => $batch->toArray(),
            'items' => $batch->items->toArray()
        ];

        $batch->update(['snapshot_data' => $snapshot]);

        return true;
    }
}
