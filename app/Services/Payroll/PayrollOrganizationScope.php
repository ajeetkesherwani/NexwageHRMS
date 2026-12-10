<?php

namespace App\Services\Payroll;

use App\Models\Company;
use App\Models\User;

/**
 * Payroll masters are stored once per organization (tenant owner), not per branch.
 * All branches under the same companies.user_id share the same allowance/perquisite masters.
 */
class PayrollOrganizationScope
{
    public static function tenantOwnerUserId(?User $user = null): int
    {
        $user = $user ?? auth()->user();

        if ($user->company_id) {
            $branch = Company::find($user->company_id);
            if ($branch?->user_id) {
                return (int) $branch->user_id;
            }
        }

        return (int) $user->id;
    }

    public static function masterCompanyIds(?User $user = null): array
    {
        $user = $user ?? auth()->user();
        if ($user && $user->company_id) {
            return [(int) $user->company_id];
        }

        $ownerId = self::tenantOwnerUserId($user);
        return Company::where('user_id', $ownerId)
            ->where('is_active', 1)
            ->orderBy('id')
            ->pluck('id') // <-- This gets only the ids
            ->toArray();
    }

    public static function masterCompanyId(?User $user = null): ?int
    {
        $user = $user ?? auth()->user();
        if ($user && $user->company_id) {
            return (int) $user->company_id;
        }

        $ownerId = self::tenantOwnerUserId($user);
        return Company::where('user_id', $ownerId)
            ->where('is_active', 1)
            ->orderBy('id')
            ->value('id');
    }

    public static function masterCompanyIdForBranch(int $branchCompanyId): ?int
    {
        $branch = Company::find($branchCompanyId);
        if (!$branch?->user_id) {
            return null;
        }

        return Company::where('user_id', $branch->user_id)
            ->where('is_active', 1)
            ->orderBy('id')
            ->value('id');
    }

    public static function masterCompany(?User $user = null): ?company
    {
        $id = self::masterCompanyId($user);

        return $id ? Company::find($id) : null;
    }

    public static function masterCompanyLabel(?User $user = null): string
    {
        $company = self::masterCompany($user);

        if (!$company) {
            return '—';
        }

        return $company->trading_name ?: $company->company_name;
    }

    public static function tenantBranchNames(?User $user = null): string
    {
        $ownerId = self::tenantOwnerUserId($user);
        $companies = Company::where('user_id', $ownerId)->where('is_active', 1)->get();
        
        if ($companies->isEmpty()) {
            return '—';
        }

        return $companies->map(function ($c) {
            return $c->trading_name ?: $c->company_name;
        })->unique()->filter()->join(', ');
    }

    /** @return int[] */
    public static function tenantBranchIds(?User $user = null): array
    {
        $ownerId = self::tenantOwnerUserId($user);

        return Company::where('user_id', $ownerId)->pluck('id')->all();
    }
}
