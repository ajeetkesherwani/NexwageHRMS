<?php

namespace App\Console\Commands;

use App\Models\Company;
use Database\Seeders\PerquisiteMasterSeeder;
use Illuminate\Console\Command;

class SeedPerquisiteMaster extends Command
{
    protected $signature = 'perquisite:seed {company_id? : Optional company/branch ID to seed}';

    protected $description = 'Seed common perquisite master definitions for a specific company_id or all active companies';

    public function handle(): int
    {
        $companyId = $this->argument('company_id');

        if ($companyId !== null) {
            $company = Company::find((int) $companyId);
            if (!$company) {
                $this->error("Company ID {$companyId} not found.");
                return self::FAILURE;
            }
            PerquisiteMasterSeeder::seedForCompany((int) $companyId);
            $this->info("Seeded perquisite master for company ID {$companyId} ({$company->company_name}).");
            return self::SUCCESS;
        }

        $companies = Company::where('is_active', 1)->get(['id', 'company_name']);
        foreach ($companies as $company) {
            PerquisiteMasterSeeder::seedForCompany((int) $company->id);
            $this->info("Seeded perquisite master for company ID {$company->id} ({$company->company_name}).");
        }

        return self::SUCCESS;
    }
}
