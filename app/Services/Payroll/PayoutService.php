<?php

namespace App\Services\Payroll;

use App\Models\PayrollBatch;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class PayoutService
{
    /**
     * Mark Batch as Payout Processing
     */
    public function initiatePayout($batchId)
    {
        $batch = PayrollBatch::findOrFail($batchId);
        
        return DB::transaction(function() use ($batch) {
            $batch->update([
                'payout_status' => 'processing',
                'payout_reference_id' => 'PAY-' . strtoupper(bin2hex(random_bytes(4)))
            ]);

            AuditService::log('Payroll', 'Payout Initiated', $batch->id, null, $batch->toArray());
            
            return $batch;
        });
    }

    /**
     * Mark Batch as Paid
     */
    public function completePayout($batchId)
    {
        $batch = PayrollBatch::findOrFail($batchId);
        
        return DB::transaction(function() use ($batch) {
            $batch->update(['payout_status' => 'paid']);
            AuditService::log('Payroll', 'Payout Completed', $batch->id, null, $batch->toArray());
            return $batch;
        });
    }
}
