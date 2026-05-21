<?php

use App\Models\AttendancePolicy;
use App\Models\company;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_policies', function (Blueprint $table) {
            if (! Schema::hasColumn('attendance_policies', 'half_day_deduction_days')) {
                $table->decimal('half_day_deduction_days', 5, 2)->default(0.5)->after('absent_after_minutes');
            }
            if (! Schema::hasColumn('attendance_policies', 'absent_deduction_days')) {
                $table->decimal('absent_deduction_days', 5, 2)->default(1)->after('half_day_deduction_days');
            }
        });

        // branch_id should store companies.id (not users.id)
        Schema::table('attendance_policies', function (Blueprint $table) {
            try {
                $table->dropForeign(['branch_id']);
            } catch (\Throwable $e) {
                // FK name may differ
            }
        });

        AttendancePolicy::whereNotNull('branch_id')->each(function (AttendancePolicy $policy) {
            $company = company::where('user_id', $policy->branch_id)->first()
                ?? company::find($policy->branch_id);
            if ($company) {
                $policy->branch_id = $company->id;
                $policy->saveQuietly();
            }
        });

        Schema::table('attendance_policies', function (Blueprint $table) {
            $table->foreign('branch_id')
                ->references('id')
                ->on('companies')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('attendance_policies', function (Blueprint $table) {
            try {
                $table->dropForeign(['branch_id']);
            } catch (\Throwable $e) {
            }
        });

        Schema::table('attendance_policies', function (Blueprint $table) {
            if (Schema::hasColumn('attendance_policies', 'half_day_deduction_days')) {
                $table->dropColumn('half_day_deduction_days');
            }
            if (Schema::hasColumn('attendance_policies', 'absent_deduction_days')) {
                $table->dropColumn('absent_deduction_days');
            }
        });
    }
};
