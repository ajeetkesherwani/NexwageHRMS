<?php

namespace App\Http\Controllers\Hrms;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\ComplianceEvent;
use App\Models\DocumentAuditTrail;
use App\Models\DocumentTemplate;
use App\Models\Employee;
use App\Models\EmployeeProbation;
use App\Models\ManagedDocument;
use App\Models\ManagedDocumentVersion;
use App\Services\Hrms\TemplateRenderer;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentAssetController extends HrmsBaseController
{
    public const TEMPLATE_CATEGORIES = [
        'offer_letter' => 'Offer Letter', 'appointment' => 'Appointment Letter', 'nda' => 'NDA',
        'confirmation' => 'Confirmation Letter', 'experience' => 'Experience Letter', 'relieving' => 'Relieving Letter',
        'increment' => 'Increment Letter', 'other' => 'Other',
    ];

    // ======================= Document templates =======================

    public function templates(Request $request)
    {
        $this->authorizeAny('manage-document-templates');

        return view('hrms.documents.templates', [
            'templates' => $this->scoped(DocumentTemplate::query())->latest()->get(),
            'edit' => $request->filled('edit') ? $this->scoped(DocumentTemplate::query())->find($request->edit) : null,
            'companies' => $this->companies(),
            'categories' => self::TEMPLATE_CATEGORIES,
            'placeholders' => TemplateRenderer::PLACEHOLDERS,
            'employees' => $this->employees(),
        ]);
    }

    public function templateSave(Request $request)
    {
        $this->authorizeAny('manage-document-templates');
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'category' => 'required|in:' . implode(',', array_keys(self::TEMPLATE_CATEGORIES)),
            'company_id' => 'nullable|integer',
            'subject' => 'nullable|string|max:191',
            'body' => 'required|string',
        ]);
        if (!empty($data['company_id'])) {
            abort_unless(in_array((int) $data['company_id'], $this->companyIds(), true), 403);
        }
        $data['is_active'] = $request->boolean('is_active', true);
        $tpl = $request->filled('id') ? $this->scoped(DocumentTemplate::query())->findOrFail($request->id) : new DocumentTemplate(['created_by' => auth()->id()]);
        $tpl->fill($data)->save();

        return redirect()->route('hrms.templates.index')->with('hrms_success', __('Template saved'));
    }

    public function templateDelete($id)
    {
        $this->authorizeAny('manage-document-templates');
        $this->scoped(DocumentTemplate::query())->findOrFail($id)->delete();

        return back()->with('hrms_success', __('Deleted'));
    }

    /** Generate a letter (NDA, experience, etc.) for an employee as PDF. */
    public function templateGenerate(Request $request)
    {
        $this->authorizeAny('manage-document-templates');
        $request->validate(['template_id' => 'required|integer', 'employee_id' => 'required|integer']);
        $tpl = $this->scoped(DocumentTemplate::query())->findOrFail($request->template_id);
        $emp = $this->employeeAccessible((int) $request->employee_id);
        $body = TemplateRenderer::render($tpl->body, TemplateRenderer::employeeVars($emp));
        $pdf = Pdf::loadView('hrms.pdf.letter', ['company' => $emp->company, 'title' => $tpl->subject ?: $tpl->name, 'body' => $body]);
        $fileName = Str::slug($tpl->name) . '_' . ($emp->staff_id ?: $emp->id) . '.pdf';

        if ($request->boolean('save_to_library')) {
            $doc = ManagedDocument::create([
                'company_id' => $emp->company_id, 'employee_id' => $emp->id, 'title' => $tpl->name,
                'category' => self::TEMPLATE_CATEGORIES[$tpl->category] ?? 'Letter', 'created_by' => auth()->id(),
            ]);
            $path = 'document_library/' . $doc->id . '/v1_' . $fileName;
            Storage::disk('local')->put($path, $pdf->output());
            $this->addVersion($doc, $path, $fileName, 'application/pdf', strlen($pdf->output()), __('Generated from template'));
            $this->trail($doc, 'created', 1, __('Generated from template :t', ['t' => $tpl->name]));
        }

        return $pdf->download($fileName);
    }

    // ======================= Asset assignment & return =======================

    public function assets(Request $request)
    {
        $this->authorizeAny('manage-asset-assignments');
        $q = $this->scoped(AssetAssignment::query(), false)->with(['asset', 'employee']);
        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }
        if ($request->filled('employee_id')) {
            $q->where('employee_id', $request->employee_id);
        }
        if ($request->filled('from')) {
            $q->whereDate('assigned_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $q->whereDate('assigned_date', '<=', $request->to);
        }
        $rows = $q->latest('assigned_date')->get();

        if ($request->input('export') === 'csv') {
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Asset', 'Code', 'Serial', 'Employee', 'Assigned', 'Expected Return', 'Returned', 'Condition (Out)', 'Condition (In)', 'Status', 'Remarks']);
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->asset->asset_name ?? '', $r->asset->asset_code ?? '', $r->asset->serial_number ?? '',
                        trim(($r->employee->first_name ?? '') . ' ' . ($r->employee->last_name ?? '')),
                        $r->assigned_date, $r->expected_return_date, $r->returned_date,
                        $r->condition_on_assign, $r->condition_on_return, $r->status, $r->remarks,
                    ]);
                }
                fclose($out);
            }, 'asset_assignment_report_' . now()->format('Ymd') . '.csv');
        }

        $assets = Asset::whereIn('company_id', $this->companyIds() ?: [0])->orderBy('asset_name')->get();
        $busy = AssetAssignment::where('status', 'assigned')->pluck('asset_id')->all();

        return view('hrms.assets.assignments', [
            'rows' => $rows,
            'assets' => $assets,
            'freeAssets' => $assets->whereNotIn('id', $busy)->values(),
            'employees' => $this->employees(),
            'summary' => [
                'total' => $assets->count(),
                'assigned' => count(array_unique($busy)),
                'overdue' => $rows->where('status', 'assigned')->filter(fn ($r) => $r->expected_return_date && Carbon::parse($r->expected_return_date)->isPast())->count(),
                'lost' => $rows->whereIn('status', ['lost', 'damaged'])->count(),
            ],
        ]);
    }

    public function assetAssign(Request $request)
    {
        $this->authorizeAny('manage-asset-assignments');
        $data = $request->validate([
            'asset_id' => 'required|integer',
            'employee_id' => 'required|integer',
            'assigned_date' => 'required|date',
            'expected_return_date' => 'nullable|date|after_or_equal:assigned_date',
            'condition_on_assign' => 'nullable|string|max:100',
            'remarks' => 'nullable|string',
        ]);
        $asset = Asset::whereIn('company_id', $this->companyIds() ?: [0])->findOrFail($data['asset_id']);
        $emp = $this->employeeAccessible((int) $data['employee_id']);
        abort_if(AssetAssignment::where('asset_id', $asset->id)->where('status', 'assigned')->exists(), 422, __('Asset is already assigned. Mark it returned first.'));

        DB::transaction(function () use ($data, $asset, $emp) {
            AssetAssignment::create($data + ['company_id' => $asset->company_id, 'status' => 'assigned', 'assigned_by' => auth()->id()]);
            // keep existing Assets module in sync
            $asset->update(['employee_id' => $emp->id]);
        });

        return back()->with('hrms_success', __('Asset assigned'));
    }

    public function assetReturn(Request $request, $id)
    {
        $this->authorizeAny('manage-asset-assignments');
        $row = $this->scoped(AssetAssignment::query(), false)->findOrFail($id);
        $data = $request->validate([
            'returned_date' => 'required|date',
            'status' => 'required|in:returned,lost,damaged',
            'condition_on_return' => 'nullable|string|max:100',
            'remarks' => 'nullable|string',
        ]);
        $row->update($data + ['received_by' => auth()->id()]);

        return back()->with('hrms_success', __('Asset return recorded'));
    }

    public function assetAssignmentDelete($id)
    {
        $this->authorizeAny('manage-asset-assignments');
        $this->scoped(AssetAssignment::query(), false)->findOrFail($id)->delete();

        return back()->with('hrms_success', __('Deleted'));
    }

    // ======================= Document library (version control + audit trail) =======================

    public function library(Request $request)
    {
        $this->authorizeAny('manage-document-library');
        $q = $this->scoped(ManagedDocument::query(), false)->with(['employee', 'versions']);
        if ($request->boolean('trashed')) {
            $q->onlyTrashed();
        }
        if ($request->filled('employee_id')) {
            $q->where('employee_id', $request->employee_id);
        }
        if ($request->filled('q')) {
            $q->where('title', 'like', '%' . $request->q . '%');
        }

        return view('hrms.documents.library', [
            'docs' => $q->latest()->get(),
            'companies' => $this->companies(),
            'employees' => $this->employees(),
            'trashed' => $request->boolean('trashed'),
        ]);
    }

    public function libraryStore(Request $request)
    {
        $this->authorizeAny('manage-document-library');
        $data = $request->validate([
            'company_id' => 'required|integer',
            'employee_id' => 'nullable|integer',
            'title' => 'required|string|max:191',
            'category' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'expiry_date' => 'nullable|date',
            'reminder_days' => 'nullable|integer|min:0|max:365',
            'file' => 'required|file|max:20480',
        ]);
        abort_unless(in_array((int) $data['company_id'], $this->companyIds(), true), 403);
        if (!empty($data['employee_id'])) {
            $this->employeeAccessible((int) $data['employee_id']);
        }
        $file = $request->file('file');
        unset($data['file']);
        $data['reminder_days'] = $data['reminder_days'] ?? 30;
        $doc = ManagedDocument::create($data + ['created_by' => auth()->id()]);
        $this->storeVersion($doc, $file, __('Initial upload'));
        $this->trail($doc, 'created', 1, $file->getClientOriginalName());

        return redirect()->route('hrms.library.show', $doc->id)->with('hrms_success', __('Document uploaded'));
    }

    public function libraryShow($id)
    {
        $this->authorizeAny('manage-document-library');
        $doc = $this->scoped(ManagedDocument::query(), false)->withTrashed()->with(['versions.uploader', 'trails.user', 'employee'])->findOrFail($id);

        return view('hrms.documents.library_show', ['doc' => $doc, 'employees' => $this->employees($doc->company_id)]);
    }

    public function libraryUpdate(Request $request, $id)
    {
        $this->authorizeAny('manage-document-library');
        $doc = $this->scoped(ManagedDocument::query(), false)->findOrFail($id);
        $data = $request->validate([
            'title' => 'required|string|max:191',
            'category' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'expiry_date' => 'nullable|date',
            'reminder_days' => 'nullable|integer|min:0|max:365',
        ]);
        $changes = collect($data)->filter(fn ($v, $k) => (string) $doc->{$k} !== (string) $v)->keys()->implode(', ');
        $doc->update($data);
        if ($changes) {
            $this->trail($doc, 'updated', $doc->current_version, __('Changed: :c', ['c' => $changes]));
        }

        return back()->with('hrms_success', __('Updated'));
    }

    public function libraryNewVersion(Request $request, $id)
    {
        $this->authorizeAny('manage-document-library');
        $doc = $this->scoped(ManagedDocument::query(), false)->findOrFail($id);
        $request->validate(['file' => 'required|file|max:20480', 'change_note' => 'nullable|string|max:191']);
        $v = $this->storeVersion($doc, $request->file('file'), $request->change_note);
        $this->trail($doc, 'version_uploaded', $v->version, $request->change_note);

        return back()->with('hrms_success', __('New version uploaded (v:v)', ['v' => $v->version]));
    }

    public function libraryRestoreVersion($id, $versionId)
    {
        $this->authorizeAny('manage-document-library');
        $doc = $this->scoped(ManagedDocument::query(), false)->findOrFail($id);
        $old = ManagedDocumentVersion::where('managed_document_id', $doc->id)->findOrFail($versionId);
        abort_unless(Storage::disk('local')->exists($old->file_path), 404);
        $next = $doc->current_version + 1;
        $path = 'document_library/' . $doc->id . '/v' . $next . '_' . basename($old->file_path);
        Storage::disk('local')->copy($old->file_path, $path);
        $this->addVersion($doc, $path, $old->original_name, $old->mime_type, $old->file_size, __('Restored from v:v', ['v' => $old->version]));
        $this->trail($doc, 'restored', $next, __('Restored from v:v', ['v' => $old->version]));

        return back()->with('hrms_success', __('Version restored as v:v', ['v' => $next]));
    }

    public function libraryDownload($id, $versionId = null)
    {
        $this->authorizeAny('manage-document-library');
        $doc = $this->scoped(ManagedDocument::query(), false)->withTrashed()->findOrFail($id);
        $v = $versionId
            ? ManagedDocumentVersion::where('managed_document_id', $doc->id)->findOrFail($versionId)
            : ManagedDocumentVersion::where('managed_document_id', $doc->id)->orderByDesc('version')->firstOrFail();
        abort_unless(Storage::disk('local')->exists($v->file_path), 404);
        $this->trail($doc, 'downloaded', $v->version);

        return Storage::disk('local')->download($v->file_path, $v->original_name ?: basename($v->file_path));
    }

    public function libraryDelete($id)
    {
        $this->authorizeAny('manage-document-library');
        $doc = $this->scoped(ManagedDocument::query(), false)->findOrFail($id);
        $this->trail($doc, 'deleted', $doc->current_version);
        $doc->delete(); // soft delete, files are kept for audit

        return redirect()->route('hrms.library.index')->with('hrms_success', __('Moved to trash'));
    }

    public function libraryUndelete($id)
    {
        $this->authorizeAny('manage-document-library');
        $doc = $this->scoped(ManagedDocument::query(), false)->onlyTrashed()->findOrFail($id);
        $doc->restore();
        $this->trail($doc, 'restored', $doc->current_version, __('Restored from trash'));

        return redirect()->route('hrms.library.show', $doc->id)->with('hrms_success', __('Restored'));
    }

    private function storeVersion(ManagedDocument $doc, $file, ?string $note): ManagedDocumentVersion
    {
        $next = $doc->current_version + 1;
        $safe = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('document_library/' . $doc->id, 'v' . $next . '_' . $safe, 'local');

        return $this->addVersion($doc, $path, $file->getClientOriginalName(), $file->getClientMimeType(), $file->getSize(), $note);
    }

    private function addVersion(ManagedDocument $doc, string $path, ?string $name, ?string $mime, $size, ?string $note): ManagedDocumentVersion
    {
        $next = $doc->current_version + 1;
        $v = ManagedDocumentVersion::create([
            'managed_document_id' => $doc->id, 'version' => $next, 'file_path' => $path, 'original_name' => $name,
            'mime_type' => $mime, 'file_size' => (int) $size, 'change_note' => $note, 'uploaded_by' => auth()->id(),
        ]);
        $doc->update(['current_version' => $next]);

        return $v;
    }

    private function trail(ManagedDocument $doc, string $action, ?int $version = null, ?string $details = null): void
    {
        DocumentAuditTrail::create([
            'managed_document_id' => $doc->id, 'user_id' => auth()->id(), 'action' => $action,
            'version' => $version, 'details' => $details, 'ip_address' => request()->ip(),
        ]);
    }

    // ======================= Expiry & renewal tracker =======================

    public function expiry(Request $request)
    {
        $this->authorizeAny('view-expiry-tracker');
        $days = max(1, min(365, $request->integer('days') ?: 60));

        return view('hrms.documents.expiry', [
            'items' => self::collectExpiring($this->companyIds(), $days),
            'days' => $days,
        ]);
    }

    /** Shared by the tracker page and the daily reminder command. */
    public static function collectExpiring(array $companyIds, int $days)
    {
        $until = Carbon::today()->addDays($days)->toDateString();
        $ids = $companyIds ?: [0];
        $empIds = Employee::whereIn('company_id', $ids)->pluck('id');
        $name = fn ($e) => $e ? trim($e->first_name . ' ' . $e->last_name) : '';
        $items = collect();

        if (Schema::hasTable('employee_documents')) {
            foreach (\App\Models\EmployeeDocument::with('employee')->whereIn('employee_id', $empIds)->whereNotNull('expiry_date')->where('expiry_date', '<=', $until)->get() as $d) {
                $items->push(['type' => 'Employee Document', 'title' => $d->document_title, 'owner' => $name($d->employee), 'date' => $d->getRawOriginal('expiry_date'), 'company_id' => $d->employee->company_id ?? null]);
            }
        }
        if (Schema::hasTable('employee_immigrations')) {
            foreach (\App\Models\EmployeeImmigration::with('employee')->whereIn('employee_id', $empIds)->whereNotNull('expiry_date')->where('expiry_date', '<=', $until)->get() as $d) {
                $items->push(['type' => 'Immigration / Passport / Visa', 'title' => $d->document_number, 'owner' => $name($d->employee), 'date' => $d->getRawOriginal('expiry_date'), 'company_id' => $d->employee->company_id ?? null]);
            }
        }
        if (Schema::hasTable('official_documents')) {
            foreach (\App\Models\OfficialDocument::whereIn('company_id', $ids)->whereNotNull('expiry_date')->where('expiry_date', '<=', $until)->get() as $d) {
                $items->push(['type' => 'Official Document', 'title' => $d->document_title, 'owner' => __('Company'), 'date' => $d->getRawOriginal('expiry_date'), 'company_id' => $d->company_id]);
            }
        }
        foreach (ManagedDocument::with('employee')->whereIn('company_id', $ids)->whereNotNull('expiry_date')->where('expiry_date', '<=', $until)->get() as $d) {
            $items->push(['type' => 'Document Library', 'title' => $d->title, 'owner' => $d->employee ? $name($d->employee) : __('Company'), 'date' => $d->expiry_date, 'company_id' => $d->company_id, 'link' => route('hrms.library.show', $d->id)]);
        }
        foreach (Asset::with('employee')->whereIn('company_id', $ids)->whereNotNull('warranty_date')->where('warranty_date', '<=', $until)->get() as $a) {
            $items->push(['type' => 'Asset Warranty', 'title' => $a->asset_name . ($a->asset_code ? ' (' . $a->asset_code . ')' : ''), 'owner' => $a->employee ? $name($a->employee) : '-', 'date' => $a->getRawOriginal('warranty_date'), 'company_id' => $a->company_id]);
        }
        foreach (EmployeeProbation::with('employee')->whereIn('company_id', $ids)->whereIn('status', ['on_probation', 'extended'])->get() as $p) {
            $end = $p->extended_till ?: $p->probation_end;
            if ($end <= $until) {
                $items->push(['type' => 'Probation End', 'title' => __('Confirmation due'), 'owner' => $name($p->employee), 'date' => $end, 'company_id' => $p->company_id, 'link' => route('hrms.probation.index')]);
            }
        }
        foreach (ComplianceEvent::where(fn ($q) => $q->whereIn('company_id', $ids)->orWhereNull('company_id'))->where('status', 'pending')->where('due_date', '<=', $until)->get() as $c) {
            $items->push(['type' => 'Compliance (' . $c->category . ')', 'title' => $c->title, 'owner' => $c->company_id ? '' : __('All branches'), 'date' => $c->due_date, 'company_id' => $c->company_id, 'link' => route('hrms.compliance.index')]);
        }

        return $items->map(function ($i) {
            try {
                $d = Carbon::parse($i['date']);
            } catch (\Throwable $e) {
                return null;
            }
            $i['date'] = $d->toDateString();
            $i['days_left'] = Carbon::today()->diffInDays($d, false);

            return $i;
        })->filter()->sortBy('date')->values();
    }
}
