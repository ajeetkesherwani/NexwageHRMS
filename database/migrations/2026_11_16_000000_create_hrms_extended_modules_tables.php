<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Onboarding, Performance (reviews / appraisal workflow / increments), Document & Asset,
 * Compliance and Admin-configuration modules.
 *
 * Additive only: creates new tables, never alters existing ones.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------------- Document & Asset ----------------
        $this->create('document_templates', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->string('name');
            $t->string('category', 50)->default('other'); // offer_letter, nda, appointment, confirmation, experience, relieving, other
            $t->string('subject')->nullable();
            $t->longText('body');
            $t->boolean('is_active')->default(true);
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        $this->create('asset_assignments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->unsignedBigInteger('asset_id')->index();
            $t->unsignedBigInteger('employee_id')->index();
            $t->date('assigned_date');
            $t->date('expected_return_date')->nullable();
            $t->date('returned_date')->nullable();
            $t->string('condition_on_assign', 100)->nullable();
            $t->string('condition_on_return', 100)->nullable();
            $t->string('status', 20)->default('assigned'); // assigned, returned, lost, damaged
            $t->text('remarks')->nullable();
            $t->unsignedBigInteger('assigned_by')->nullable();
            $t->unsignedBigInteger('received_by')->nullable();
            $t->timestamps();
        });

        $this->create('managed_documents', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->unsignedBigInteger('employee_id')->nullable()->index();
            $t->string('title');
            $t->string('category', 100)->nullable();
            $t->text('description')->nullable();
            $t->unsignedInteger('current_version')->default(0);
            $t->date('expiry_date')->nullable();
            $t->unsignedInteger('reminder_days')->default(30);
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        $this->create('managed_document_versions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('managed_document_id')->index();
            $t->unsignedInteger('version');
            $t->string('file_path');
            $t->string('original_name')->nullable();
            $t->string('mime_type', 150)->nullable();
            $t->unsignedBigInteger('file_size')->default(0);
            $t->string('change_note')->nullable();
            $t->unsignedBigInteger('uploaded_by')->nullable();
            $t->timestamps();
        });

        $this->create('document_audit_trails', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('managed_document_id')->index();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('action', 40); // created, version_uploaded, downloaded, updated, deleted, restored
            $t->unsignedInteger('version')->nullable();
            $t->text('details')->nullable();
            $t->string('ip_address', 64)->nullable();
            $t->timestamps();
        });

        // ---------------- Onboarding ----------------
        $this->create('offer_letters', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->unsignedBigInteger('template_id')->nullable();
            $t->string('reference_no', 60)->nullable();
            $t->string('candidate_name');
            $t->string('candidate_email')->nullable();
            $t->string('candidate_phone', 30)->nullable();
            $t->text('candidate_address')->nullable();
            $t->unsignedBigInteger('designation_id')->nullable();
            $t->unsignedBigInteger('department_id')->nullable();
            $t->string('designation_title')->nullable();
            $t->decimal('annual_ctc', 14, 2)->default(0);
            $t->date('joining_date')->nullable();
            $t->date('valid_until')->nullable();
            $t->unsignedInteger('probation_months')->default(6);
            $t->longText('body')->nullable();
            $t->string('status', 20)->default('draft'); // draft, sent, accepted, rejected, withdrawn
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        $this->create('onboardings', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->unsignedBigInteger('employee_id')->nullable()->index();
            $t->unsignedBigInteger('offer_letter_id')->nullable();
            $t->string('candidate_name');
            $t->string('email')->nullable();
            $t->string('phone', 30)->nullable();
            $t->date('joining_date')->nullable();
            $t->string('status', 20)->default('pre_boarding'); // pre_boarding, in_progress, completed, cancelled
            $t->string('access_token', 64)->nullable()->unique();
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        $this->create('onboarding_checklist_templates', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->string('title');
            $t->string('category', 50)->default('general'); // general, it, hr, finance, admin, document
            $t->text('description')->nullable();
            $t->boolean('is_mandatory')->default(true);
            $t->boolean('is_document')->default(false); // requires a document upload from candidate
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        $this->create('onboarding_tasks', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('onboarding_id')->index();
            $t->string('title');
            $t->string('category', 50)->default('general');
            $t->boolean('is_mandatory')->default(true);
            $t->boolean('is_completed')->default(false);
            $t->timestamp('completed_at')->nullable();
            $t->unsignedBigInteger('completed_by')->nullable();
            $t->string('remarks')->nullable();
            $t->timestamps();
        });

        $this->create('onboarding_documents', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('onboarding_id')->index();
            $t->string('document_name');
            $t->boolean('is_mandatory')->default(true);
            $t->string('file_path')->nullable();
            $t->string('original_name')->nullable();
            $t->string('status', 20)->default('pending'); // pending, uploaded, verified, rejected
            $t->timestamp('uploaded_at')->nullable();
            $t->unsignedBigInteger('verified_by')->nullable();
            $t->string('remarks')->nullable();
            $t->timestamps();
        });

        $this->create('employee_probations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->unsignedBigInteger('employee_id')->index();
            $t->date('probation_start');
            $t->date('probation_end');
            $t->string('status', 20)->default('on_probation'); // on_probation, extended, confirmed, terminated
            $t->date('extended_till')->nullable();
            $t->date('confirmation_date')->nullable();
            $t->text('review_notes')->nullable();
            $t->longText('letter_body')->nullable();
            $t->unsignedBigInteger('decided_by')->nullable();
            $t->timestamps();
        });

        // ---------------- Performance ----------------
        $this->create('appraisal_cycles', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->string('name');
            $t->date('start_date');
            $t->date('end_date');
            $t->date('self_review_due')->nullable();
            $t->date('peer_review_due')->nullable();
            $t->date('manager_review_due')->nullable();
            $t->text('criteria')->nullable(); // JSON list of rating criteria
            $t->string('status', 20)->default('draft'); // draft, active, closed
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        $this->create('appraisal_participants', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('cycle_id')->index();
            $t->unsignedBigInteger('company_id')->nullable();
            $t->unsignedBigInteger('employee_id')->index();
            $t->unsignedBigInteger('manager_id')->nullable(); // employee id of the reviewing manager
            $t->string('stage', 20)->default('self_review'); // self_review, peer_review, manager_review, hr_review, completed
            $t->decimal('self_rating', 4, 2)->nullable();
            $t->decimal('peer_rating', 4, 2)->nullable();
            $t->decimal('manager_rating', 4, 2)->nullable();
            $t->decimal('final_rating', 4, 2)->nullable();
            $t->text('hr_comments')->nullable();
            $t->timestamps();
            $t->unique(['cycle_id', 'employee_id']);
        });

        $this->create('performance_reviews', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('cycle_id')->index();
            $t->unsignedBigInteger('participant_id')->index();
            $t->unsignedBigInteger('employee_id')->index(); // reviewee
            $t->unsignedBigInteger('reviewer_id')->index(); // reviewer employee/user id
            $t->string('review_type', 20); // self, peer, manager
            $t->string('status', 20)->default('pending'); // pending, submitted
            $t->text('ratings')->nullable(); // JSON {criterion: score}
            $t->decimal('overall_rating', 4, 2)->nullable();
            $t->text('strengths')->nullable();
            $t->text('improvements')->nullable();
            $t->text('comments')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->timestamps();
        });

        $this->create('increment_recommendations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->unsignedBigInteger('employee_id')->index();
            $t->unsignedBigInteger('cycle_id')->nullable();
            $t->string('recommendation_type', 20)->default('increment'); // increment, promotion, both
            $t->decimal('current_ctc', 14, 2)->default(0);
            $t->decimal('increment_percent', 6, 2)->default(0);
            $t->decimal('recommended_ctc', 14, 2)->default(0);
            $t->unsignedBigInteger('current_designation_id')->nullable();
            $t->unsignedBigInteger('recommended_designation_id')->nullable();
            $t->date('effective_date')->nullable();
            $t->text('justification')->nullable();
            $t->string('status', 20)->default('pending'); // pending, approved, rejected
            $t->unsignedBigInteger('recommended_by')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->text('remarks')->nullable();
            $t->unsignedBigInteger('promotion_id')->nullable();
            $t->timestamps();
        });

        // ---------------- Compliance ----------------
        $this->create('compliance_events', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->string('title');
            $t->string('category', 30)->default('Other'); // PF, ESI, TDS, PT, LWF, GST, ROC, Labour, Other
            $t->text('description')->nullable();
            $t->date('due_date')->index();
            $t->string('recurrence', 20)->default('none'); // none, monthly, quarterly, half_yearly, yearly
            $t->unsignedInteger('reminder_days')->default(5);
            $t->string('status', 20)->default('pending'); // pending, completed
            $t->timestamp('completed_at')->nullable();
            $t->unsignedBigInteger('completed_by')->nullable();
            $t->text('remarks')->nullable();
            $t->unsignedBigInteger('parent_id')->nullable(); // previous occurrence that spawned this one
            $t->timestamps();
        });

        $this->create('policy_acknowledgements', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('policy_id')->index();
            $t->unsignedBigInteger('user_id')->index();
            $t->timestamp('acknowledged_at');
            $t->string('ip_address', 64)->nullable();
            $t->timestamps();
            $t->unique(['policy_id', 'user_id']);
        });

        $this->create('policy_files', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('policy_id')->index();
            $t->unsignedInteger('version')->default(1);
            $t->string('file_path');
            $t->string('original_name')->nullable();
            $t->string('change_note')->nullable();
            $t->unsignedBigInteger('uploaded_by')->nullable();
            $t->timestamps();
        });

        // ---------------- Admin & Configuration ----------------
        $this->create('custom_fields', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->string('module', 40)->default('employee');
            $t->string('label');
            $t->string('field_key', 100);
            $t->string('field_type', 20)->default('text'); // text, number, date, select, textarea, checkbox
            $t->text('options')->nullable(); // comma separated for select
            $t->boolean('is_required')->default(false);
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        $this->create('custom_field_values', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('custom_field_id')->index();
            $t->unsignedBigInteger('entity_id')->index();
            $t->text('value')->nullable();
            $t->timestamps();
            $t->unique(['custom_field_id', 'entity_id']);
        });

        $this->create('approval_workflows', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->string('module', 40); // leave, reimbursement, overtime, travel, offer_letter, increment, asset
            $t->string('name');
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        $this->create('approval_workflow_steps', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('workflow_id')->index();
            $t->unsignedInteger('step_order')->default(1);
            $t->string('name')->nullable();
            $t->string('approver_type', 30); // reporting_manager, department_head, role, specific_user
            $t->unsignedBigInteger('approver_role_id')->nullable();
            $t->unsignedBigInteger('approver_user_id')->nullable();
            $t->unsignedInteger('escalate_after_days')->nullable();
            $t->boolean('is_mandatory')->default(true);
            $t->timestamps();
        });

        $this->create('notification_templates', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->string('event_key', 80);
            $t->string('channel', 20)->default('email'); // email, sms, in_app
            $t->string('name');
            $t->string('subject')->nullable();
            $t->text('body');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        $this->create('integrations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->string('name');
            $t->string('type', 30)->default('webhook'); // webhook, biometric, accounting, sms_gateway, email, other
            $t->string('endpoint_url')->nullable();
            $t->text('api_key')->nullable(); // encrypted
            $t->text('settings')->nullable(); // JSON
            $t->text('events')->nullable(); // JSON list of subscribed events
            $t->boolean('is_active')->default(true);
            $t->timestamp('last_triggered_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'integrations', 'notification_templates', 'approval_workflow_steps', 'approval_workflows',
            'custom_field_values', 'custom_fields', 'policy_files', 'policy_acknowledgements', 'compliance_events',
            'increment_recommendations', 'performance_reviews', 'appraisal_participants', 'appraisal_cycles',
            'employee_probations', 'onboarding_documents', 'onboarding_tasks', 'onboarding_checklist_templates',
            'onboardings', 'offer_letters', 'document_audit_trails', 'managed_document_versions',
            'managed_documents', 'asset_assignments', 'document_templates',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function create(string $table, \Closure $callback): void
    {
        if (!Schema::hasTable($table)) {
            Schema::create($table, $callback);
        }
    }
};
