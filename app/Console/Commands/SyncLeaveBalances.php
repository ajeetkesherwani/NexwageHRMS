<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\LeaveType;
use App\Services\LeaveBalanceService;
use Illuminate\Console\Command;

class SyncLeaveBalances extends Command
{
    protected $signature = 'hrms:sync-leave-balances';

    protected $description = 'Credit monthly/quarterly/accrual leaves and apply carry forward for all active employees.';

    public function handle(LeaveBalanceService $balanceService): int
    {
        $count = 0;

        LeaveType::query()->each(function (LeaveType $leaveType) use ($balanceService, &$count) {
            $employees = Employee::query()->where('is_active', 1);
            if ($leaveType->company_id) {
                $employees->where('company_id', $leaveType->company_id);
            }

            $employees->chunkById(100, function ($chunk) use ($leaveType, $balanceService, &$count) {
                foreach ($chunk as $employee) {
                    $balanceService->refresh($leaveType, $employee);
                    $count++;
                }
            });
        });

        $this->info("Leave balances refreshed: {$count}");

        return self::SUCCESS;
    }
}
