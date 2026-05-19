<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('salary_components')) {
            Schema::table('salary_components', function (Blueprint $table) {
                if (! Schema::hasColumn('salary_components', 'category')) {
                    $table->string('category', 50)->default('other')->after('type');
                }
                if (! Schema::hasColumn('salary_components', 'description')) {
                    $table->string('description', 500)->nullable()->after('name');
                }
                if (! Schema::hasColumn('salary_components', 'calculation_base')) {
                    $table->string('calculation_base', 50)->nullable()->after('calculation_type');
                }
                if (! Schema::hasColumn('salary_components', 'is_pf_applicable')) {
                    $table->boolean('is_pf_applicable')->default(false)->after('is_taxable');
                }
                if (! Schema::hasColumn('salary_components', 'is_esic_applicable')) {
                    $table->boolean('is_esic_applicable')->default(false)->after('is_pf_applicable');
                }
                if (! Schema::hasColumn('salary_components', 'is_pt_applicable')) {
                    $table->boolean('is_pt_applicable')->default(false)->after('is_esic_applicable');
                }
                if (! Schema::hasColumn('salary_components', 'is_part_of_ctc')) {
                    $table->boolean('is_part_of_ctc')->default(true)->after('is_pt_applicable');
                }
                if (! Schema::hasColumn('salary_components', 'show_on_payslip')) {
                    $table->boolean('show_on_payslip')->default(true)->after('is_part_of_ctc');
                }
                if (! Schema::hasColumn('salary_components', 'payslip_order')) {
                    $table->unsignedSmallInteger('payslip_order')->default(0)->after('show_on_payslip');
                }
                if (! Schema::hasColumn('salary_components', 'deleted_at')) {
                    $table->softDeletes();
                }
            });

            try {
                Schema::table('salary_components', function (Blueprint $table) {
                    $table->dropUnique('salary_components_code_unique');
                });
            } catch (\Throwable $e) {
                // Index may already be replaced.
            }

            try {
                Schema::table('salary_components', function (Blueprint $table) {
                    $table->unique(['company_id', 'code'], 'salary_components_company_id_code_unique');
                });
            } catch (\Throwable $e) {
                // Composite unique may already exist.
            }
        }

        if (! Schema::hasTable('salary_structures')) {
            Schema::create('salary_structures', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->string('name');
                $table->string('description', 500)->nullable();
                $table->decimal('min_ctc', 14, 2)->nullable();
                $table->decimal('max_ctc', 14, 2)->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('is_default')->default(false);
                $table->date('effective_from')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
                $table->index(['company_id', 'is_active']);
            });
        }

        if (! Schema::hasTable('salary_structure_components')) {
            Schema::create('salary_structure_components', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('salary_structure_id');
                $table->unsignedBigInteger('salary_component_id');
                $table->decimal('override_value', 14, 4)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_mandatory')->default(true);
                $table->timestamps();

                $table->foreign('salary_structure_id')->references('id')->on('salary_structures')->onDelete('cascade');
                $table->foreign('salary_component_id')->references('id')->on('salary_components')->onDelete('cascade');
                $table->unique(['salary_structure_id', 'salary_component_id'], 'structure_component_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_structure_components');
        Schema::dropIfExists('salary_structures');

        if (Schema::hasTable('salary_components')) {
            Schema::table('salary_components', function (Blueprint $table) {
                try {
                    $table->dropUnique('salary_components_company_id_code_unique');
                } catch (\Throwable $e) {
                }

                $columns = [
                    'category', 'description', 'calculation_base',
                    'is_pf_applicable', 'is_esic_applicable', 'is_pt_applicable',
                    'is_part_of_ctc', 'show_on_payslip', 'payslip_order', 'deleted_at',
                ];

                foreach ($columns as $column) {
                    if (Schema::hasColumn('salary_components', $column)) {
                        if ($column === 'deleted_at') {
                            $table->dropSoftDeletes();
                        } else {
                            $table->dropColumn($column);
                        }
                    }
                }
            });

            Schema::table('salary_components', function (Blueprint $table) {
                $table->unique('code', 'salary_components_code_unique');
            });
        }
    }

};
