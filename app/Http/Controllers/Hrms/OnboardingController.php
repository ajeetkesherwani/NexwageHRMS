<?php

namespace App\Http\Controllers\Hrms;

use App\Models\department;
use App\Models\designation;
use App\Models\DocumentTemplate;
use App\Models\Employee;
use App\Models\EmployeeProbation;
use App\Models\OfferLetter;
use App\Models\Onboarding;
use App\Models\OnboardingChecklistTemplate;
use App\Models\OnboardingDocument;
use App\Models\OnboardingTask;
use App\Services\Hrms\TemplateRenderer;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OnboardingController extends HrmsBaseController
{
    // ======================= Offer letters =======================

    public function offers(Request $request)
    {
        $this->authorizeAny('manage-onboarding');
        $offers = $this->scoped(OfferLetter::query(), false)->with(['designation', 'company'])->latest()->get();
        $edit = $request->filled('edit') ? $this->scoped(OfferLetter::query(), false)->find($request->edit) : null;

        return view('hrms.onboarding.offers', [
            'offers' => $offers,
            'edit' => $edit,
            'companies' => $this->companies(),
            'designations' => designation::whereIn('company_id', $this->companyIds() ?: [0])->get(['id', 'designation_name', 'company_id']),
            'departments' => department::whereIn('company_id', $this->companyIds() ?: [0])->get(['id', 'department_name', 'company_id']),
            'templates' => $this->scoped(DocumentTemplate::query())->where('category', 'offer_letter')->where('is_active', 1)->get(),
        ]);
    }

    public function offerSave(Request $request)
    {
        $this->authorizeAny('manage-onboarding');
        $data = $request->validate([
            'company_id' => 'required|integer',
            'template_id' => 'nullable|integer',
            'candidate_name' => 'required|string|max:191',
            'candidate_email' => 'nullable|email|max:191',
            'candidate_phone' => 'nullable|string|max:30',
            'candidate_address' => 'nullable|string',
            'designation_id' => 'nullable|integer',
            'department_id' => 'nullable|integer',
            'designation_title' => 'nullable|string|max:191',
            'annual_ctc' => 'required|numeric|min:0',
            'joining_date' => 'nullable|date',
            'valid_until' => 'nullable|date',
            'probation_months' => 'nullable|integer|min:0|max:36',
        ]);
        abort_unless(in_array((int) $data['company_id'], $this->companyIds(), true), 403);
        $data['probation_months'] = $data['probation_months'] ?? 6;

        $offer = $request->filled('id')
            ? $this->scoped(OfferLetter::query(), false)->findOrFail($request->id)
            : new OfferLetter(['created_by' => auth()->id(), 'status' => 'draft']);
        $offer->fill($data);
        if (!$offer->reference_no) {
            $refYear = !empty($offer->joining_date) ? Carbon::parse($offer->joining_date)->format('Y') : now()->format('Y');
            $offer->reference_no = 'OL/' . $refYear . '/' . str_pad((string) (OfferLetter::max('id') + 1), 4, '0', STR_PAD_LEFT);
        }

        $template = $data['template_id'] ? DocumentTemplate::find($data['template_id']) : null;
        if ($template) {
            $offer->body = TemplateRenderer::render($template->body, TemplateRenderer::offerVars($offer));
        } elseif ($request->filled('body')) {
            $offer->body = $request->input('body');
        }
        $offer->save();

        return redirect()->route('hrms.offers.index')->with('hrms_success', __('Offer letter saved'));
    }

    public function offerBody(Request $request, $id)
    {
        $this->authorizeAny('manage-onboarding');
        $offer = $this->scoped(OfferLetter::query(), false)->findOrFail($id);
        $offer->body = $request->input('body');
        $offer->save();

        return back()->with('hrms_success', __('Letter content updated'));
    }

    public function offerShow($id)
    {
        $this->authorizeAny('manage-onboarding');
        $offer = $this->scoped(OfferLetter::query(), false)->with('company')->findOrFail($id);

        return view('hrms.onboarding.offer_show', compact('offer'));
    }

    public function offerPdf($id)
    {
        $this->authorizeAny('manage-onboarding');
        $offer = $this->scoped(OfferLetter::query(), false)->with('company')->findOrFail($id);

        return Pdf::loadView('hrms.pdf.letter', [
            'company' => $offer->company,
            'title' => __('Offer Letter'),
            'body' => $offer->body,
        ])->download('Offer_Letter_' . Str::slug($offer->candidate_name) . '.pdf');
    }

    public function offerStatus(Request $request, $id)
    {
        $this->authorizeAny('manage-onboarding');
        $request->validate(['status' => 'required|in:draft,sent,accepted,rejected,withdrawn']);
        $offer = $this->scoped(OfferLetter::query(), false)->findOrFail($id);
        $offer->update(['status' => $request->status]);

        if ($request->status === 'accepted' && !Onboarding::where('offer_letter_id', $offer->id)->exists()) {
            $onboarding = $this->createOnboarding([
                'company_id' => $offer->company_id,
                'offer_letter_id' => $offer->id,
                'candidate_name' => $offer->candidate_name,
                'email' => $offer->candidate_email,
                'phone' => $offer->candidate_phone,
                'joining_date' => $offer->joining_date,
            ]);

            return redirect()->route('hrms.onboarding.show', $onboarding->id)
                ->with('hrms_success', __('Offer accepted. Pre-boarding has been started for the candidate.'));
        }

        return back()->with('hrms_success', __('Status updated'));
    }

    public function offerDelete($id)
    {
        $this->authorizeAny('manage-onboarding');
        $this->scoped(OfferLetter::query(), false)->findOrFail($id)->delete();

        return back()->with('hrms_success', __('Deleted'));
    }

    // ======================= Onboarding / pre-boarding =======================

    public function index()
    {
        $this->authorizeAny('manage-onboarding');
        $onboardings = $this->scoped(Onboarding::query(), false)->with(['tasks', 'documents', 'company', 'employee'])->latest()->get();

        return view('hrms.onboarding.index', [
            'onboardings' => $onboardings,
            'companies' => $this->companies(),
            'employees' => $this->employees(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeAny('manage-onboarding');
        $data = $request->validate([
            'company_id' => 'required|integer',
            'employee_id' => 'nullable|integer',
            'candidate_name' => 'required_without:employee_id|nullable|string|max:191',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:30',
            'joining_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);
        abort_unless(in_array((int) $data['company_id'], $this->companyIds(), true), 403);
        if (!empty($data['employee_id'])) {
            $emp = $this->employeeAccessible((int) $data['employee_id']);
            $data['candidate_name'] = $data['candidate_name'] ?: trim($emp->first_name . ' ' . $emp->last_name);
            $data['email'] = $data['email'] ?: $emp->email;
            $data['joining_date'] = $data['joining_date'] ?: $emp->joining_date;
        }
        $onboarding = $this->createOnboarding($data);

        return redirect()->route('hrms.onboarding.show', $onboarding->id)->with('hrms_success', __('Onboarding created'));
    }

    private function createOnboarding(array $data): Onboarding
    {
        $data['access_token'] = Str::random(40);
        $data['created_by'] = auth()->id();
        $data['status'] = 'pre_boarding';
        $onboarding = Onboarding::create($data);

        $items = OnboardingChecklistTemplate::where('is_active', 1)
            ->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $data['company_id']))
            ->orderBy('sort_order')->get();
        foreach ($items as $item) {
            if ($item->is_document) {
                OnboardingDocument::create([
                    'onboarding_id' => $onboarding->id, 'document_name' => $item->title,
                    'is_mandatory' => $item->is_mandatory, 'status' => 'pending',
                ]);
            } else {
                OnboardingTask::create([
                    'onboarding_id' => $onboarding->id, 'title' => $item->title,
                    'category' => $item->category, 'is_mandatory' => $item->is_mandatory,
                ]);
            }
        }

        return $onboarding;
    }

    public function show($id)
    {
        $this->authorizeAny('manage-onboarding');
        $onboarding = $this->scoped(Onboarding::query(), false)->with(['tasks', 'documents', 'company', 'employee', 'offerLetter'])->findOrFail($id);

        return view('hrms.onboarding.show', [
            'onboarding' => $onboarding,
            'employees' => $this->employees($onboarding->company_id),
            'portalUrl' => route('hrms.onboarding.portal', $onboarding->access_token),
        ]);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAny('manage-onboarding');
        $onboarding = $this->scoped(Onboarding::query(), false)->findOrFail($id);
        $data = $request->validate([
            'status' => 'required|in:pre_boarding,in_progress,completed,cancelled',
            'employee_id' => 'nullable|integer',
            'joining_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);
        if (!empty($data['employee_id'])) {
            $this->employeeAccessible((int) $data['employee_id']);
        }
        $onboarding->update($data);

        return back()->with('hrms_success', __('Onboarding updated'));
    }

    public function destroy($id)
    {
        $this->authorizeAny('manage-onboarding');
        $onboarding = $this->scoped(Onboarding::query(), false)->findOrFail($id);
        foreach ($onboarding->documents as $doc) {
            if ($doc->file_path) {
                Storage::disk('local')->delete($doc->file_path);
            }
        }
        $onboarding->tasks()->delete();
        $onboarding->documents()->delete();
        $onboarding->delete();

        return redirect()->route('hrms.onboarding.index')->with('hrms_success', __('Deleted'));
    }

    public function addItem(Request $request, $id)
    {
        $this->authorizeAny('manage-onboarding');
        $onboarding = $this->scoped(Onboarding::query(), false)->findOrFail($id);
        $request->validate(['title' => 'required|string|max:191', 'type' => 'required|in:task,document']);
        if ($request->type === 'document') {
            OnboardingDocument::create(['onboarding_id' => $onboarding->id, 'document_name' => $request->title, 'is_mandatory' => $request->boolean('is_mandatory')]);
        } else {
            OnboardingTask::create(['onboarding_id' => $onboarding->id, 'title' => $request->title, 'category' => $request->input('category', 'general'), 'is_mandatory' => $request->boolean('is_mandatory')]);
        }

        return back()->with('hrms_success', __('Item added'));
    }

    public function toggleTask($taskId)
    {
        $this->authorizeAny('manage-onboarding');
        $task = OnboardingTask::findOrFail($taskId);
        $this->scoped(Onboarding::query(), false)->findOrFail($task->onboarding_id);
        $task->is_completed = !$task->is_completed;
        $task->completed_at = $task->is_completed ? now() : null;
        $task->completed_by = $task->is_completed ? auth()->id() : null;
        $task->save();
        $this->autoProgress($task->onboarding_id);

        return back();
    }

    public function deleteTask($taskId)
    {
        $this->authorizeAny('manage-onboarding');
        $task = OnboardingTask::findOrFail($taskId);
        $this->scoped(Onboarding::query(), false)->findOrFail($task->onboarding_id);
        $task->delete();

        return back();
    }

    public function uploadDocument(Request $request, $docId)
    {
        $this->authorizeAny('manage-onboarding');
        $doc = OnboardingDocument::findOrFail($docId);
        $this->scoped(Onboarding::query(), false)->findOrFail($doc->onboarding_id);
        $this->storeDocumentFile($request, $doc);

        return back()->with('hrms_success', __('Document uploaded'));
    }

    public function verifyDocument(Request $request, $docId)
    {
        $this->authorizeAny('manage-onboarding');
        $request->validate(['status' => 'required|in:verified,rejected,pending']);
        $doc = OnboardingDocument::findOrFail($docId);
        $this->scoped(Onboarding::query(), false)->findOrFail($doc->onboarding_id);
        $doc->update(['status' => $request->status, 'verified_by' => auth()->id(), 'remarks' => $request->remarks]);
        $this->autoProgress($doc->onboarding_id);

        return back()->with('hrms_success', __('Document status updated'));
    }

    public function downloadDocument($docId)
    {
        $this->authorizeAny('manage-onboarding');
        $doc = OnboardingDocument::findOrFail($docId);
        $this->scoped(Onboarding::query(), false)->findOrFail($doc->onboarding_id);
        abort_unless($doc->file_path && Storage::disk('local')->exists($doc->file_path), 404);

        return Storage::disk('local')->download($doc->file_path, $doc->original_name);
    }

    public function deleteDocument($docId)
    {
        $this->authorizeAny('manage-onboarding');
        $doc = OnboardingDocument::findOrFail($docId);
        $this->scoped(Onboarding::query(), false)->findOrFail($doc->onboarding_id);
        if ($doc->file_path) {
            Storage::disk('local')->delete($doc->file_path);
        }
        $doc->delete();

        return back();
    }

    private function storeDocumentFile(Request $request, OnboardingDocument $doc): void
    {
        $request->validate(['file' => 'required|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx']);
        if ($doc->file_path) {
            Storage::disk('local')->delete($doc->file_path);
        }
        $file = $request->file('file');
        $doc->file_path = $file->store('onboarding/' . $doc->onboarding_id, 'local');
        $doc->original_name = $file->getClientOriginalName();
        $doc->status = 'uploaded';
        $doc->uploaded_at = now();
        $doc->save();
    }

    private function autoProgress(int $onboardingId): void
    {
        $o = Onboarding::find($onboardingId);
        if ($o && $o->status === 'pre_boarding') {
            $o->update(['status' => 'in_progress']);
        }
    }

    // ---------- Candidate self-service portal (no login, secured by token) ----------

    public function portal($token)
    {
        $onboarding = Onboarding::with(['documents', 'company'])->where('access_token', $token)->firstOrFail();
        abort_if(in_array($onboarding->status, ['completed', 'cancelled'], true), 410, __('This link has expired.'));

        return view('hrms.onboarding.portal', compact('onboarding'));
    }

    public function portalUpload(Request $request, $token, $docId)
    {
        $onboarding = Onboarding::where('access_token', $token)->firstOrFail();
        abort_if(in_array($onboarding->status, ['completed', 'cancelled'], true), 410);
        $doc = OnboardingDocument::where('onboarding_id', $onboarding->id)->findOrFail($docId);
        abort_if($doc->status === 'verified', 422, __('Already verified'));
        $this->storeDocumentFile($request, $doc);
        $this->autoProgress($onboarding->id);

        return back()->with('hrms_success', __('Thank you! Document uploaded.'));
    }

    // ======================= Checklist templates =======================

    public function checklist(Request $request)
    {
        $this->authorizeAny('manage-onboarding');

        return view('hrms.onboarding.checklist', [
            'items' => $this->scoped(OnboardingChecklistTemplate::query())->orderBy('sort_order')->get(),
            'edit' => $request->filled('edit') ? $this->scoped(OnboardingChecklistTemplate::query())->find($request->edit) : null,
            'companies' => $this->companies(),
        ]);
    }

    public function checklistSave(Request $request)
    {
        $this->authorizeAny('manage-onboarding');
        $data = $request->validate([
            'title' => 'required|string|max:191',
            'category' => 'required|string|max:50',
            'company_id' => 'nullable|integer',
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer',
        ]);
        if (!empty($data['company_id'])) {
            abort_unless(in_array((int) $data['company_id'], $this->companyIds(), true), 403);
        }
        $data['is_mandatory'] = $request->boolean('is_mandatory');
        $data['is_document'] = $request->boolean('is_document');
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = $data['sort_order'] ?? 0;

        $item = $request->filled('id') ? $this->scoped(OnboardingChecklistTemplate::query())->findOrFail($request->id) : new OnboardingChecklistTemplate();
        $item->fill($data)->save();

        return redirect()->route('hrms.checklist.index')->with('hrms_success', __('Saved'));
    }

    public function checklistDelete($id)
    {
        $this->authorizeAny('manage-onboarding');
        $this->scoped(OnboardingChecklistTemplate::query())->findOrFail($id)->delete();

        return back()->with('hrms_success', __('Deleted'));
    }

    // ======================= Probation & confirmation =======================

    public function probations(Request $request)
    {
        $this->authorizeAny('manage-onboarding');
        $rows = $this->scoped(EmployeeProbation::query(), false)->with('employee.designation')->latest()->get();
        $tracked = $rows->pluck('employee_id')->all();

        return view('hrms.onboarding.probation', [
            'rows' => $rows,
            'employees' => $this->employees(),
            'untracked' => $this->employees()->whereNotIn('id', $tracked)->values(),
            'templates' => $this->scoped(DocumentTemplate::query())->where('category', 'confirmation')->where('is_active', 1)->get(),
            'filter' => $request->input('status'),
        ]);
    }

    public function probationStore(Request $request)
    {
        $this->authorizeAny('manage-onboarding');
        $request->validate([
            'employee_ids' => 'required|array|min:1',
            'employee_ids.*' => 'integer',
            'months' => 'required|integer|min:1|max:36',
            'probation_start' => 'nullable|date',
        ]);
        $count = 0;
        foreach ($request->employee_ids as $empId) {
            $emp = $this->employeeAccessible((int) $empId);
            if (EmployeeProbation::where('employee_id', $emp->id)->whereIn('status', ['on_probation', 'extended'])->exists()) {
                continue;
            }
            $start = Carbon::parse($request->probation_start ?: ($emp->joining_date ?: now()));
            EmployeeProbation::create([
                'company_id' => $emp->company_id,
                'employee_id' => $emp->id,
                'probation_start' => $start->toDateString(),
                'probation_end' => $start->copy()->addMonthsNoOverflow((int) $request->months)->subDay()->toDateString(),
                'status' => 'on_probation',
            ]);
            $count++;
        }

        return back()->with('hrms_success', __(':n employee(s) placed on probation', ['n' => $count]));
    }

    public function probationDecide(Request $request, $id)
    {
        $this->authorizeAny('manage-onboarding');
        $p = $this->scoped(EmployeeProbation::query(), false)->with('employee')->findOrFail($id);
        $request->validate([
            'action' => 'required|in:confirm,extend,terminate,reopen',
            'extended_till' => 'required_if:action,extend|nullable|date',
            'confirmation_date' => 'nullable|date',
            'review_notes' => 'nullable|string',
            'template_id' => 'nullable|integer',
        ]);
        $p->review_notes = $request->review_notes ?: $p->review_notes;
        $p->decided_by = auth()->id();

        switch ($request->action) {
            case 'confirm':
                $p->status = 'confirmed';
                $p->confirmation_date = $request->confirmation_date ?: now()->toDateString();
                $tpl = $request->template_id ? DocumentTemplate::find($request->template_id)
                    : $this->scoped(DocumentTemplate::query())->where('category', 'confirmation')->where('is_active', 1)->first();
                if ($tpl && $p->employee) {
                    $p->letter_body = TemplateRenderer::render($tpl->body, TemplateRenderer::employeeVars($p->employee, [
                        'confirmation_date' => TemplateRenderer::date($p->confirmation_date),
                    ]));
                }
                break;
            case 'extend':
                $p->status = 'extended';
                $p->extended_till = $request->extended_till;
                break;
            case 'terminate':
                $p->status = 'terminated';
                break;
            case 'reopen':
                $p->status = $p->extended_till ? 'extended' : 'on_probation';
                $p->confirmation_date = null;
                break;
        }
        $p->save();

        return back()->with('hrms_success', __('Probation updated'));
    }

    public function probationLetter($id)
    {
        $this->authorizeAny('manage-onboarding');
        $p = $this->scoped(EmployeeProbation::query(), false)->with('employee.company')->findOrFail($id);
        abort_unless($p->letter_body, 404, __('No confirmation letter generated yet.'));

        return Pdf::loadView('hrms.pdf.letter', [
            'company' => $p->employee->company ?? null,
            'title' => __('Confirmation Letter'),
            'body' => $p->letter_body,
        ])->download('Confirmation_Letter_' . ($p->employee->staff_id ?? $p->employee_id) . '.pdf');
    }

    public function probationDelete($id)
    {
        $this->authorizeAny('manage-onboarding');
        $this->scoped(EmployeeProbation::query(), false)->findOrFail($id)->delete();

        return back()->with('hrms_success', __('Deleted'));
    }

    // ======================= Digital ID card =======================

    public function idCards(Request $request)
    {
        $this->authorizeAny('manage-onboarding');
        $companyId = $request->integer('company_id') ?: null;

        return view('hrms.onboarding.id_cards', [
            'companies' => $this->companies(),
            'employees' => Employee::with(['designation', 'department', 'company', 'user'])
                ->whereIn('id', $this->employees($companyId)->pluck('id'))->get(),
            'companyId' => $companyId,
        ]);
    }

    public function idCard($employeeId)
    {
        $employee = Employee::with(['designation', 'department', 'company', 'user'])->findOrFail($employeeId);
        if ((int) auth()->id() !== (int) $employee->id) {
            $this->authorizeAny('manage-onboarding');
            $this->assertRecordAccessible($employee);
        }

        return view('hrms.onboarding.id_card_print', ['employees' => collect([$employee])]);
    }

    public function myIdCard()
    {
        return $this->idCard(auth()->id());
    }

    // ======================= Employee Self-Service (Offer, Docs, Probation) =======================

    protected function myEmployeeOnboardingsQuery()
    {
        $userId = (int) auth()->id();
        $employee = Employee::find($userId);

        return Onboarding::where(function ($q) use ($userId, $employee) {
            $q->where('employee_id', $userId);
            if ($employee && $employee->email) {
                $q->orWhere(function ($eq) use ($employee) {
                    $eq->whereRaw('LOWER(email) = ?', [strtolower(trim((string) $employee->email))])
                        ->when($employee->company_id, fn ($cq) => $cq->where('company_id', $employee->company_id));
                });
            }
        });
    }

    protected function myEmployeeOffersQuery()
    {
        $userId = (int) auth()->id();
        $employee = Employee::find($userId);
        $linkedOfferIds = $this->myEmployeeOnboardingsQuery()
            ->whereNotNull('offer_letter_id')
            ->pluck('offer_letter_id')
            ->all();

        return OfferLetter::with(['company', 'designation', 'department'])
            ->where(function ($q) use ($linkedOfferIds, $employee) {
                if (!empty($linkedOfferIds)) {
                    $q->whereIn('id', $linkedOfferIds);
                } else {
                    $q->whereRaw('1 = 0');
                }
                if ($employee && $employee->email) {
                    $q->orWhere(function ($eq) use ($employee) {
                        $eq->whereRaw('LOWER(candidate_email) = ?', [strtolower(trim((string) $employee->email))])
                            ->when($employee->company_id, fn ($cq) => $cq->where('company_id', $employee->company_id));
                    });
                }
            });
    }

    public function myOffers()
    {
        $offers = $this->myEmployeeOffersQuery()->latest()->get();
        return view('hrms.onboarding.my_offers', compact('offers'));
    }

    public function myOfferPdf($id)
    {
        $offer = $this->myEmployeeOffersQuery()->findOrFail($id);

        return Pdf::loadView('hrms.pdf.letter', [
            'company' => $offer->company,
            'title' => __('Offer Letter'),
            'body' => $offer->body,
        ])->download('Offer_Letter_' . Str::slug($offer->candidate_name) . '.pdf');
    }

    public function myOnboarding()
    {
        $onboardings = $this->myEmployeeOnboardingsQuery()
            ->with(['documents', 'tasks', 'company', 'offerLetter'])
            ->latest()
            ->get();

        return view('hrms.onboarding.my_documents', compact('onboardings'));
    }

    public function myUploadDocument(Request $request, $docId)
    {
        $doc = OnboardingDocument::with('onboarding')->findOrFail($docId);
        $allowed = $doc->onboarding && $this->myEmployeeOnboardingsQuery()->where('id', $doc->onboarding_id)->exists();
        abort_unless($allowed, 403);

        $this->storeDocumentFile($request, $doc);
        $this->autoProgress($doc->onboarding_id);

        return back()->with('hrms_success', __('Document uploaded successfully.'));
    }

    public function myAddDocument(Request $request)
    {
        $request->validate([
            'onboarding_id' => 'required|integer|exists:onboardings,id',
            'document_name' => 'required|string|max:255',
            'file' => 'required|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx',
        ]);

        $onboarding = $this->myEmployeeOnboardingsQuery()
            ->where('id', (int) $request->onboarding_id)
            ->firstOrFail();

        $doc = OnboardingDocument::create([
            'onboarding_id' => $onboarding->id,
            'document_name' => $request->document_name,
            'is_mandatory' => false,
            'status' => 'pending',
        ]);

        $this->storeDocumentFile($request, $doc);
        $this->autoProgress($onboarding->id);

        return back()->with('hrms_success', __('Document uploaded successfully.'));
    }

    public function myDownloadDocument($docId)
    {
        $doc = OnboardingDocument::with('onboarding')->findOrFail($docId);
        $allowed = $doc->onboarding && $this->myEmployeeOnboardingsQuery()->where('id', $doc->onboarding_id)->exists();
        abort_unless($allowed, 403);
        abort_unless($doc->file_path && Storage::disk('local')->exists($doc->file_path), 404);

        return Storage::disk('local')->download($doc->file_path, $doc->original_name);
    }

    public function myProbation()
    {
        $probations = EmployeeProbation::with(['employee.company', 'employee.designation', 'employee.department'])
            ->where('employee_id', auth()->id())
            ->latest()
            ->get();

        return view('hrms.onboarding.my_probation', compact('probations'));
    }

    public function myProbationLetter($id)
    {
        $p = EmployeeProbation::with('employee.company')
            ->where('employee_id', auth()->id())
            ->findOrFail($id);
        abort_unless($p->letter_body, 404, __('No confirmation letter generated yet.'));

        return Pdf::loadView('hrms.pdf.letter', [
            'company' => $p->employee->company ?? null,
            'title' => __('Confirmation Letter'),
            'body' => $p->letter_body,
        ])->download('Confirmation_Letter_' . ($p->employee->staff_id ?? $p->employee_id) . '.pdf');
    }

    public function idCardsPrint(Request $request)
    {
        $this->authorizeAny('manage-onboarding');
        $ids = collect($request->input('employee_ids', []))->map(fn ($i) => (int) $i)->all();
        $employees = Employee::with(['designation', 'department', 'company', 'user'])
            ->whereIn('id', $ids)->whereIn('company_id', $this->companyIds() ?: [0])->get();

        return view('hrms.onboarding.id_card_print', compact('employees'));
    }
}
