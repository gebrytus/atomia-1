<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use App\Repositories\Interfaces\OrganizationRepositoryInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrganizationService
{
    public function __construct(private readonly OrganizationRepositoryInterface $repository) {}

    /** @param array<string, mixed> $filters */
    public function companies(array $filters, User $actor): LengthAwarePaginator
    {
        return $this->repository->paginateCompanies($filters, $this->companyScope($actor));
    }

    /** @param array<string, mixed> $attributes */
    public function createCompany(array $attributes, User $actor): Company
    {
        return DB::transaction(function () use ($attributes, $actor): Company {
            $company = $this->repository->createCompany($attributes);
            $this->audit($actor, 'organization.company.created', $company->id, 'company', $company->id, [], $company->toArray());

            return $company;
        });
    }

    /** @param array<string, mixed> $attributes */
    public function updateCompany(Company $company, array $attributes, User $actor): Company
    {
        $this->assertCompanyAccess($company->id, $actor);

        return DB::transaction(function () use ($company, $attributes, $actor): Company {
            $beforeState = $company->toArray();
            $updatedCompany = $this->repository->updateCompany($company, $attributes);
            $this->audit($actor, 'organization.company.updated', $company->id, 'company', $company->id, $beforeState, $updatedCompany->toArray());

            return $updatedCompany;
        });
    }

    public function deleteCompany(Company $company, User $actor): void
    {
        $this->assertCompanyAccess($company->id, $actor);
        DB::transaction(function () use ($company, $actor): void {
            $beforeState = $company->toArray();
            $this->audit($actor, 'organization.company.deleted', $company->id, 'company', $company->id, $beforeState, null);
            $this->repository->deleteCompany($company);
        });
    }

    /** @param array<string, mixed> $filters */
    public function branches(array $filters, User $actor): LengthAwarePaginator
    {
        return $this->repository->paginateBranches($filters, $this->companyScope($actor));
    }

    public function branchDetails(Branch $branch, User $actor): Branch
    {
        $this->assertCompanyAccess($branch->company_id, $actor);

        return $this->repository->loadBranchDetails($branch);
    }

    /** @param array<string, mixed> $attributes */
    public function createBranch(array $attributes, User $actor): Branch
    {
        $companyId = (int) $attributes['company_id'];
        $this->assertCompanyAccess($companyId, $actor);

        return DB::transaction(function () use ($attributes, $actor, $companyId): Branch {
            $branch = $this->repository->createBranch($attributes)->load('company:id,name,code');
            $this->audit($actor, 'organization.branch.created', $companyId, 'branch', $branch->id, [], $branch->toArray());

            return $branch;
        });
    }

    /** @param array<string, mixed> $attributes */
    public function updateBranch(Branch $branch, array $attributes, User $actor): Branch
    {
        $this->assertCompanyAccess($branch->company_id, $actor);
        $companyId = (int) ($attributes['company_id'] ?? $branch->company_id);
        $this->assertCompanyAccess($companyId, $actor);
        if ($companyId !== $branch->company_id) {
            throw ValidationException::withMessages(['company_id' => 'Cabang tidak dapat dipindahkan ke perusahaan lain.']);
        }

        return DB::transaction(function () use ($branch, $attributes, $actor, $companyId): Branch {
            $beforeState = $branch->toArray();
            $updatedBranch = $this->repository->updateBranch($branch, $attributes);
            $this->audit($actor, 'organization.branch.updated', $companyId, 'branch', $branch->id, $beforeState, $updatedBranch->toArray());

            return $updatedBranch;
        });
    }

    public function deleteBranch(Branch $branch, User $actor): void
    {
        $this->assertCompanyAccess($branch->company_id, $actor);
        DB::transaction(function () use ($branch, $actor): void {
            $beforeState = $branch->toArray();
            $this->audit($actor, 'organization.branch.deleted', $branch->company_id, 'branch', $branch->id, $beforeState, null);
            $this->repository->deleteBranch($branch);
        });
    }

    /** @param array<string, mixed> $filters */
    public function departments(array $filters, User $actor): LengthAwarePaginator
    {
        return $this->repository->paginateDepartments($filters, $this->companyScope($actor));
    }

    public function departmentDetails(Department $department, User $actor): Department
    {
        $this->assertCompanyAccess($department->company_id, $actor);

        return $this->repository->loadDepartmentDetails($department);
    }

    /** @param array<string, mixed> $attributes */
    public function createDepartment(array $attributes, User $actor): Department
    {
        $companyId = (int) $attributes['company_id'];
        $this->assertCompanyAccess($companyId, $actor);
        $this->validateDepartmentRelations($attributes, $companyId, null);

        return DB::transaction(function () use ($attributes, $actor, $companyId): Department {
            $department = $this->repository->createDepartment($attributes)
                ->load(['branch:id,name,code', 'parent:id,name,code', 'head:id,name']);
            $this->audit($actor, 'organization.department.created', $companyId, 'department', $department->id, [], $department->toArray());

            return $department;
        });
    }

    /** @param array<string, mixed> $attributes */
    public function updateDepartment(Department $department, array $attributes, User $actor): Department
    {
        $this->assertCompanyAccess($department->company_id, $actor);
        $companyId = (int) ($attributes['company_id'] ?? $department->company_id);
        $this->assertCompanyAccess($companyId, $actor);
        $this->validateDepartmentRelations($attributes, $companyId, $department->id, $department->company_id);

        return DB::transaction(function () use ($department, $attributes, $actor, $companyId): Department {
            $beforeState = $department->toArray();
            $updatedDepartment = $this->repository->updateDepartment($department, $attributes);
            $this->audit($actor, 'organization.department.updated', $companyId, 'department', $department->id, $beforeState, $updatedDepartment->toArray());

            return $updatedDepartment;
        });
    }

    public function deleteDepartment(Department $department, User $actor): void
    {
        $this->assertCompanyAccess($department->company_id, $actor);
        DB::transaction(function () use ($department, $actor): void {
            $beforeState = $department->toArray();
            $this->audit($actor, 'organization.department.deleted', $department->company_id, 'department', $department->id, $beforeState, null);
            $this->repository->deleteDepartment($department);
        });
    }

    private function companyScope(User $actor): ?int
    {
        return $actor->role === 'super_admin' ? null : (int) $actor->company_id;
    }

    private function assertCompanyAccess(int $companyId, User $actor): void
    {
        if ($actor->role !== 'super_admin' && (int) $actor->company_id !== $companyId) {
            throw new AuthorizationException('Kamu tidak memiliki akses ke perusahaan ini.');
        }
    }

    public function assertCompanyAccessForResponse(int $companyId, User $actor): void
    {
        $this->assertCompanyAccess($companyId, $actor);
    }

    /** @param array<string, mixed> $attributes */
    private function validateDepartmentRelations(array $attributes, int $companyId, ?int $departmentId, ?int $originalCompanyId = null): void
    {
        if ($originalCompanyId !== null && $originalCompanyId !== $companyId) {
            throw ValidationException::withMessages(['company_id' => 'Departemen tidak dapat dipindahkan ke perusahaan lain.']);
        }

        $branchId = $attributes['branch_id'] ?? null;
        if ($branchId !== null && ! $this->repository->branchBelongsToCompany((int) $branchId, $companyId)) {
            throw ValidationException::withMessages(['branch_id' => 'Cabang harus berasal dari perusahaan yang sama.']);
        }

        $parentId = $attributes['parent_id'] ?? null;
        if ($parentId !== null && ! $this->repository->departmentBelongsToCompany((int) $parentId, $companyId)) {
            throw ValidationException::withMessages(['parent_id' => 'Departemen induk harus berasal dari perusahaan yang sama.']);
        }

        if ($departmentId !== null && $this->repository->parentWouldCreateCycle($parentId === null ? null : (int) $parentId, $departmentId)) {
            throw ValidationException::withMessages(['parent_id' => 'Hierarki departemen tidak boleh membentuk siklus.']);
        }

        $headUserId = $attributes['head_user_id'] ?? null;
        if ($headUserId !== null && ! $this->repository->userBelongsToCompany((int) $headUserId, $companyId)) {
            throw ValidationException::withMessages(['head_user_id' => 'Kepala departemen harus berasal dari perusahaan yang sama.']);
        }
    }

    /** @param array<string, mixed> $beforeState @param array<string, mixed>|null $afterState */
    private function audit(User $actor, string $action, int $companyId, string $entityType, int $entityId, array $beforeState, ?array $afterState): void
    {
        $this->repository->recordOrganizationChange($actor, $action, $companyId, $entityType, $entityId, $beforeState, $afterState);
    }
}
