<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

trait ResolvesPayrollCompanyContext
{
    protected function accessibleBranchCompanies(): Collection
    {
        $user = auth()->user();

        if ($user->company_id && $user->userType !== 'company') {
            return Company::where('id', $user->company_id)
                ->where('is_active', 1)
                ->get(['id', 'company_name']);
        }

        if ((int) $user->role_users_id === 1) {
            return Company::where('is_active', 1)
                ->orderBy('company_name')
                ->get(['id', 'company_name']);
        }

        return Company::where('user_id', $user->id)
            ->where('is_active', 1)
            ->orderBy('company_name')
            ->get(['id', 'company_name']);
    }

    protected function resolvePayrollCompanyId(Request $request, string $sessionKey = 'payroll_company_id'): ?int
    {
        $user = auth()->user();

        if ($user->company_id && $user->userType !== 'company') {
            return (int) $user->company_id;
        }

        $candidate = $request->input('company_id') ?? session($sessionKey);
        if ($candidate) {
            $this->assertPayrollCompanyAccessible((int) $candidate);
            session([$sessionKey => (int) $candidate]);

            return (int) $candidate;
        }

        $branches = $this->accessibleBranchCompanies();
        if ($branches->count() === 1) {
            $id = (int) $branches->first()->id;
            session([$sessionKey => $id]);

            return $id;
        }

        return null;
    }

    protected function assertPayrollCompanyAccessible(int $companyId): void
    {
        $user = auth()->user();

        if ((int) $user->role_users_id === 1) {
            return;
        }

        if ($user->company_id && (int) $user->company_id === $companyId) {
            return;
        }

        if (Company::where('id', $companyId)->where('user_id', $user->id)->exists()) {
            return;
        }

        abort(403, __('You cannot manage payroll for this company.'));
    }
}
