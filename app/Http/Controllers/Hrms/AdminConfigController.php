<?php

namespace App\Http\Controllers\Hrms;

use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\Employee;
use App\Models\Integration;
use App\Models\NotificationTemplate;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Models\Role;

class AdminConfigController extends HrmsBaseController
{
    public const FIELD_TYPES = ['text' => 'Text', 'number' => 'Number', 'date' => 'Date', 'select' => 'Dropdown', 'textarea' => 'Long text', 'checkbox' => 'Yes / No'];
    public const WORKFLOW_MODULES = [
        'leave' => 'Leave', 'reimbursement' => 'Reimbursement', 'overtime' => 'Overtime', 'travel' => 'Travel',
        'offer_letter' => 'Offer Letter', 'increment' => 'Increment / Promotion', 'asset' => 'Asset Request',
        'attendance_regularization' => 'Attendance Regularization', 'resignation' => 'Resignation',
    ];
    public const APPROVER_TYPES = ['reporting_manager' => 'Reporting Manager', 'department_head' => 'Department Head', 'role' => 'Any user with role', 'specific_user' => 'Specific user'];
    public const EVENTS = [
        'leave_applied', 'leave_approved', 'leave_rejected', 'payslip_generated', 'offer_letter_sent', 'onboarding_invite',
        'probation_due', 'document_expiry', 'compliance_due', 'appraisal_started', 'review_pending', 'birthday',
        'work_anniversary', 'reimbursement_approved', 'asset_assigned', 'policy_published',
    ];

    // ======================= Custom fields =======================

    public function customFields(Request $request)
    {
        $this->authorizeAny('manage-custom-fields');

        return view('hrms.admin.custom_fields', [
            'fields' => $this->scoped(CustomField::query())->orderBy('module')->orderBy('sort_order')->get(),
            'edit' => $request->filled('edit') ? $this->scoped(CustomField::query())->find($request->edit) : null,
            'companies' => $this->companies(),
            'types' => self::FIELD_TYPES,
        ]);
    }

    public function customFieldSave(Request $request)
    {
        $this->authorizeAny('manage-custom-fields');
        $data = $request->validate([
            'label' => 'required|string|max:191',
            'company_id' => 'nullable|integer',
            'module' => 'required|in:employee',
            'field_type' => 'required|in:' . implode(',', array_keys(self::FIELD_TYPES)),
            'options' => 'nullable|string',
            'sort_order' => 'nullable|integer',
        ]);
        if (!empty($data['company_id'])) {
            abort_unless(in_array((int) $data['company_id'], $this->companyIds(), true), 403);
        }
        $data['is_required'] = $request->boolean('is_required');
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $field = $request->filled('id') ? $this->scoped(CustomField::query())->findOrFail($request->id) : new CustomField(['field_key' => Str::snake(Str::limit($data['label'], 60, '')) . '_' . Str::lower(Str::random(4))]);
        $field->fill($data)->save();

        return redirect()->route('hrms.custom_fields.index')->with('hrms_success', __('Field saved'));
    }

    public function customFieldDelete($id)
    {
        $this->authorizeAny('manage-custom-fields');
        $field = $this->scoped(CustomField::query())->findOrFail($id);
        CustomFieldValue::where('custom_field_id', $field->id)->delete();
        $field->delete();

        return back()->with('hrms_success', __('Deleted'));
    }

    public function employeeFields(Request $request)
    {
        $this->authorizeAny('manage-custom-fields', 'edit-details-employee');
        $employees = $this->employees();
        $employee = $request->filled('employee_id') ? $this->employeeAccessible($request->integer('employee_id')) : null;
        $fields = $employee
            ? CustomField::where('module', 'employee')->where('is_active', 1)
                ->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $employee->company_id))->orderBy('sort_order')->get()
            : collect();
        $values = $employee ? CustomFieldValue::whereIn('custom_field_id', $fields->pluck('id'))->where('entity_id', $employee->id)->pluck('value', 'custom_field_id') : collect();

        return view('hrms.admin.employee_fields', compact('employees', 'employee', 'fields', 'values'));
    }

    public function employeeFieldsSave(Request $request, $employeeId)
    {
        $this->authorizeAny('manage-custom-fields', 'edit-details-employee');
        $employee = $this->employeeAccessible((int) $employeeId);
        $fields = CustomField::where('module', 'employee')->where('is_active', 1)
            ->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $employee->company_id))->get();

        $rules = [];
        foreach ($fields as $f) {
            $r = $f->is_required && $f->field_type !== 'checkbox' ? ['required'] : ['nullable'];
            $r[] = match ($f->field_type) {
                'number' => 'numeric', 'date' => 'date', 'select' => 'in:' . implode(',', $f->optionList()), default => 'string',
            };
            if ($f->field_type !== 'checkbox') {
                $rules['f.' . $f->id] = $r;
            }
        }
        $request->validate($rules);
        foreach ($fields as $f) {
            $val = $f->field_type === 'checkbox' ? ($request->boolean('f.' . $f->id) ? '1' : '0') : $request->input('f.' . $f->id);
            CustomFieldValue::updateOrCreate(['custom_field_id' => $f->id, 'entity_id' => $employee->id], ['value' => $val]);
        }

        return back()->with('hrms_success', __('Saved'));
    }

    // ======================= Approval workflow designer =======================

    public function workflows(Request $request)
    {
        $this->authorizeAny('manage-approval-workflows');

        return view('hrms.admin.workflows', [
            'workflows' => $this->scoped(ApprovalWorkflow::query())->with('steps')->get(),
            'edit' => $request->filled('edit') ? $this->scoped(ApprovalWorkflow::query())->with('steps')->find($request->edit) : null,
            'companies' => $this->companies(),
            'modules' => self::WORKFLOW_MODULES,
            'approverTypes' => self::APPROVER_TYPES,
            'roles' => Role::where(fn ($q) => $q->whereIn('company_id', $this->companyIds() ?: [0])->orWhere('user_id', auth()->id())->orWhereNull('company_id'))->orderBy('name')->get(['id', 'name']),
            'users' => User::whereIn('company_id', $this->companyIds() ?: [0])->orWhere('role_users_id', 1)->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'username']),
        ]);
    }

    public function workflowSave(Request $request)
    {
        $this->authorizeAny('manage-approval-workflows');
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'module' => 'required|in:' . implode(',', array_keys(self::WORKFLOW_MODULES)),
            'company_id' => 'nullable|integer',
            'description' => 'nullable|string',
            'steps' => 'required|array|min:1',
            'steps.*.name' => 'nullable|string|max:191',
            'steps.*.approver_type' => 'required|in:' . implode(',', array_keys(self::APPROVER_TYPES)),
            'steps.*.approver_role_id' => 'nullable|integer',
            'steps.*.approver_user_id' => 'nullable|integer',
            'steps.*.escalate_after_days' => 'nullable|integer|min:1|max:60',
        ]);
        if (!empty($data['company_id'])) {
            abort_unless(in_array((int) $data['company_id'], $this->companyIds(), true), 403);
        }

        DB::transaction(function () use ($request, $data) {
            $wf = $request->filled('id') ? $this->scoped(ApprovalWorkflow::query())->findOrFail($request->id) : new ApprovalWorkflow();
            $wf->fill([
                'name' => $data['name'], 'module' => $data['module'], 'company_id' => $data['company_id'] ?? null,
                'description' => $data['description'] ?? null, 'is_active' => $request->boolean('is_active', true),
            ])->save();
            ApprovalWorkflowStep::where('workflow_id', $wf->id)->delete();
            foreach (array_values($data['steps']) as $i => $s) {
                ApprovalWorkflowStep::create([
                    'workflow_id' => $wf->id, 'step_order' => $i + 1, 'name' => $s['name'] ?? null,
                    'approver_type' => $s['approver_type'],
                    'approver_role_id' => $s['approver_type'] === 'role' ? ($s['approver_role_id'] ?? null) : null,
                    'approver_user_id' => $s['approver_type'] === 'specific_user' ? ($s['approver_user_id'] ?? null) : null,
                    'escalate_after_days' => $s['escalate_after_days'] ?? null,
                    'is_mandatory' => true,
                ]);
            }
        });

        return redirect()->route('hrms.workflows.index')->with('hrms_success', __('Workflow saved'));
    }

    public function workflowDelete($id)
    {
        $this->authorizeAny('manage-approval-workflows');
        $wf = $this->scoped(ApprovalWorkflow::query())->findOrFail($id);
        ApprovalWorkflowStep::where('workflow_id', $wf->id)->delete();
        $wf->delete();

        return back()->with('hrms_success', __('Deleted'));
    }

    // ======================= Notification templates =======================

    public function notificationTemplates(Request $request)
    {
        $this->authorizeAny('manage-notification-templates');

        return view('hrms.admin.notification_templates', [
            'templates' => $this->scoped(NotificationTemplate::query())->orderBy('event_key')->orderBy('channel')->get(),
            'edit' => $request->filled('edit') ? $this->scoped(NotificationTemplate::query())->find($request->edit) : null,
            'companies' => $this->companies(),
            'events' => self::EVENTS,
        ]);
    }

    public function notificationTemplateSave(Request $request)
    {
        $this->authorizeAny('manage-notification-templates');
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'event_key' => 'required|in:' . implode(',', self::EVENTS),
            'channel' => 'required|in:email,sms,in_app',
            'company_id' => 'nullable|integer',
            'subject' => 'nullable|string|max:191',
            'body' => 'required|string|max:5000',
        ]);
        if ($data['channel'] === 'sms' && mb_strlen($data['body']) > 480) {
            return back()->withInput()->with('hrms_error', __('SMS body should be under 480 characters.'));
        }
        if (!empty($data['company_id'])) {
            abort_unless(in_array((int) $data['company_id'], $this->companyIds(), true), 403);
        }
        $data['is_active'] = $request->boolean('is_active', true);
        $tpl = $request->filled('id') ? $this->scoped(NotificationTemplate::query())->findOrFail($request->id) : new NotificationTemplate();
        $tpl->fill($data)->save();

        return redirect()->route('hrms.notification_templates.index')->with('hrms_success', __('Template saved'));
    }

    public function notificationTemplateDelete($id)
    {
        $this->authorizeAny('manage-notification-templates');
        $this->scoped(NotificationTemplate::query())->findOrFail($id)->delete();

        return back()->with('hrms_success', __('Deleted'));
    }

    // ======================= Subscription & billing =======================

    public function subscriptions(Request $request)
    {
        abort_unless((int) auth()->user()->role_users_id === 1, 403);

        $activeSubs = CompanySubscription::with('plan')
            ->where('status', 'active')
            ->get()
            ->keyBy('company_id');

        return view('hrms.admin.subscriptions', [
            'plans' => SubscriptionPlan::orderBy('price')->get(),
            'edit' => $request->filled('edit') ? SubscriptionPlan::find($request->edit) : null,
            'companies' => Company::orderBy('company_name')->get(['id', 'company_name', 'plan_id', 'subscription_expiry', 'payroll_enabled', 'is_active']),
            'history' => CompanySubscription::latest()->limit(200)->get(),
            'availableModules' => \App\Services\SubscriptionService::AVAILABLE_MODULES,
            'activeSubs' => $activeSubs,
        ]);
    }

    public function planSave(Request $request)
    {
        abort_unless((int) auth()->user()->role_users_id === 1, 403);
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'price' => 'required|numeric|min:0',
            'interval' => 'required|in:monthly,quarterly,yearly',
            'employee_limit' => 'nullable|integer|min:1',
            'modules' => 'nullable|array',
            'features_text' => 'nullable|string',
        ]);
        $features = array_values(array_filter(array_map('trim', preg_split('/[\r\n]+/', (string) ($data['features_text'] ?? ''))), 'strlen'));
        $modules = array_values(array_intersect(
            (array) ($data['modules'] ?? []),
            array_keys(\App\Services\SubscriptionService::AVAILABLE_MODULES)
        ));
        $plan = $request->filled('id') ? SubscriptionPlan::findOrFail($request->id) : new SubscriptionPlan();
        $plan->fill([
            'name' => $data['name'],
            'price' => $data['price'],
            'interval' => $data['interval'],
            'employee_limit' => $data['employee_limit'] ?? null,
            'modules' => !empty($modules) ? $modules : null,
            'features' => $features,
        ])->save();

        return redirect()->route('hrms.subscriptions.index')->with('hrms_success', __('Plan saved'));
    }

    public function planDelete($id)
    {
        abort_unless((int) auth()->user()->role_users_id === 1, 403);
        abort_if(CompanySubscription::where('plan_id', $id)->exists(), 422, __('Plan is in use and cannot be deleted.'));
        SubscriptionPlan::findOrFail($id)->delete();

        return back()->with('hrms_success', __('Deleted'));
    }

    public function subscribe(Request $request)
    {
        abort_unless((int) auth()->user()->role_users_id === 1, 403);
        $data = $request->validate([
            'company_id' => 'required|integer|exists:companies,id',
            'plan_id' => 'required|integer|exists:subscription_plans,id',
            'starts_at' => 'required|date',
            'periods' => 'required|integer|min:1|max:36',
        ]);
        $plan = SubscriptionPlan::findOrFail($data['plan_id']);
        $start = Carbon::parse($data['starts_at']);
        $end = (match ($plan->interval) {
            'yearly' => $start->copy()->addYears($data['periods']),
            'quarterly' => $start->copy()->addMonthsNoOverflow(3 * $data['periods']),
            default => $start->copy()->addMonthsNoOverflow($data['periods']),
        })->subDay();

        DB::transaction(function () use ($data, $start, $end) {
            CompanySubscription::where('company_id', $data['company_id'])->where('status', 'active')->update(['status' => 'superseded']);
            CompanySubscription::create([
                'company_id' => $data['company_id'], 'plan_id' => $data['plan_id'],
                'starts_at' => $start->toDateString(), 'ends_at' => $end->toDateString(), 'status' => 'active',
            ]);
            Company::whereKey($data['company_id'])->update([
                'plan_id' => $data['plan_id'], 'subscription_expiry' => $end->toDateString(), 'payroll_enabled' => 1,
            ]);
        });

        return back()->with('hrms_success', __('Subscription activated till :d', ['d' => $end->format('d M Y')]));
    }

    public function customizeCompanySubscription(Request $request)
    {
        abort_unless((int) auth()->user()->role_users_id === 1, 403);
        $data = $request->validate([
            'company_id' => 'required|integer|exists:companies,id',
            'custom_employee_limit' => 'nullable|integer|min:1',
            'custom_modules' => 'nullable|array',
        ]);

        $sub = CompanySubscription::where('company_id', $data['company_id'])
            ->where('status', 'active')
            ->latest('id')
            ->first();

        if (!$sub) {
            return back()->with('hrms_error', __('No active subscription found for this company. Please activate a plan first.'));
        }

        $modules = array_values(array_intersect(
            (array) ($data['custom_modules'] ?? []),
            array_keys(\App\Services\SubscriptionService::AVAILABLE_MODULES)
        ));

        $sub->update([
            'custom_employee_limit' => $data['custom_employee_limit'] ?? null,
            'custom_modules' => !empty($modules) ? $modules : null,
        ]);

        return back()->with('hrms_success', __('Company subscription customized without changing the master plan.'));
    }

    public function subscriptionInvoice($id)
    {
        abort_unless((int) auth()->user()->role_users_id === 1, 403);
        $sub = CompanySubscription::findOrFail($id);

        return view('hrms.admin.subscription_invoice', [
            'sub' => $sub,
            'plan' => SubscriptionPlan::find($sub->plan_id),
            'company' => Company::find($sub->company_id),
        ]);
    }

    // ======================= Company onboarding =======================

    public function companiesIndex()
    {
        abort_unless((int) auth()->user()->role_users_id === 1, 403);

        return view('hrms.admin.companies', [
            'companies' => Company::with('Location')->latest('id')->get(),
            'plans' => SubscriptionPlan::orderBy('price')->get(),
            'locations' => \App\Models\location::orderBy('location_name')->get(['id', 'location_name', 'city']),
        ]);
    }

    public function companyStore(Request $request)
    {
        abort_unless((int) auth()->user()->role_users_id === 1, 403);

        $data = $request->validate([
            'company_name' => 'required|string|max:191',
            'company_type' => 'required|string|max:100',
            'email' => 'required|email|max:191',
            'contact_no' => 'required|numeric',
            'username' => 'required|string|max:191|unique:companies,username|unique:users,username',
            'password' => 'required|string|min:4',
            'location_id' => 'nullable|integer|exists:locations,id',
            'gstin' => 'nullable|string|max:15',
            'plan_id' => 'nullable|integer|exists:subscription_plans,id',
            'periods' => 'nullable|integer|min:1|max:36',
        ]);

        DB::transaction(function () use ($data) {
            $company = Company::create([
                'user_id' => auth()->id(),
                'username' => $data['username'],
                'password' => $data['password'],
                'company_name' => $data['company_name'],
                'company_type' => $data['company_type'],
                'email' => $data['email'],
                'contact_no' => $data['contact_no'],
                'location_id' => $data['location_id'] ?? null,
                'gstin' => $data['gstin'] ?? null,
                'is_active' => 1,
                'attendance_radius' => 100,
            ]);

            $user = User::create([
                'first_name' => $data['company_name'],
                'last_name' => '',
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => \Illuminate\Support\Facades\Hash::make($data['password']),
                'contact_no' => $data['contact_no'],
                'is_active' => 1,
                'role_users_id' => 11,
                'userType' => 'company',
                'company_id' => $company->id,
            ]);

            if ($role11 = \App\Models\Role::find(11)) {
                $user->assignRole($role11);
            }

            if (!empty($data['plan_id'])) {
                $plan = SubscriptionPlan::findOrFail($data['plan_id']);
                $periods = (int) ($data['periods'] ?? 1);
                $start = Carbon::today();
                $end = (match ($plan->interval) {
                    'yearly' => $start->copy()->addYears($periods),
                    'quarterly' => $start->copy()->addMonthsNoOverflow(3 * $periods),
                    default => $start->copy()->addMonthsNoOverflow($periods),
                })->subDay();

                CompanySubscription::create([
                    'company_id' => $company->id,
                    'plan_id' => $plan->id,
                    'starts_at' => $start->toDateString(),
                    'ends_at' => $end->toDateString(),
                    'status' => 'active',
                ]);
                $company->update([
                    'plan_id' => $plan->id,
                    'subscription_expiry' => $end->toDateString(),
                    'payroll_enabled' => 1,
                ]);
            }
        });

        return redirect()->route('hrms.companies.index')->with('hrms_success', __('Company created and ready to login.'));
    }

    public function companyStats($id)
    {
        abort_unless((int) auth()->user()->role_users_id === 1, 403);
        $company = Company::findOrFail($id);
        $empIds = Employee::where('company_id', $company->id)->pluck('id');
        $companyUser = User::where('company_id', $company->id)->where('role_users_id', 11)->first();

        return response()->json([
            'company_name' => $company->company_name,
            'username' => $company->username,
            'is_active' => (bool) $company->is_active,
            'subscription_expiry' => $company->subscription_expiry ? Carbon::parse($company->subscription_expiry)->format('d M Y') : '-',
            'total_employees' => $empIds->count(),
            'active_employees' => Employee::where('company_id', $company->id)->where('is_active', 1)->count(),
            'departments' => \App\Models\department::where('company_id', $company->id)->count(),
            'designations' => \App\Models\designation::where('company_id', $company->id)->count(),
            'attendance_today' => $empIds->isEmpty() ? 0 : \App\Models\Attendance::whereIn('employee_id', $empIds)->whereDate('attendance_date', Carbon::today())->count(),
            'total_leaves' => $empIds->isEmpty() ? 0 : \App\Models\leave::whereIn('employee_id', $empIds)->count(),
            'total_payslips' => $empIds->isEmpty() ? 0 : \App\Models\Payslip::whereIn('employee_id', $empIds)->count(),
            'last_login' => $companyUser?->last_login_date ?? __('Never'),
            'last_login_ip' => $companyUser?->last_login_ip ?? '-',
        ]);
    }

    // ======================= API access & integrations =======================

    public function api(Request $request)
    {
        $this->authorizeAny('manage-api-access');
        $user = auth()->user();

        return view('hrms.admin.api', [
            'tokens' => $user->tokens()->latest()->get(),
            'integrations' => $this->scoped(Integration::query())->latest()->get(),
            'edit' => $request->filled('edit') ? $this->scoped(Integration::query())->find($request->edit) : null,
            'companies' => $this->companies(),
            'events' => self::EVENTS,
            'newToken' => session('hrms_new_token'),
        ]);
    }

    public function tokenCreate(Request $request)
    {
        $this->authorizeAny('manage-api-access');
        $request->validate(['name' => 'required|string|max:100', 'abilities' => 'nullable|array']);
        $abilities = $request->input('abilities') ?: ['*'];
        $token = auth()->user()->createToken($request->name, $abilities);

        return back()->with('hrms_new_token', $token->plainTextToken)->with('hrms_success', __('Token created. Copy it now, it will not be shown again.'));
    }

    public function tokenRevoke($id)
    {
        $this->authorizeAny('manage-api-access');
        auth()->user()->tokens()->whereKey($id)->delete();

        return back()->with('hrms_success', __('Token revoked'));
    }

    public function integrationSave(Request $request)
    {
        $this->authorizeAny('manage-api-access');
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'type' => 'required|in:webhook,biometric,accounting,sms_gateway,email,other',
            'company_id' => 'nullable|integer',
            'endpoint_url' => 'nullable|url|max:255',
            'api_key' => 'nullable|string|max:500',
            'events' => 'nullable|array',
            'settings_text' => 'nullable|string',
        ]);
        if (!empty($data['company_id'])) {
            abort_unless(in_array((int) $data['company_id'], $this->companyIds(), true), 403);
        }
        $settings = [];
        foreach (preg_split('/[\r\n]+/', (string) ($data['settings_text'] ?? '')) as $line) {
            if (str_contains($line, '=')) {
                [$k, $v] = array_map('trim', explode('=', $line, 2));
                if ($k !== '') {
                    $settings[$k] = $v;
                }
            }
        }
        $row = $request->filled('id') ? $this->scoped(Integration::query())->findOrFail($request->id) : new Integration();
        $row->fill([
            'name' => $data['name'], 'type' => $data['type'], 'company_id' => $data['company_id'] ?? null,
            'endpoint_url' => $data['endpoint_url'] ?? null, 'events' => $data['events'] ?? [], 'settings' => $settings,
            'is_active' => $request->boolean('is_active', true),
        ]);
        if (!empty($data['api_key'])) {
            $row->api_key = encrypt($data['api_key']);
        }
        $row->save();

        return redirect()->route('hrms.api.index')->with('hrms_success', __('Integration saved'));
    }

    public function integrationTest($id)
    {
        $this->authorizeAny('manage-api-access');
        $row = $this->scoped(Integration::query())->findOrFail($id);
        abort_unless($row->endpoint_url, 422, __('No endpoint URL configured'));
        try {
            $res = Http::timeout(10)->post($row->endpoint_url, ['event' => 'test', 'source' => 'NexwageHRMS', 'sent_at' => now()->toIso8601String()]);
            $row->update(['last_triggered_at' => now()]);

            return back()->with($res->successful() ? 'hrms_success' : 'hrms_error', __('Endpoint responded with HTTP :s', ['s' => $res->status()]));
        } catch (\Throwable $e) {
            return back()->with('hrms_error', __('Test failed: :m', ['m' => $e->getMessage()]));
        }
    }

    public function integrationDelete($id)
    {
        $this->authorizeAny('manage-api-access');
        $this->scoped(Integration::query())->findOrFail($id)->delete();

        return back()->with('hrms_success', __('Deleted'));
    }

    // ======================= Master settings hub =======================

    public function masters()
    {
        $this->authorizeAny('customize-setting', 'view-company', 'view-department', 'view-office_shift', 'manage-custom-fields');

        return view('hrms.admin.masters');
    }
}
