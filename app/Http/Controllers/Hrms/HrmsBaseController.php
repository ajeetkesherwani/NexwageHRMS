<?php

namespace App\Http\Controllers\Hrms;

use App\Http\Controllers\Concerns\ResolvesPayrollCompanyContext;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Support\Collection;

abstract class HrmsBaseController extends Controller
{
    use ResolvesPayrollCompanyContext;

    protected function authorizeAny(string ...$permissions): void
    {
        $user = auth()->user();
        foreach ($permissions as $p) {
            if ($user->can($p)) {
                return;
            }
        }
        abort(403, __('You are not authorized'));
    }

    protected function companies(): Collection
    {
        $user = auth()->user();
        if ($user && $user->company_id) {
            return \App\Models\Company::accessibleFor($user)
                ->where('is_active', 1)
                ->orderBy('company_name')
                ->get(['id', 'company_name']);
        }
        return $this->accessibleBranchCompanies();
    }

    protected function companyIds(): array
    {
        return $this->companies()->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /** Records of accessible companies plus global (company_id NULL) ones. */
    protected function scoped($query, bool $includeGlobal = true)
    {
        $ids = $this->companyIds();

        return $query->where(function ($q) use ($ids, $includeGlobal) {
            $q->whereIn('company_id', $ids ?: [0]);
            if ($includeGlobal) {
                $q->orWhereNull('company_id');
            }
        });
    }

    protected function assertRecordAccessible($record): void
    {
        if ($record->company_id === null) {
            return;
        }
        if ((int) auth()->user()->role_users_id === 1) {
            return;
        }
        abort_unless(in_array((int) $record->company_id, $this->companyIds(), true), 403);
    }

    protected function employees(?int $companyId = null): Collection
    {
        $q = Employee::query()
            ->select('id', 'first_name', 'last_name', 'staff_id', 'company_id', 'designation_id', 'department_id', 'joining_date')
            ->whereIn('company_id', $this->companyIds() ?: [0])
            ->where('is_active', 1)
            ->whereNull('exit_date')
            ->orderBy('first_name');
        if ($companyId) {
            $q->where('company_id', $companyId);
        }

        return $q->get();
    }

    protected function employeeAccessible(int $employeeId): Employee
    {
        $employee = Employee::findOrFail($employeeId);
        $this->assertRecordAccessible($employee);

        return $employee;
    }

    protected function back(string $message, string $type = 'success')
    {
        return redirect()->back()->with($type === 'success' ? 'hrms_success' : 'hrms_error', $message);
    }
}
