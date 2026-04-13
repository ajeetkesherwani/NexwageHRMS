<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Payroll Batch Enhancements (Snapshots & Payouts)
        Schema::table('payroll_batches', function (Blueprint $table) {
            if (!Schema::hasColumn('payroll_batches', 'snapshot_data')) {
                $table->json('snapshot_data')->nullable()->after('rules_snapshot');
            }
            if (!Schema::hasColumn('payroll_batches', 'payout_status')) {
                $table->string('payout_status')->default('pending')->after('status');
            }
            if (!Schema::hasColumn('payroll_batches', 'payout_reference_id')) {
                $table->string('payout_reference_id')->nullable()->after('payout_status');
            }
            if (!Schema::hasColumn('payroll_batches', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // 2. Salary Revisions
        if (!Schema::hasTable('salary_revisions')) {
            Schema::create('salary_revisions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->unsignedBigInteger('employee_id');
                $table->decimal('old_salary', 15, 2);
                $table->decimal('new_salary', 15, 2);
                $table->date('effective_date');
                $table->text('reason')->nullable();
                $table->timestamps();

                $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
                $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            });
        }

        // 3. Employee Documents (Only add if missing)
        if (!Schema::hasTable('employee_documents')) {
            Schema::create('employee_documents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->unsignedBigInteger('employee_id');
                $table->string('type');
                $table->string('file_path');
                $table->string('file_name');
                $table->timestamps();

                $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
                $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            });
        }

        // 4. Email Templates
        if (!Schema::hasTable('email_templates')) {
            Schema::create('email_templates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->string('template_type');
                $table->string('subject');
                $table->text('body');
                $table->timestamps();

                $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            });
        }

        // 5. SaaS Billing & Subscriptions
        if (!Schema::hasTable('subscription_plans')) {
            Schema::create('subscription_plans', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->decimal('price', 10, 2);
                $table->string('interval');
                $table->json('features')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('company_subscriptions')) {
            Schema::create('company_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->unsignedBigInteger('plan_id');
                $table->date('starts_at');
                $table->date('ends_at');
                $table->string('status'); 
                $table->timestamps();

                $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
                $table->foreign('plan_id')->references('id')->on('subscription_plans')->onDelete('cascade');
            });
        }

        // 6. Soft Deletes
        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        Schema::table('final_settlements', function (Blueprint $table) {
            if (!Schema::hasColumn('final_settlements', 'deleted_at')) {
                $table->softDeletes();
            }
        });
    }

    public function down(): void {}
};
