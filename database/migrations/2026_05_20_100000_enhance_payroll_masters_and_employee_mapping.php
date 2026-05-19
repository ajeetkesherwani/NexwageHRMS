<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('salary_components')) {
            Schema::table('salary_components', function (Blueprint $table) {
                if (! Schema::hasColumn('salary_components', 'payment_frequency')) {
                    $table->string('payment_frequency', 20)->default('monthly')->after('calculation_type');
                }
                if (! Schema::hasColumn('salary_components', 'unit_type')) {
                    $table->string('unit_type', 30)->default('none')->after('payment_frequency');
                }
                if (! Schema::hasColumn('salary_components', 'unit_rate')) {
                    $table->decimal('unit_rate', 14, 2)->nullable()->after('unit_type');
                }
                if (! Schema::hasColumn('salary_components', 'units_per_period')) {
                    $table->decimal('units_per_period', 10, 2)->nullable()->after('unit_rate');
                }
                if (! Schema::hasColumn('salary_components', 'exempt_limit')) {
                    $table->decimal('exempt_limit', 14, 2)->nullable()->after('units_per_period');
                }
            });

            DB::statement("ALTER TABLE salary_components MODIFY calculation_type VARCHAR(30) NOT NULL DEFAULT 'fixed'");
        }

        if (Schema::hasTable('company_perquisite_definitions')) {
            Schema::table('company_perquisite_definitions', function (Blueprint $table) {
                if (! Schema::hasColumn('company_perquisite_definitions', 'payment_frequency')) {
                    $table->string('payment_frequency', 20)->default('monthly')->after('valuation_method');
                }
                if (! Schema::hasColumn('company_perquisite_definitions', 'unit_type')) {
                    $table->string('unit_type', 30)->default('none')->after('payment_frequency');
                }
                if (! Schema::hasColumn('company_perquisite_definitions', 'unit_rate')) {
                    $table->decimal('unit_rate', 14, 2)->nullable()->after('unit_type');
                }
                if (! Schema::hasColumn('company_perquisite_definitions', 'units_per_period')) {
                    $table->decimal('units_per_period', 10, 2)->nullable()->after('unit_rate');
                }
                if (! Schema::hasColumn('company_perquisite_definitions', 'exempt_limit')) {
                    $table->decimal('exempt_limit', 14, 2)->nullable()->after('units_per_period');
                }
            });
        }

        if (! Schema::hasTable('employee_perquisite_assignments')) {
            Schema::create('employee_perquisite_assignments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->unsignedBigInteger('employee_id');
                $table->unsignedBigInteger('perquisite_definition_id');
                $table->decimal('assigned_amount', 14, 2)->default(0);
                $table->decimal('designation_max_amount', 14, 2)->nullable();
                $table->json('meta')->nullable();
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->boolean('is_active')->default(true);
                $table->string('status', 20)->default('approved');
                $table->timestamps();

                $table->foreign('company_id', 'emp_perq_company_fk')->references('id')->on('companies')->onDelete('cascade');
                $table->foreign('employee_id', 'emp_perq_employee_fk')->references('id')->on('employees')->onDelete('cascade');
                $table->foreign('perquisite_definition_id', 'emp_perq_def_fk')->references('id')->on('company_perquisite_definitions')->onDelete('cascade');
                $table->index(['employee_id', 'is_active']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_perquisite_assignments');

        if (Schema::hasTable('company_perquisite_definitions')) {
            Schema::table('company_perquisite_definitions', function (Blueprint $table) {
                foreach (['payment_frequency', 'unit_type', 'unit_rate', 'units_per_period', 'exempt_limit'] as $col) {
                    if (Schema::hasColumn('company_perquisite_definitions', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('salary_components')) {
            Schema::table('salary_components', function (Blueprint $table) {
                foreach (['payment_frequency', 'unit_type', 'unit_rate', 'units_per_period', 'exempt_limit'] as $col) {
                    if (Schema::hasColumn('salary_components', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
