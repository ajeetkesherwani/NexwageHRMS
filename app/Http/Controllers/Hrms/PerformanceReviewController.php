<?php

namespace App\Http\Controllers\Hrms;

use App\Models\AppraisalCycle;
use App\Models\AppraisalParticipant;
use App\Models\designation;
use App\Models\Employee;
use App\Models\GoalTracking;
use App\Models\IncrementRecommendation;
use App\Models\PerformanceReview;
use App\Models\Promotion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Appraisal workflow: Self review -> Peer review -> Manager review -> HR review -> Completed.
 */
class PerformanceReviewController extends HrmsBaseController
{
    public const STAGES = [
        'self_review' => 'Self Review',
        'peer_review' => 'Peer Review',
        'manager_review' => 'Manager Review',
        'hr_review' => 'HR Review',
        'completed' => 'Completed',
    ];

    // ======================= Cycles =======================

    public function cycles(Request $request)
    {
        $this->authorizeAny('manage-performance-reviews');

        return view('hrms.performance.cycles', [
            'cycles' => $this->scoped(AppraisalCycle::query(), false)->withCount('participants')->with('company')->latest()->get(),
            'edit' => $request->filled('edit') ? $this->scoped(AppraisalCycle::query(), false)->find($request->edit) : null,
            'companies' => $this->companies(),
        ]);
    }

    public function cycleSave(Request $request)
    {
        $this->authorizeAny('manage-performance-reviews');
        $data = $request->validate([
            'company_id' => 'required|integer',
            'name' => 'required|string|max:191',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'self_review_due' => 'nullable|date',
            'peer_review_due' => 'nullable|date',
            'manager_review_due' => 'nullable|date',
            'criteria_text' => 'nullable|string',
            'status' => 'required|in:draft,active,closed',
        ]);
        abort_unless(in_array((int) $data['company_id'], $this->companyIds(), true), 403);
        $criteria = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string) ($data['criteria_text'] ?? ''))), 'strlen'));
        unset($data['criteria_text']);
        $data['criteria'] = $criteria ?: null;

        $cycle = $request->filled('id') ? $this->scoped(AppraisalCycle::query(), false)->findOrFail($request->id) : new AppraisalCycle(['created_by' => auth()->id()]);
        $cycle->fill($data)->save();

        return redirect()->route('hrms.performance.cycle', $cycle->id)->with('hrms_success', __('Appraisal cycle saved'));
    }

    public function cycleDelete($id)
    {
        $this->authorizeAny('manage-performance-reviews');
        $cycle = $this->scoped(AppraisalCycle::query(), false)->findOrFail($id);
        DB::transaction(function () use ($cycle) {
            PerformanceReview::where('cycle_id', $cycle->id)->delete();
            AppraisalParticipant::where('cycle_id', $cycle->id)->delete();
            $cycle->delete();
        });

        return redirect()->route('hrms.performance.cycles')->with('hrms_success', __('Deleted'));
    }

    public function cycleShow($id)
    {
        $this->authorizeAny('manage-performance-reviews');
        $cycle = $this->scoped(AppraisalCycle::query(), false)->findOrFail($id);
        $participants = AppraisalParticipant::with(['employee.designation', 'manager', 'reviews.reviewer'])
            ->where('cycle_id', $cycle->id)->get();
        $employees = $this->employees($cycle->company_id);

        return view('hrms.performance.cycle_show', [
            'cycle' => $cycle,
            'participants' => $participants,
            'employees' => $employees,
            'available' => $employees->whereNotIn('id', $participants->pluck('employee_id'))->values(),
            'stages' => self::STAGES,
        ]);
    }

    public function addParticipants(Request $request, $id)
    {
        $this->authorizeAny('manage-performance-reviews');
        $cycle = $this->scoped(AppraisalCycle::query(), false)->findOrFail($id);
        $request->validate(['employee_ids' => 'required|array|min:1']);

        foreach ($request->employee_ids as $empId) {
            $emp = Employee::where('company_id', $cycle->company_id)->find((int) $empId);
            if (!$emp || AppraisalParticipant::where('cycle_id', $cycle->id)->where('employee_id', $emp->id)->exists()) {
                continue;
            }
            $managerId = $emp->reporting_to && Employee::whereKey($emp->reporting_to)->exists() ? (int) $emp->reporting_to : null;
            $p = AppraisalParticipant::create([
                'cycle_id' => $cycle->id, 'company_id' => $cycle->company_id, 'employee_id' => $emp->id,
                'manager_id' => $managerId, 'stage' => 'self_review',
            ]);
            $this->makeReview($p, $emp->id, 'self');
            if ($managerId) {
                $this->makeReview($p, $managerId, 'manager');
            }
        }

        return back()->with('hrms_success', __('Participants added'));
    }

    public function updateParticipant(Request $request, $participantId)
    {
        $this->authorizeAny('manage-performance-reviews');
        $p = AppraisalParticipant::findOrFail($participantId);
        $this->scoped(AppraisalCycle::query(), false)->findOrFail($p->cycle_id);
        $data = $request->validate([
            'manager_id' => 'nullable|integer',
            'peer_ids' => 'nullable|array',
            'stage' => 'nullable|in:' . implode(',', array_keys(self::STAGES)),
        ]);

        if ($request->has('manager_id') && (int) $request->manager_id !== (int) $p->manager_id) {
            PerformanceReview::where('participant_id', $p->id)->where('review_type', 'manager')->where('status', 'pending')->delete();
            $p->manager_id = $request->manager_id ?: null;
            if ($p->manager_id) {
                $this->makeReview($p, (int) $p->manager_id, 'manager');
            }
        }
        foreach ((array) $request->input('peer_ids', []) as $peerId) {
            if ((int) $peerId !== (int) $p->employee_id) {
                $this->makeReview($p, (int) $peerId, 'peer');
            }
        }
        if (!empty($data['stage'])) {
            $p->stage = $data['stage'];
        }
        $p->save();
        $this->recalculate($p);

        return back()->with('hrms_success', __('Participant updated'));
    }

    public function removeParticipant($participantId)
    {
        $this->authorizeAny('manage-performance-reviews');
        $p = AppraisalParticipant::findOrFail($participantId);
        $this->scoped(AppraisalCycle::query(), false)->findOrFail($p->cycle_id);
        PerformanceReview::where('participant_id', $p->id)->delete();
        $p->delete();

        return back()->with('hrms_success', __('Removed'));
    }

    public function hrFinalize(Request $request, $participantId)
    {
        $this->authorizeAny('manage-performance-reviews');
        $p = AppraisalParticipant::findOrFail($participantId);
        $this->scoped(AppraisalCycle::query(), false)->findOrFail($p->cycle_id);
        $data = $request->validate(['final_rating' => 'required|numeric|min:0|max:5', 'hr_comments' => 'nullable|string']);
        $p->update($data + ['stage' => 'completed']);

        return back()->with('hrms_success', __('Appraisal finalized'));
    }

    private function makeReview(AppraisalParticipant $p, int $reviewerId, string $type): void
    {
        PerformanceReview::firstOrCreate(
            ['participant_id' => $p->id, 'reviewer_id' => $reviewerId, 'review_type' => $type],
            ['cycle_id' => $p->cycle_id, 'employee_id' => $p->employee_id, 'status' => 'pending']
        );
    }

    /** Recompute averages and auto-advance the workflow stage. */
    private function recalculate(AppraisalParticipant $p): void
    {
        $reviews = PerformanceReview::where('participant_id', $p->id)->get();
        foreach (['self', 'peer', 'manager'] as $type) {
            $sub = $reviews->where('review_type', $type)->where('status', 'submitted');
            $p->{$type . '_rating'} = $sub->count() ? round($sub->avg('overall_rating'), 2) : null;
        }

        if ($p->stage !== 'completed') {
            $pendingSelf = $reviews->where('review_type', 'self')->where('status', 'pending')->count();
            $pendingPeer = $reviews->where('review_type', 'peer')->where('status', 'pending')->count();
            $pendingMgr = $reviews->where('review_type', 'manager')->where('status', 'pending')->count();
            $order = array_keys(self::STAGES);
            $auto = $pendingSelf ? 'self_review' : ($pendingPeer ? 'peer_review' : ($pendingMgr ? 'manager_review' : 'hr_review'));
            // never move backwards past a stage HR set manually
            if (array_search($auto, $order) > array_search($p->stage, $order)) {
                $p->stage = $auto;
            }
        }
        $p->save();
    }

    // ======================= Reviewer side (self / peer / manager) =======================

    public function myReviews()
    {
        $reviews = PerformanceReview::with(['cycle', 'employee.designation'])
            ->where('reviewer_id', auth()->id())
            ->whereHas('cycle', fn ($q) => $q->where('status', 'active'))
            ->orderBy('status')->latest()->get();

        $mine = AppraisalParticipant::with('cycle')->where('employee_id', auth()->id())
            ->whereHas('cycle', fn ($q) => $q->whereIn('status', ['active', 'closed']))->latest()->get();

        return view('hrms.performance.my_reviews', compact('reviews', 'mine'));
    }

    public function reviewForm($id)
    {
        $review = PerformanceReview::with(['cycle', 'employee.designation', 'participant'])->findOrFail($id);
        $this->assertCanReview($review);
        $goals = GoalTracking::where('company_id', $review->employee->company_id ?? 0)->latest()->limit(10)->get();

        return view('hrms.performance.review_form', [
            'review' => $review,
            'criteria' => $review->cycle->criteriaList(),
            'goals' => $goals,
            'readonly' => $review->status === 'submitted' || $review->cycle->status !== 'active',
        ]);
    }

    public function reviewSubmit(Request $request, $id)
    {
        $review = PerformanceReview::with(['cycle', 'participant'])->findOrFail($id);
        $this->assertCanReview($review);
        abort_if($review->status === 'submitted' || $review->cycle->status !== 'active', 422, __('This review can no longer be edited.'));

        $criteria = $review->cycle->criteriaList();
        $rules = ['strengths' => 'nullable|string', 'improvements' => 'nullable|string', 'comments' => 'nullable|string'];
        $submitting = $request->input('action') === 'submit';
        foreach (array_keys($criteria) as $i) {
            $rules["ratings.$i"] = ($submitting ? 'required' : 'nullable') . '|integer|min:1|max:5';
        }
        $request->validate($rules);

        $ratings = [];
        foreach ($criteria as $i => $name) {
            if ($request->filled("ratings.$i")) {
                $ratings[$name] = (int) $request->input("ratings.$i");
            }
        }
        $review->fill([
            'ratings' => $ratings,
            'overall_rating' => count($ratings) ? round(array_sum($ratings) / count($ratings), 2) : null,
            'strengths' => $request->strengths,
            'improvements' => $request->improvements,
            'comments' => $request->comments,
        ]);
        if ($request->input('action') === 'submit') {
            $review->status = 'submitted';
            $review->submitted_at = now();
        }
        $review->save();
        $this->recalculate($review->participant);

        return redirect()->route('hrms.performance.my')->with('hrms_success', $review->status === 'submitted' ? __('Review submitted') : __('Draft saved'));
    }

    public function reviewShow($id)
    {
        $this->authorizeAny('manage-performance-reviews');
        $review = PerformanceReview::with(['cycle', 'employee', 'reviewer'])->findOrFail($id);
        $this->scoped(AppraisalCycle::query(), false)->findOrFail($review->cycle_id);

        return view('hrms.performance.review_form', [
            'review' => $review, 'criteria' => $review->cycle->criteriaList(), 'goals' => collect(), 'readonly' => true,
        ]);
    }

    private function assertCanReview(PerformanceReview $review): void
    {
        abort_unless((int) $review->reviewer_id === (int) auth()->id(), 403);
    }

    // ======================= Dashboard =======================

    public function dashboard(Request $request)
    {
        $this->authorizeAny('manage-performance-reviews');
        $cycles = $this->scoped(AppraisalCycle::query(), false)->latest()->get();
        $cycle = $request->filled('cycle_id') ? $cycles->firstWhere('id', (int) $request->cycle_id) : $cycles->first();

        $participants = $cycle
            ? AppraisalParticipant::with(['employee.department', 'employee.designation'])->where('cycle_id', $cycle->id)->get()
            : collect();

        $score = fn ($p) => $p->final_rating ?? $p->manager_rating ?? $p->peer_rating ?? $p->self_rating;
        $rated = $participants->filter(fn ($p) => $score($p) !== null);

        $buckets = ['Outstanding (4.5+)' => 0, 'Exceeds (3.5-4.49)' => 0, 'Meets (2.5-3.49)' => 0, 'Below (1.5-2.49)' => 0, 'Poor (<1.5)' => 0];
        foreach ($rated as $p) {
            $s = (float) $score($p);
            $k = $s >= 4.5 ? 'Outstanding (4.5+)' : ($s >= 3.5 ? 'Exceeds (3.5-4.49)' : ($s >= 2.5 ? 'Meets (2.5-3.49)' : ($s >= 1.5 ? 'Below (1.5-2.49)' : 'Poor (<1.5)')));
            $buckets[$k]++;
        }
        $byDept = $rated->groupBy(fn ($p) => $p->employee->department->department_name ?? __('Unassigned'))
            ->map(fn ($g) => round($g->avg(fn ($p) => (float) $score($p)), 2))->sortDesc();
        $stageCounts = collect(self::STAGES)->map(fn ($label, $key) => $participants->where('stage', $key)->count());

        return view('hrms.performance.dashboard', [
            'cycles' => $cycles,
            'cycle' => $cycle,
            'participants' => $participants->sortByDesc(fn ($p) => (float) $score($p))->values(),
            'score' => $score,
            'buckets' => $buckets,
            'byDept' => $byDept,
            'stageCounts' => $stageCounts,
            'stages' => self::STAGES,
            'avg' => $rated->count() ? round($rated->avg(fn ($p) => (float) $score($p)), 2) : null,
        ]);
    }

    // ======================= Promotions & increment recommendations =======================

    public function increments(Request $request)
    {
        $this->authorizeAny('manage-performance-reviews', 'approve-increments');

        return view('hrms.performance.increments', [
            'rows' => $this->scoped(IncrementRecommendation::query(), false)
                ->with(['employee', 'currentDesignation', 'recommendedDesignation', 'cycle'])->latest()->get(),
            'employees' => $this->employees(),
            'designations' => designation::whereIn('company_id', $this->companyIds() ?: [0])->get(['id', 'designation_name', 'company_id']),
            'cycles' => $this->scoped(AppraisalCycle::query(), false)->latest()->get(),
            'prefill' => $request->only(['employee_id', 'cycle_id']),
        ]);
    }

    public function incrementStore(Request $request)
    {
        $this->authorizeAny('manage-performance-reviews');
        $data = $request->validate([
            'employee_id' => 'required|integer',
            'cycle_id' => 'nullable|integer',
            'recommendation_type' => 'required|in:increment,promotion,both',
            'current_ctc' => 'nullable|numeric|min:0',
            'increment_percent' => 'nullable|numeric|min:0|max:500',
            'recommended_designation_id' => 'nullable|integer',
            'effective_date' => 'nullable|date',
            'justification' => 'nullable|string',
        ]);
        $emp = $this->employeeAccessible((int) $data['employee_id']);
        $current = (float) ($data['current_ctc'] ?? 0) ?: (float) $emp->basic_salary * 12;
        $pct = (float) ($data['increment_percent'] ?? 0);

        IncrementRecommendation::create($data + [
            'company_id' => $emp->company_id,
            'current_ctc' => $current,
            'increment_percent' => $pct,
            'recommended_ctc' => round($current * (1 + $pct / 100), 2),
            'current_designation_id' => $emp->designation_id,
            'status' => 'pending',
            'recommended_by' => auth()->id(),
        ]);

        return back()->with('hrms_success', __('Recommendation submitted for approval'));
    }

    public function incrementDecide(Request $request, $id)
    {
        $this->authorizeAny('approve-increments');
        $rec = $this->scoped(IncrementRecommendation::query(), false)->with(['employee', 'recommendedDesignation'])->findOrFail($id);
        $request->validate(['decision' => 'required|in:approved,rejected', 'remarks' => 'nullable|string']);
        abort_if($rec->status !== 'pending', 422, __('Already decided'));

        DB::transaction(function () use ($rec, $request) {
            $rec->status = $request->decision;
            $rec->remarks = $request->remarks;
            $rec->approved_by = auth()->id();
            $rec->approved_at = now();

            if ($request->decision === 'approved' && in_array($rec->recommendation_type, ['promotion', 'both'], true) && $rec->employee) {
                $title = $rec->recommendedDesignation->designation_name ?? __('Promotion');
                $promotion = Promotion::create([
                    'employee_id' => $rec->employee_id,
                    'company_id' => $rec->company_id,
                    'promotion_title' => $title,
                    'description' => trim(($rec->justification ?? '') . ($rec->increment_percent > 0 ? "\nIncrement: {$rec->increment_percent}%" : '')),
                    // Promotion model's mutator expects the app display format (env Date_Format)
                    'promotion_date' => \Carbon\Carbon::parse($rec->effective_date ?: now())->format(env('Date_Format', 'Y-m-d')),
                ]);
                $rec->promotion_id = $promotion->id;

                if ($request->boolean('apply_designation') && $rec->recommended_designation_id) {
                    Employee::whereKey($rec->employee_id)->update(['designation_id' => $rec->recommended_designation_id]);
                }
            }
            $rec->save();
        });

        return back()->with('hrms_success', __('Recommendation :s', ['s' => $request->decision]));
    }

    public function incrementDelete($id)
    {
        $this->authorizeAny('manage-performance-reviews');
        $rec = $this->scoped(IncrementRecommendation::query(), false)->findOrFail($id);
        abort_if($rec->status !== 'pending', 422, __('Only pending recommendations can be deleted'));
        $rec->delete();

        return back()->with('hrms_success', __('Deleted'));
    }

    public function myIncrements()
    {
        $rows = IncrementRecommendation::with([
            'cycle',
            'currentDesignation',
            'recommendedDesignation',
        ])->where('employee_id', auth()->id())->latest()->get();

        return view('hrms.performance.my_increments', compact('rows'));
    }
}
