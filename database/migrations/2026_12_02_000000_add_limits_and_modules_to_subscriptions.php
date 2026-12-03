<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            if (!Schema::hasColumn('subscription_plans', 'employee_limit')) {
                $table->unsignedInteger('employee_limit')->nullable()->after('interval');
            }
            if (!Schema::hasColumn('subscription_plans', 'modules')) {
                $table->json('modules')->nullable()->after('employee_limit');
            }
        });

        Schema::table('company_subscriptions', function (Blueprint $table) {
            if (!Schema::hasColumn('company_subscriptions', 'custom_employee_limit')) {
                $table->unsignedInteger('custom_employee_limit')->nullable()->after('status');
            }
            if (!Schema::hasColumn('company_subscriptions', 'custom_modules')) {
                $table->json('custom_modules')->nullable()->after('custom_employee_limit');
            }
        });
    }

    public function down(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn(['employee_limit', 'modules']);
        });
        Schema::table('company_subscriptions', function (Blueprint $table) {
            $table->dropColumn(['custom_employee_limit', 'custom_modules']);
        });
    }
};
