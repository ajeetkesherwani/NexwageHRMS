<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CMS;
use App\Models\AppVersion;

class CmsAndAppVersionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // 1. Seed CMS Data (Single Row Only)
        CMS::updateOrCreate(
            ['id' => 1],
            [
                'privacy_policy' => '<p>This is the default Privacy Policy. Please update this content.</p>',
                'terms_condition' => '<p>These are the default Terms and Conditions. Please update this content.</p>',
                'about_us' => '<p>This is the default About Us section. Please update this content.</p>',
            ]
        );

        // 2. Seed Initial App Version
        AppVersion::firstOrCreate(
            ['version' => '1.0.0'],
            [
                'force_update' => false,
                'message' => 'Initial app release. Please keep your app updated for the best experience.',
            ]
        );
    }
}
