<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permissions for the new modules (granted to roles that already manage settings / company)
 * plus global default templates, checklist items and statutory compliance dates.
 * Never touches existing rows.
 */
return new class extends Migration
{
    /** permission => also grant to Company role */
    private array $permissions = [
        'manage-onboarding' => true,
        'view-form16' => true,
        'manage-performance-reviews' => true,
        'approve-increments' => true,
        'manage-document-templates' => true,
        'manage-asset-assignments' => true,
        'manage-document-library' => true,
        'view-expiry-tracker' => true,
        'manage-compliance' => true,
        'manage-custom-fields' => true,
        'manage-approval-workflows' => true,
        'manage-notification-templates' => true,
        'manage-api-access' => true,
        'manage-subscriptions' => false,
    ];

    public function up(): void
    {
        $now = now();

        foreach (array_keys($this->permissions) as $name) {
            DB::table('permissions')->insertOrIgnore([
                'name' => $name, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        $ids = DB::table('permissions')->whereIn('name', array_keys($this->permissions))->pluck('id', 'name');

        $settingsPermId = DB::table('permissions')->where('name', 'customize-setting')->value('id');
        $settingsRoles = $settingsPermId
            ? DB::table('role_has_permissions')->where('permission_id', $settingsPermId)->pluck('role_id')
            : collect();
        $adminRoles = DB::table('roles')->where('name', 'admin')->pluck('id');
        $companyRoles = DB::table('roles')->where('name', 'Company')->pluck('id');

        foreach ($this->permissions as $name => $forCompany) {
            $roles = $settingsRoles->merge($adminRoles);
            if ($forCompany) {
                $roles = $roles->merge($companyRoles);
            }
            foreach ($roles->unique() as $roleId) {
                DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $ids[$name], 'role_id' => $roleId]);
            }
        }

        $this->seedDefaults($now);

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function seedDefaults($now): void
    {
        if (Schema::hasTable('document_templates') && DB::table('document_templates')->count() === 0) {
            DB::table('document_templates')->insert([
                [
                    'company_id' => null, 'name' => 'Standard Offer Letter', 'category' => 'offer_letter', 'is_active' => 1,
                    'subject' => 'Offer of Employment - {designation}',
                    'body' => '<p>Date: {today}</p><p>Ref: {reference_no}</p><p>Dear {candidate_name},</p>'
                        . '<p>We are pleased to offer you the position of <strong>{designation}</strong> in the <strong>{department}</strong> department at <strong>{company_name}</strong>.</p>'
                        . '<p>Your annual Cost to Company (CTC) will be <strong>INR {annual_ctc}</strong>. Your expected date of joining is <strong>{joining_date}</strong>.</p>'
                        . '<p>You will be on probation for a period of {probation_months} months from your date of joining, after which your services will be confirmed subject to satisfactory performance.</p>'
                        . '<p>This offer is valid until {valid_until}. Please sign and return a copy of this letter as a token of your acceptance.</p>'
                        . '<p>We look forward to welcoming you to the team.</p><p>Regards,<br>HR Department<br>{company_name}</p>'
                        . '<p><br>Accepted by: ____________________ &nbsp; Date: ____________</p>',
                    'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'company_id' => null, 'name' => 'Non-Disclosure Agreement', 'category' => 'nda', 'is_active' => 1,
                    'subject' => 'Non-Disclosure Agreement',
                    'body' => '<h3 style="text-align:center">NON-DISCLOSURE AGREEMENT</h3>'
                        . '<p>This Agreement is made on {today} between <strong>{company_name}</strong> ("Company") and <strong>{employee_name}</strong> ("Employee"), Employee ID {employee_code}.</p>'
                        . '<p>1. The Employee shall keep confidential all proprietary, technical, financial and business information of the Company received during employment.</p>'
                        . '<p>2. The Employee shall not disclose such information to any third party without prior written consent of the Company, during or after employment.</p>'
                        . '<p>3. All documents, data and materials shall be returned to the Company upon separation.</p>'
                        . '<p>4. Breach of this Agreement may result in disciplinary and legal action.</p>'
                        . '<p><br>For {company_name} ____________________ &nbsp;&nbsp;&nbsp; Employee ____________________</p>',
                    'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'company_id' => null, 'name' => 'Confirmation Letter', 'category' => 'confirmation', 'is_active' => 1,
                    'subject' => 'Confirmation of Employment',
                    'body' => '<p>Date: {today}</p><p>Dear {employee_name},</p>'
                        . '<p>We are pleased to inform you that on successful completion of your probation period, your services as <strong>{designation}</strong> have been confirmed with effect from <strong>{confirmation_date}</strong>.</p>'
                        . '<p>All other terms and conditions of your employment remain unchanged.</p><p>Congratulations and best wishes.</p><p>Regards,<br>HR Department<br>{company_name}</p>',
                    'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'company_id' => null, 'name' => 'Experience Letter', 'category' => 'experience', 'is_active' => 1,
                    'subject' => 'Experience Certificate',
                    'body' => '<p>Date: {today}</p><h3 style="text-align:center">TO WHOM IT MAY CONCERN</h3>'
                        . '<p>This is to certify that <strong>{employee_name}</strong> (Employee ID {employee_code}) was employed with {company_name} as <strong>{designation}</strong> from {joining_date}.</p>'
                        . '<p>We wish them all the best in their future endeavours.</p><p>Regards,<br>HR Department<br>{company_name}</p>',
                    'created_at' => $now, 'updated_at' => $now,
                ],
            ]);
        }

        if (Schema::hasTable('onboarding_checklist_templates') && DB::table('onboarding_checklist_templates')->count() === 0) {
            $items = [
                ['Signed offer letter', 'document', 1, 1],
                ['PAN Card', 'document', 1, 1],
                ['Aadhaar Card', 'document', 1, 1],
                ['Passport size photograph', 'document', 1, 1],
                ['Educational certificates', 'document', 1, 1],
                ['Previous employment relieving letter', 'document', 0, 1],
                ['Last 3 months salary slips', 'document', 0, 1],
                ['Cancelled cheque / Bank details', 'document', 1, 1],
                ['Create employee record & login', 'hr', 1, 0],
                ['Collect bank account & PF/UAN details', 'hr', 1, 0],
                ['Issue ID card', 'admin', 1, 0],
                ['Allocate laptop / assets', 'it', 1, 0],
                ['Create email account', 'it', 1, 0],
                ['Workstation & access card', 'admin', 0, 0],
                ['Share HR handbook & policies', 'hr', 1, 0],
                ['Sign NDA', 'hr', 1, 0],
                ['Assign reporting manager & buddy', 'hr', 0, 0],
                ['Induction / orientation session', 'hr', 0, 0],
            ];
            foreach ($items as $i => [$title, $cat, $mand, $doc]) {
                DB::table('onboarding_checklist_templates')->insert([
                    'company_id' => null, 'title' => $title, 'category' => $cat, 'is_mandatory' => $mand,
                    'is_document' => $doc, 'sort_order' => $i + 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        if (Schema::hasTable('notification_templates') && DB::table('notification_templates')->count() === 0) {
            $tpl = [
                ['leave_applied', 'email', 'Leave Applied', 'Leave request from {employee_name}', '{employee_name} has applied for leave from {from_date} to {to_date}.'],
                ['leave_approved', 'email', 'Leave Approved', 'Your leave has been approved', 'Dear {employee_name}, your leave from {from_date} to {to_date} has been approved.'],
                ['leave_approved', 'sms', 'Leave Approved SMS', null, 'Hi {employee_name}, your leave {from_date} to {to_date} is approved. -{company_name}'],
                ['payslip_generated', 'email', 'Payslip Generated', 'Payslip for {month}', 'Dear {employee_name}, your payslip for {month} is now available on the portal.'],
                ['payslip_generated', 'in_app', 'Payslip Generated (In-app)', null, 'Your payslip for {month} is available.'],
                ['offer_letter_sent', 'email', 'Offer Letter', 'Offer of Employment - {company_name}', 'Dear {candidate_name}, please find your offer letter attached.'],
                ['onboarding_invite', 'email', 'Onboarding Document Upload', 'Complete your pre-boarding - {company_name}', 'Dear {candidate_name}, please upload your joining documents here: {link}'],
                ['probation_due', 'in_app', 'Probation Ending', null, 'Probation of {employee_name} ends on {date}.'],
                ['document_expiry', 'email', 'Document Expiry', 'Document expiring: {document}', '{document} of {employee_name} expires on {date}. Please renew.'],
                ['compliance_due', 'in_app', 'Compliance Due', null, '{title} is due on {date}.'],
                ['birthday', 'sms', 'Birthday Wish', null, 'Happy Birthday {employee_name}! Best wishes from {company_name}.'],
            ];
            foreach ($tpl as [$key, $ch, $name, $sub, $body]) {
                DB::table('notification_templates')->insert([
                    'company_id' => null, 'event_key' => $key, 'channel' => $ch, 'name' => $name, 'subject' => $sub,
                    'body' => $body, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        if (Schema::hasTable('compliance_events') && DB::table('compliance_events')->count() === 0) {
            $today = Carbon::today();
            $nextMonthly = function (int $day) use ($today) {
                $d = $today->copy()->day(min($day, $today->daysInMonth));
                return $d->lt($today) ? $today->copy()->addMonthNoOverflow()->day($day) : $d;
            };
            $nextYearly = function (int $month, int $day) use ($today) {
                $d = Carbon::create($today->year, $month, $day);
                return $d->lt($today) ? $d->addYear() : $d;
            };
            $events = [
                ['TDS deposit (Challan 281)', 'TDS', 'Deposit TDS deducted from salaries in the previous month.', $nextMonthly(7), 'monthly'],
                ['PF contribution & ECR filing', 'PF', 'Deposit EPF/EPS contribution and file ECR for previous month wages.', $nextMonthly(15), 'monthly'],
                ['ESI contribution payment', 'ESI', 'Pay ESIC contribution for previous month.', $nextMonthly(15), 'monthly'],
                ['Professional Tax payment', 'PT', 'Deposit Professional Tax (due date varies by state).', $nextMonthly(30), 'monthly'],
                ['TDS return Form 24Q (Q1)', 'TDS', 'Quarterly salary TDS return for Apr-Jun.', $nextYearly(7, 31), 'yearly'],
                ['TDS return Form 24Q (Q2)', 'TDS', 'Quarterly salary TDS return for Jul-Sep.', $nextYearly(10, 31), 'yearly'],
                ['TDS return Form 24Q (Q3)', 'TDS', 'Quarterly salary TDS return for Oct-Dec.', $nextYearly(1, 31), 'yearly'],
                ['TDS return Form 24Q (Q4)', 'TDS', 'Quarterly salary TDS return for Jan-Mar.', $nextYearly(5, 31), 'yearly'],
                ['Issue Form 16 to employees', 'TDS', 'Issue Form 16 (Part A & B) and Form 12BA to employees.', $nextYearly(6, 15), 'yearly'],
                ['ESI half-yearly return', 'ESI', 'ESI return for contribution period.', $nextYearly(11, 11), 'half_yearly'],
                ['Labour Welfare Fund', 'LWF', 'LWF contribution (frequency varies by state).', $nextYearly(12, 31), 'half_yearly'],
                ['Annual return under Shops & Establishment', 'Labour', 'File annual return as applicable in your state.', $nextYearly(1, 15), 'yearly'],
            ];
            foreach ($events as [$title, $cat, $desc, $date, $rec]) {
                DB::table('compliance_events')->insert([
                    'company_id' => null, 'title' => $title, 'category' => $cat, 'description' => $desc,
                    'due_date' => $date->toDateString(), 'recurrence' => $rec, 'reminder_days' => 5, 'status' => 'pending',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('permissions')->whereIn('name', array_keys($this->permissions))->delete();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
