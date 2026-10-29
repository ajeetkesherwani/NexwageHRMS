<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Company;
use App\Models\Employee;
use App\Models\FinancialYear;
use App\Models\PayrollBatch;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProcessBranchPayrollJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600;

    protected $companyId;
    protected $monthYearDb;
    protected $monthYearPreview;
    protected $targetDate;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($companyId, $monthYearDb, $monthYearPreview, $targetDate)
    {
        $this->companyId = $companyId;
        $this->monthYearDb = $monthYearDb;
        $this->monthYearPreview = $monthYearPreview;
        $this->targetDate = $targetDate;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $company = Company::find($this->companyId);
        if (!$company) {
            return;
        }

        // Check Idempotency: Does a batch already exist for this month?
        $existingBatch = PayrollBatch::where('company_id', $this->companyId)
            ->where('month_year', $this->monthYearDb)
            ->whereIn('status', ['draft', 'processing', 'locked']) // Assuming standard statuses
            ->first();

        if ($existingBatch) {
            Log::info("ProcessBranchPayrollJob: Batch already exists for Company {$this->companyId}, Month: {$this->monthYearDb}. Skipping.");
            return;
        }

        // Fetch Financial Year
        $fy = null;
        if ($company->financial_year_id) {
            $fy = FinancialYear::find($company->financial_year_id);
        } else {
            $fy = FinancialYear::where('start_date', '<=', $this->targetDate)
                ->where('end_date', '>=', $this->targetDate)
                ->first();
        }

        if (!$fy) {
            Log::error("ProcessBranchPayrollJob: No active financial year for company {$this->companyId}");
            return;
        }

        // Create the Payroll Batch
        $batch = PayrollBatch::create([
            'company_id' => $this->companyId,
            'financial_year_id' => $fy->id,
            'month_year' => $this->monthYearDb,
            'processing_date' => Carbon::now()->format('Y-m-d'),
            'status' => 'processing',
            'idempotency_key' => Str::uuid()->toString(),
        ]);

        // Chunk employees and dispatch calculation jobs
        Employee::where('company_id', $this->companyId)
            ->where('is_active', true)
            ->chunkById(100, function ($employees) use ($batch, $fy) {
                foreach ($employees as $employee) {
                    CalculateEmployeePayrollJob::dispatch(
                        $employee->id,
                        $this->companyId,
                        $batch->id,
                        $fy->id,
                        $this->monthYearDb,
                        $this->monthYearPreview
                    );
                }
            });
            
        // Note: The batch is left in 'processing' status. 
        // A finalizer job or an event could be dispatched here using Job Chaining if needed to mark it as 'draft' once all employee jobs complete.
        Log::info("ProcessBranchPayrollJob: Dispatched CalculateEmployeePayrollJob for all eligible employees in Company {$this->companyId}");
    }
}
