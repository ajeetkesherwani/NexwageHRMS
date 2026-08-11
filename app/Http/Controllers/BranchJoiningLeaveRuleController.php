<?php

namespace App\Http\Controllers;

use App\Models\BranchJoiningLeaveRule;
use App\Models\SubBranch;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BranchJoiningLeaveRuleController extends Controller
{
    public function index($companyId)
    {
        abort_unless(auth()->user()->can('update-branch-leave-rules'), 403);

        $company = Company::findOrFail($companyId);
        $branches = Company::where('id', $companyId)->where('is_active', 1)->select('id', 'company_name')->get();

        // dd($branches);
        // $branches = Company::query()
        //     ->where('id', $companyId)
        //     ->orderBy('id')
        //     ->get(['id', 'company_name']);

        $rules = BranchJoiningLeaveRule::with('company')
            ->where('company_id', $companyId)
            ->get()
            ->sortBy([
                fn ($a, $b) => optional($a->company)->company_name <=> optional($b->company)->company_name,
                fn ($a, $b) => $a->joining_day_from <=> $b->joining_day_from,
                fn ($a, $b) => $a->joining_day_to <=> $b->joining_day_to,
            ]);

        return view('organization.company.branch_joining_rules.index', compact('company', 'branches', 'rules'));
    }

    public function store(Request $request, $companyId)
    {
        abort_unless(auth()->user()->can('update-branch-leave-rules'), 403);

        $company = Company::findOrFail($companyId);

        $validator = Validator::make(
            $request->only('branch_id', 'joining_day_from', 'joining_day_to', 'allowed_leaves'),
            [
                'branch_id' => ['required', 'integer'],
                'joining_day_from' => ['required', 'integer', 'between:1,31'],
                'joining_day_to' => ['required', 'integer', 'between:1,31', 'gte:joining_day_from'],
                'allowed_leaves' => ['required', 'numeric', 'min:0'],
            ]
        );

        $validator->after(function ($validator) use ($request, $companyId) {
            $branchId = $request->input('branch_id');

            if ($branchId && ! Company::where('id', $companyId)->where('id', $branchId)->exists()) {
                $validator->errors()->add('branch_id', __('The selected branch does not belong to this company.'));
            }
        });

        if ($validator->fails()) {
            return redirect()
                ->route('company.branch-joining-rules.index', $company->id)
                ->withErrors($validator)
                ->withInput()
                ->with('error', __('Please correct the highlighted errors and try again.'));
        }

        try {
            BranchJoiningLeaveRule::create([
                'company_id' => $company->id,
                // 'branch_id' => $request->input('branch_id'),
                'joining_day_from' => $request->input('joining_day_from'),
                'joining_day_to' => $request->input('joining_day_to'),
                'allowed_leaves' => $request->input('allowed_leaves'),
            ]);

            return redirect()
                ->route('company.branch-joining-rules.index', $company->id)
                ->with('success', __('Branch joining leave rule added successfully.'));
        } catch (\Throwable $exception) {
            return redirect()
                ->route('company.branch-joining-rules.index', $company->id)
                ->withInput()
                ->with('error', __('Unable to add the branch joining leave rule right now.'));
        }
    }

    public function edit($companyId, $id)
    {
        abort_unless(auth()->user()->can('update-branch-leave-rules'), 403);

        $company = Company::findOrFail($companyId);
        $rule = BranchJoiningLeaveRule::with('company')
            ->where('company_id', $companyId)
            ->findOrFail($id);

        return view('organization.company.branch_joining_rules.edit', compact('company', 'rule'));
    }

    public function update(Request $request, $companyId, $id)
    {
        abort_unless(auth()->user()->can('update-branch-leave-rules'), 403);

        $company = Company::findOrFail($companyId);
        $rule = BranchJoiningLeaveRule::where('company_id', $companyId)->findOrFail($id);

        $validator = Validator::make(
            $request->only('branch_id', 'joining_day_from', 'joining_day_to', 'allowed_leaves'),
            [
                'branch_id' => ['required', 'integer'],
                'joining_day_from' => ['required', 'integer', 'between:1,31'],
                'joining_day_to' => ['required', 'integer', 'between:1,31', 'gte:joining_day_from'],
                'allowed_leaves' => ['required', 'numeric', 'min:0'],
            ]
        );

        $validator->after(function ($validator) use ($request, $companyId) {
            $branchId = $request->input('branch_id');

            if ($branchId && ! Company::where('id', $companyId)->where('id', $branchId)->exists()) {
                $validator->errors()->add('branch_id', __('The selected branch does not belong to this company.'));
            }
        });

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', __('Please correct the highlighted errors and try again.'));
        }

        try {
            $rule->update([
                // 'branch_id' => $request->input('branch_id'),
                'joining_day_from' => $request->input('joining_day_from'),
                'joining_day_to' => $request->input('joining_day_to'),
                'allowed_leaves' => $request->input('allowed_leaves'),
            ]);

            return redirect()
                ->route('company.branch-joining-rules.index', $company->id)
                ->with('success', __('Branch joining leave rule updated successfully.'));
        } catch (\Throwable $exception) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', __('Unable to update the branch joining leave rule right now.'));
        }
    }
}
