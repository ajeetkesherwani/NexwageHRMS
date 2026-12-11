<?php

namespace App\Http\traits;

use App\Models\Company;

trait CompanyBranchScopeTrait
{
    /**
     * Scope a query for Company (sees all its branches + its own created records)
     * or Branch (sees only its own branch's created records).
     */
    protected function applyCompanyBranchScope($query, $user = null, bool $hasAddedBy = false)
    {
        $user = $user ?? auth()->user();
        if (!$user || !$user->company_id) {
            return $query;
        }

        if ($user->userType === 'company') {
            $branchIds = Company::accessibleIds($user);
            return $query->where(function ($q) use ($branchIds, $user) {
                $q->whereIn('company_id', $branchIds)
                  ->orWhere('createdById', $user->id);
            });
        }

        return $query->where('company_id', $user->company_id);
    }
}
