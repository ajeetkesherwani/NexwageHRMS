<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LeaveTypeSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('leave_types')->insert([

            [
                'leave_name' => 'Casual Leave',
                'leave_type' => 'Casual',
                'allocated_day' => 12,
                'company_id' => 7,  // Replace with your actual company id
                'leave_code' => 'CL',
                'max_per_month' => 2,
                'is_accrual_based' => 0,
                'accrual_per_month' => null,
                'carry_forward_allowed' => 0,
                'max_carry_forward' => null,
                'is_paid' => 1,
                'allow_exceed' => 1,
                'requires_approval' => 1,
                'allow_half_day' => 1,
                'max_consecutive_days' => 3,
                'applicable_gender' => 'all',
                'is_system_generated' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            [
                'leave_name' => 'Sick Leave',
                'leave_type' => 'Sick',
                'allocated_day' => 10,
                'company_id' => 7,
                'leave_code' => 'SL',
                'max_per_month' => 3,
                'is_accrual_based' => 0,
                'accrual_per_month' => null,
                'carry_forward_allowed' => 0,
                'max_carry_forward' => null,
                'is_paid' => 1,
                'allow_exceed' => 1,
                'requires_approval' => 1,
                'allow_half_day' => 1,
                'max_consecutive_days' => null,
                'applicable_gender' => 'all',
                'is_system_generated' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            [
                'leave_name' => 'Earned Leave',
                'leave_type' => 'Earned',
                'allocated_day' => 18,
                'company_id' => 7,
                'leave_code' => 'EL',
                'max_per_month' => null,
                'is_accrual_based' => 1,
                'accrual_per_month' => 1.5,
                'carry_forward_allowed' => 1,
                'max_carry_forward' => 30,
                'is_paid' => 1,
                'allow_exceed' => 0,
                'requires_approval' => 1,
                'allow_half_day' => 1,
                'max_consecutive_days' => null,
                'applicable_gender' => 'all',
                'is_system_generated' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            [
                'leave_name' => 'Leave Without Pay',
                'leave_type' => 'Unpaid',
                'allocated_day' => 0,
                'company_id' => 7,
                'leave_code' => 'LWP',
                'max_per_month' => null,
                'is_accrual_based' => 0,
                'accrual_per_month' => null,
                'carry_forward_allowed' => 0,
                'max_carry_forward' => null,
                'is_paid' => 0,
                'allow_exceed' => 0,
                'requires_approval' => 1,
                'allow_half_day' => 1,
                'max_consecutive_days' => null,
                'applicable_gender' => 'all',
                'is_system_generated' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],

        ]);
    }
}