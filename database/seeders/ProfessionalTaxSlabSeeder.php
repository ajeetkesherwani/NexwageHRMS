<?php

namespace Database\Seeders;

use App\Models\ProfessionalTaxSlab;
use Illuminate\Database\Seeder;

/**
 * Seed standard monthly PT slabs for a company (India).
 * Usage: php artisan db:seed --class=ProfessionalTaxSlabSeeder
 * Or call ProfessionalTaxSlabSeeder::seedForCompany($companyId)
 */
class ProfessionalTaxSlabSeeder extends Seeder
{
    public function run(): void
    {
        // No default company in run(); use seedForCompany from tinker or provisioning.
    }

    public static function seedForCompany(int $companyId): void
    {
        $templates = [
            'Maharashtra' => [
                [0, 7500, 0],
                [7501, 10000, 175],
                [10001, null, 200],
            ],
            'Karnataka' => [
                [0, 15000, 0],
                [15001, null, 200],
            ],
            'West Bengal' => [
                [0, 10000, 0],
                [10001, 15000, 110],
                [15001, null, 130],
            ],
            'Tamil Nadu' => [
                [0, 21000, 0],
                [21001, 30000, 135],
                [30001, 45000, 315],
                [45001, null, 690],
            ],
            'Gujarat' => [
                [0, 5999, 0],
                [6000, 8999, 80],
                [9000, 11999, 150],
                [12000, null, 200],
            ],
        ];

        foreach ($templates as $state => $bands) {
            foreach ($bands as [$from, $to, $amount]) {
                ProfessionalTaxSlab::firstOrCreate(
                    [
                        'company_id' => $companyId,
                        'state' => $state,
                        'salary_from' => $from,
                    ],
                    [
                        'salary_to' => $to,
                        'tax_amount' => $amount,
                    ]
                );
            }
        }
    }
}
