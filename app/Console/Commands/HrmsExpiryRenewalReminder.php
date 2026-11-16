<?php

namespace App\Console\Commands;

use App\Http\Controllers\Hrms\DocumentAssetController;
use App\Models\Company;
use App\Models\User;
use App\Notifications\HrmsReminderNotify;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * Daily in-app reminders for expiring documents, asset warranties, probation end dates
 * and statutory compliance due dates. Fires on 30/15/7/3/1/0 days before the date.
 */
class HrmsExpiryRenewalReminder extends Command
{
    protected $signature = 'hrms:expiry-renewal-reminders';

    protected $description = 'Send expiry, renewal, probation and compliance due reminders';

    private const MILESTONES = [30, 15, 7, 3, 1, 0];

    public function handle(): int
    {
        $companies = Company::where('is_active', 1)->get(['id', 'user_id', 'company_name']);
        $admins = User::where('role_users_id', 1)->get();
        $sent = 0;
        $globalDone = [];

        foreach ($companies as $company) {
            $items = DocumentAssetController::collectExpiring([(int) $company->id], 30)
                ->filter(fn ($i) => in_array((int) $i['days_left'], self::MILESTONES, true));
            if ($items->isEmpty()) {
                continue;
            }

            $recipients = $admins->merge(User::where('id', $company->user_id)->get());
            try {
                $recipients = $recipients->merge(
                    User::permission(['view-expiry-tracker', 'manage-compliance'])->where('company_id', $company->id)->get()
                );
            } catch (\Throwable $e) {
                // permission missing in this install - fall back to admins/owner
            }
            $recipients = $recipients->unique('id');

            foreach ($items as $i) {
                if ($i['company_id'] === null) {
                    // global compliance items: notify once, not once per branch
                    $key = $i['type'] . '|' . $i['title'] . '|' . $i['date'];
                    if (isset($globalDone[$key])) {
                        continue;
                    }
                    $globalDone[$key] = true;
                }
                $when = $i['days_left'] === 0 ? __('today') : __('in :d days', ['d' => $i['days_left']]);
                $msg = "[{$company->company_name}] {$i['type']}: {$i['title']}" . ($i['owner'] ? " ({$i['owner']})" : '') . " - " . __('due') . " {$when}";
                Notification::send($recipients, new HrmsReminderNotify($msg, $i['link'] ?? null));
                $sent++;
            }
        }

        $this->info("Reminders sent: {$sent}");

        return self::SUCCESS;
    }
}
