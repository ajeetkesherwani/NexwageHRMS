<?php

namespace App\Http\Controllers\Hrms;

use App\Models\ComplianceEvent;
use App\Models\Employee;
use App\Models\Policy;
use App\Models\PolicyAcknowledgement;
use App\Models\PolicyFile;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ComplianceController extends HrmsBaseController
{
    public const CATEGORIES = ['PF', 'ESI', 'TDS', 'PT', 'LWF', 'GST', 'ROC', 'Labour', 'Other'];
    public const RECURRENCE = ['none' => 'One time', 'monthly' => 'Monthly', 'quarterly' => 'Quarterly', 'half_yearly' => 'Half-yearly', 'yearly' => 'Yearly'];

    // ======================= Compliance calendar =======================

    public function index(Request $request)
    {
        $this->authorizeAny('manage-compliance');
        $month = $request->filled('month') ? Carbon::createFromFormat('Y-m', $request->month)->startOfMonth() : Carbon::today()->startOfMonth();
        $events = $this->scoped(ComplianceEvent::query())->with('company')->orderBy('due_date')->get();

        return view('hrms.compliance.calendar', [
            'month' => $month,
            'events' => $events,
            'monthEvents' => $events->filter(fn ($e) => Carbon::parse($e->due_date)->isSameMonth($month))->groupBy(fn ($e) => Carbon::parse($e->due_date)->day),
            'overdue' => $events->where('status', 'pending')->filter(fn ($e) => Carbon::parse($e->due_date)->lt(Carbon::today())),
            'upcoming' => $events->where('status', 'pending')->filter(fn ($e) => Carbon::parse($e->due_date)->between(Carbon::today(), Carbon::today()->addDays(30))),
            'edit' => $request->filled('edit') ? $this->scoped(ComplianceEvent::query())->find($request->edit) : null,
            'companies' => $this->companies(),
            'categories' => self::CATEGORIES,
            'recurrence' => self::RECURRENCE,
        ]);
    }

    public function save(Request $request)
    {
        $this->authorizeAny('manage-compliance');
        $data = $request->validate([
            'title' => 'required|string|max:191',
            'category' => 'required|in:' . implode(',', self::CATEGORIES),
            'company_id' => 'nullable|integer',
            'description' => 'nullable|string',
            'due_date' => 'required|date',
            'recurrence' => 'required|in:' . implode(',', array_keys(self::RECURRENCE)),
            'reminder_days' => 'nullable|integer|min:0|max:90',
        ]);
        if (!empty($data['company_id'])) {
            abort_unless(in_array((int) $data['company_id'], $this->companyIds(), true), 403);
        }
        $data['reminder_days'] = $data['reminder_days'] ?? 5;
        $event = $request->filled('id') ? $this->scoped(ComplianceEvent::query())->findOrFail($request->id) : new ComplianceEvent(['status' => 'pending']);
        $event->fill($data)->save();

        return redirect()->route('hrms.compliance.index', ['month' => Carbon::parse($event->due_date)->format('Y-m')])->with('hrms_success', __('Saved'));
    }

    public function complete(Request $request, $id)
    {
        $this->authorizeAny('manage-compliance');
        $event = $this->scoped(ComplianceEvent::query())->findOrFail($id);
        if ($event->status === 'completed') {
            $event->update(['status' => 'pending', 'completed_at' => null, 'completed_by' => null]);

            return back()->with('hrms_success', __('Marked pending'));
        }
        $event->update(['status' => 'completed', 'completed_at' => now(), 'completed_by' => auth()->id(), 'remarks' => $request->remarks ?: $event->remarks]);

        // schedule next occurrence for recurring items
        $next = self::nextDate(Carbon::parse($event->due_date), $event->recurrence);
        if ($next && !ComplianceEvent::where('parent_id', $event->id)->exists()) {
            ComplianceEvent::create([
                'company_id' => $event->company_id, 'title' => $event->title, 'category' => $event->category,
                'description' => $event->description, 'due_date' => $next->toDateString(), 'recurrence' => $event->recurrence,
                'reminder_days' => $event->reminder_days, 'status' => 'pending', 'parent_id' => $event->id,
            ]);
        }

        return back()->with('hrms_success', __('Marked completed') . ($next ? ' — ' . __('next due :d', ['d' => $next->format('d M Y')]) : ''));
    }

    public static function nextDate(Carbon $d, string $recurrence): ?Carbon
    {
        return match ($recurrence) {
            'monthly' => $d->copy()->addMonthNoOverflow(),
            'quarterly' => $d->copy()->addMonthsNoOverflow(3),
            'half_yearly' => $d->copy()->addMonthsNoOverflow(6),
            'yearly' => $d->copy()->addYear(),
            default => null,
        };
    }

    public function delete($id)
    {
        $this->authorizeAny('manage-compliance');
        $this->scoped(ComplianceEvent::query())->findOrFail($id)->delete();

        return back()->with('hrms_success', __('Deleted'));
    }

    // ======================= Policy management (HR handbook) =======================

    public function policies()
    {
        $this->authorizeAny('manage-compliance', 'view-policy', 'store-policy', 'edit-policy');
        $policies = Policy::with('company')->whereIn('company_id', $this->companyIds() ?: [0])->latest('id')->get();
        $files = PolicyFile::whereIn('policy_id', $policies->pluck('id'))->orderByDesc('version')->get()->groupBy('policy_id');
        $acks = PolicyAcknowledgement::whereIn('policy_id', $policies->pluck('id'))->get()->groupBy('policy_id');
        $headcount = Employee::whereIn('company_id', $this->companyIds() ?: [0])->where('is_active', 1)->whereNull('exit_date')
            ->selectRaw('company_id, count(*) c')->groupBy('company_id')->pluck('c', 'company_id');

        return view('hrms.compliance.policies', compact('policies', 'files', 'acks', 'headcount'));
    }

    public function policyUpload(Request $request, $policyId)
    {
        $this->authorizeAny('manage-compliance', 'edit-policy', 'store-policy');
        $policy = Policy::whereIn('company_id', $this->companyIds() ?: [0])->findOrFail($policyId);
        $request->validate(['file' => 'required|file|max:20480|mimes:pdf,doc,docx', 'change_note' => 'nullable|string|max:191']);
        $version = (int) PolicyFile::where('policy_id', $policy->id)->max('version') + 1;
        $file = $request->file('file');
        PolicyFile::create([
            'policy_id' => $policy->id, 'version' => $version,
            'file_path' => $file->store('policies/' . $policy->id, 'local'),
            'original_name' => $file->getClientOriginalName(), 'change_note' => $request->change_note,
            'uploaded_by' => auth()->id(),
        ]);
        if ($request->boolean('reset_ack')) {
            PolicyAcknowledgement::where('policy_id', $policy->id)->delete();
        }

        return back()->with('hrms_success', __('Handbook v:v uploaded', ['v' => $version]));
    }

    public function policyAcks($policyId)
    {
        $this->authorizeAny('manage-compliance', 'view-policy');
        $policy = Policy::whereIn('company_id', $this->companyIds() ?: [0])->findOrFail($policyId);
        $acks = PolicyAcknowledgement::where('policy_id', $policy->id)->get()->keyBy('user_id');
        $employees = Employee::where('company_id', $policy->company_id)->where('is_active', 1)->whereNull('exit_date')->orderBy('first_name')->get();

        return view('hrms.compliance.policy_acks', compact('policy', 'acks', 'employees'));
    }

    /** Employee side: list policies of own company and acknowledge. */
    public function myPolicies()
    {
        $companyId = auth()->user()->company_id ?: optional(Employee::find(auth()->id()))->company_id;
        $policies = Policy::where('company_id', $companyId)->latest('id')->get();
        $files = PolicyFile::whereIn('policy_id', $policies->pluck('id'))->orderByDesc('version')->get()->groupBy('policy_id');
        $acked = PolicyAcknowledgement::where('user_id', auth()->id())->pluck('acknowledged_at', 'policy_id');

        return view('hrms.compliance.my_policies', compact('policies', 'files', 'acked'));
    }

    public function acknowledge($policyId)
    {
        $companyId = auth()->user()->company_id ?: optional(Employee::find(auth()->id()))->company_id;
        $policy = Policy::where('company_id', $companyId)->findOrFail($policyId);
        PolicyAcknowledgement::firstOrCreate(
            ['policy_id' => $policy->id, 'user_id' => auth()->id()],
            ['acknowledged_at' => now(), 'ip_address' => request()->ip()]
        );

        return back()->with('hrms_success', __('Thank you for acknowledging the policy'));
    }

    public function policyFile($fileId)
    {
        $file = PolicyFile::findOrFail($fileId);
        $policy = Policy::findOrFail($file->policy_id);
        $myCompany = auth()->user()->company_id ?: optional(Employee::find(auth()->id()))->company_id;
        abort_unless((int) $policy->company_id === (int) $myCompany || in_array((int) $policy->company_id, $this->companyIds(), true), 403);
        abort_unless(Storage::disk('local')->exists($file->file_path), 404);

        return Storage::disk('local')->download($file->file_path, $file->original_name);
    }
}
