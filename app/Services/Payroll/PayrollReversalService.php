<?php

namespace App\Services\Payroll;

use App\Models\PayrollBatch;
use App\Models\AuditLog;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PayrollReversalService
{
    /**
     * Reverse a locked payroll batch
     */
    public function reverseBatch($batchId)
    {
        $batch = PayrollBatch::findOrFail($batchId);

        // Security check: Only if locked and not paid/reversed
        if ($batch->status !== 'completed' && $batch->status !== 'locked') {
            throw new \Exception("Only locked or completed batches can be reversed.");
        }

        if ($batch->reversed_at) {
            throw new \Exception("Batch is already reversed.");
        }

        return DB::transaction(function() use ($batch) {
            $oldData = $batch->toArray();
            
            $batch->update([
                'status' => 'draft', // Unlock it to draft
                'reversed_at' => now(),
                'reversed_by' => Auth::id()
            ]);

            // Audit
            AuditService::log('Payroll', 'Batch Reversed', $batch->id, $oldData, $batch->toArray());

            return $batch;
        });
    }
}
