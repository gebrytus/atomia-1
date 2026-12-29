<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use App\Repositories\Interfaces\OrganizationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class OrganizationRepository implements OrganizationRepositoryInterface
{
    /** @param array<string, mixed> $filters */
    public function paginateCompanies(array $filters, ?int $companyId): LengthAwarePaginator
    {
        return Company::query()
            ->when($companyId !== null, fn ($query) => $query->whereKey($companyId))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            }))
            ->when(array_key_exists('is_active', $filters), fn ($query) => $query->where('is_active', $filters['is_active']))
            ->withCount(['branches', 'departments'])
            ->orderBy('name')
            ->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 15));
    }

    /** @param array<string, mixed> $attributes */
    public function createCompany(array $attributes): Company
    {
        return Company::query()->create($attributes)->refresh();
    }

    /** @param array<string, mixed> $attributes */
    public function updateCompany(Company $company, array $attributes): Company
    {
        $company->update($attributes);

        return $company->refresh();
    }

    public function deleteCompany(Company $company): void
    {
        $company->delete();
    }

    /** @param array<string, mixed> $filters */
    public function paginateBranches(array $filters, ?int $companyId): LengthAwarePaginator
    {
        return Branch::query()
            ->when($companyId !== null, fn ($query) => $query->where('company_id', $companyId))
            ->when(isset($filters['company_id']), fn ($query) => $query->where('company_id', $filters['company_id']))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            }))
            ->when(array_key_exists('is_active', $filters), fn ($query) => $query->where('is_active', $filters['is_active']))
            ->with('company:id,name,code')
            ->withCount('departments')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 15));
    }

    /** @param array<string, mixed> $attributes */
    public function createBranch(array $attributes): Branch
    {
        return Branch::query()->create($attributes)->refresh();
    }

    /** @param array<string, mixed> $attributes */
    public function updateBranch(Branch $branch, array $attributes): Branch
    {
        $branch->update($attributes);

        return $branch->refresh()->load('company:id,name,code');
    }

    public function loadBranchDetails(Branch $branch): Branch
    {
        return $branch->load('company:id,name,code');
    }

    public function deleteBranch(Branch $branch): void
    {
        $branch->delete();
    }

    /** @param array<string, mixed> $filters */
    public function paginateDepartments(array $filters, ?int $companyId): LengthAwarePaginator
    {
        return Department::query()
            ->when($companyId !== null, fn ($query) => $query->where('company_id', $companyId))
            ->when(isset($filters['company_id']), fn ($query) => $query->where('company_id', $filters['company_id']))
            ->when(isset($filters['branch_id']), fn ($query) => $query->where('branch_id', $filters['branch_id']))
            ->when(isset($filters['parent_id']), fn ($query) => $query->where('parent_id', $filters['parent_id']))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            }))
            ->with(['branch:id,name,code', 'parent:id,name,code', 'head:id,name'])
            ->withCount('children')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 15));
    }

    /** @param array<string, mixed> $attributes */
    public function createDepartment(array $attributes): Department
    {
        return Department::query()->create($attributes);
    }

    /** @param array<string, mixed> $attributes */
    public function updateDepartment(Department $department, array $attributes): Department
    {
        $department->update($attributes);

        return $department->refresh()->load(['branch:id,name,code', 'parent:id,name,code', 'head:id,name']);
    }

    public function loadDepartmentDetails(Department $department): Department
    {
        return $department->load(['branch:id,name,code', 'parent:id,name,code', 'head:id,name']);
    }

    public function deleteDepartment(Department $department): void
    {
        $department->delete();
    }

    public function branchBelongsToCompany(int $branchId, int $companyId): bool
    {
        return Branch::query()->whereKey($branchId)->where('company_id', $companyId)->exists();
    }

    public function departmentBelongsToCompany(int $departmentId, int $companyId): bool
    {
        return Department::query()->whereKey($departmentId)->where('company_id', $companyId)->exists();
    }

    public function userBelongsToCompany(int $userId, int $companyId): bool
    {
        return User::query()->whereKey($userId)->where('company_id', $companyId)->exists();
    }

    public function parentWouldCreateCycle(?int $parentId, int $departmentId): bool
    {
        $visitedParentIds = [];
        while ($parentId !== null) {
            if ($parentId === $departmentId || isset($visitedParentIds[$parentId])) {
                return true;
            }

            $visitedParentIds[$parentId] = true;
            $parentId = Department::query()->whereKey($parentId)->value('parent_id');
            $parentId = $parentId === null ? null : (int) $parentId;
        }

        return false;
    }

    /** @param array<string, mixed> $beforeState @param array<string, mixed>|null $afterState */
    public function recordOrganizationChange(
        User $actor,
        string $action,
        int $companyId,
        string $entityType,
        int $entityId,
        array $beforeState,
        ?array $afterState,
    ): void {
        DB::table('security_audit_logs')->insert([
            'company_id' => $companyId,
            'actor_user_id' => $actor->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'before_state' => json_encode($beforeState, JSON_THROW_ON_ERROR),
            'after_state' => $afterState === null ? null : json_encode($afterState, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
