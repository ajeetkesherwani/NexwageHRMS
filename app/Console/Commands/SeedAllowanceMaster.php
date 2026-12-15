<?php

namespace App\Console\Commands;

use App\Models\Company;
use Database\Seeders\AllowanceMasterSeeder;
use Illuminate\Console\Command;

class SeedAllowanceMaster extends Command
{
    protected $signature = 'allowance:seed {company_id? : Optional company/branch ID to seed}';

    protected $description = 'Seed common allowance master components for a specific company_id or all active companies';

    public function handle(): int
    {
        $companyId = $this->argument('company_id');

        if ($companyId !== null) {
            $company = Company::find((int) $companyId);
            if (!$company) {
                $this->error("Company ID {$companyId} not found.");
                return self::FAILURE;
            }
            AllowanceMasterSeeder::seedForCompany((int) $companyId);
            $this->info("Seeded allowance master for company ID {$companyId} ({$company->company_name}).");
            return self::SUCCESS;
        }

        $companies = Company::where('is_active', 1)->get(['id', 'company_name']);
        foreach ($companies as $company) {
            AllowanceMasterSeeder::seedForCompany((int) $company->id);
            $this->info("Seeded allowance master for company ID {$company->id} ({$company->company_name}).");
        }

        return self::SUCCESS;
    }
}
