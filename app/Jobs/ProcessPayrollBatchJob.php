<?php

namespace App\Jobs;

use App\Models\PayrollBatch;
use App\Models\Employee;
use App\Services\Payroll\PayrollService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessPayrollBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $batchId;
    protected $employeeIds;
    public $tries = 3;
    public $timeout = 600; // 10 minutes for large batches

    /**
     * Create a new job instance.
     */
    public function __construct($batchId, array $employeeIds = [])
    {
        $this->batchId = $batchId;
        $this->employeeIds = $employeeIds;
    }

    /**
     * Execute the job.
     */
    public function handle(PayrollService $payrollService): void
    {
        $batch = PayrollBatch::findOrFail($this->batchId);
        
        // Idempotency: Don't process if already processing or locked
        if (in_array($batch->status, ['processing', 'locked'])) {
             Log::warning("Batch ID: {$this->batchId} is already in state: {$batch->status}. Skipping duplicate process.");
             return;
        }

        \DB::transaction(function () use ($batch, $payrollService) {
            $batch->update(['status' => 'processing']);

            $toProcess = !empty($this->employeeIds) 
                ? Employee::whereIn('id', $this->employeeIds)->get() 
                : Employee::where('company_id', $batch->company_id)
                          ->where('is_active', true)
                          ->whereNull('deleted_at') // Final Audit-Proof: Ignore soft-deleted
                          ->get();

            foreach ($toProcess as $employee) {
                // Individual employee processing within local try-catch to allow partial batch progress if needed, 
                // but the overall transaction ensures batch total integrity.
                // Re-thinking: If it's a bulk run, transaction should roll back ALL if it fails to ensure batch consistency.
                $payrollService->processEmployee($batch, $employee->id);
            }

            $payrollService->updateBatchTotals($this->batchId);
            $batch->update(['status' => 'completed']);
        });
    }
}
