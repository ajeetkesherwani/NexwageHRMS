<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_perquisite_definitions')) {
            Schema::create('company_perquisite_definitions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->string('code', 50);
                $table->string('name');
                $table->string('category', 50)->default('other');
                $table->string('valuation_method', 30)->default('fixed');
                $table->decimal('fixed_amount', 14, 2)->nullable();
                $table->string('percentage_base', 20)->nullable();
                $table->decimal('percentage_value', 8, 2)->nullable();
                $table->boolean('taxable_new_regime')->default(true);
                $table->boolean('taxable_old_regime')->default(true);
                $table->boolean('show_on_payslip')->default(true);
                $table->string('payslip_label')->nullable();
                $table->boolean('is_active')->default(true);
                $table->date('effective_from')->nullable();
                $table->date('effective_to')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
                $table->unique(['company_id', 'code'], 'company_perquisite_code_unique');
            });
        }

        if (! Schema::hasTable('designation_salary_component_defaults')) {
            Schema::create('designation_salary_component_defaults', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->unsignedBigInteger('designation_id');
                $table->unsignedBigInteger('salary_component_id');
                $table->decimal('default_amount', 14, 2)->default(0);
                $table->timestamps();

                $table->foreign('company_id', 'desig_sal_def_company_fk')->references('id')->on('companies')->onDelete('cascade');
                $table->foreign('designation_id', 'desig_sal_def_desig_fk')->references('id')->on('designations')->onDelete('cascade');
                $table->foreign('salary_component_id', 'desig_sal_def_comp_fk')->references('id')->on('salary_components')->onDelete('cascade');
                $table->unique(
                    ['company_id', 'designation_id', 'salary_component_id'],
                    'designation_component_default_unique'
                );
            });
        }

        if (Schema::hasTable('employee_salary_structures')) {
            Schema::table('employee_salary_structures', function (Blueprint $table) {
                if (! Schema::hasColumn('employee_salary_structures', 'salary_structure_id')) {
                    $table->unsignedBigInteger('salary_structure_id')->nullable()->after('employee_id');
                    $table->foreign('salary_structure_id')->references('id')->on('salary_structures')->nullOnDelete();
                }
                if (! Schema::hasColumn('employee_salary_structures', 'designation_max_amount')) {
                    $table->decimal('designation_max_amount', 14, 2)->nullable()->after('amount');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('employee_salary_structures')) {
            Schema::table('employee_salary_structures', function (Blueprint $table) {
                if (Schema::hasColumn('employee_salary_structures', 'salary_structure_id')) {
                    $table->dropForeign(['salary_structure_id']);
                    $table->dropColumn('salary_structure_id');
                }
                if (Schema::hasColumn('employee_salary_structures', 'designation_max_amount')) {
                    $table->dropColumn('designation_max_amount');
                }
            });
        }

        Schema::dropIfExists('designation_salary_component_defaults');
        Schema::dropIfExists('company_perquisite_definitions');
    }
};
