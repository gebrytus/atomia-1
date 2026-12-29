<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrganizationRepositoryInterface
{
    /** @param array<string, mixed> $filters */
    public function paginateCompanies(array $filters, ?int $companyId): LengthAwarePaginator;

    /** @param array<string, mixed> $attributes */
    public function createCompany(array $attributes): Company;

    /** @param array<string, mixed> $attributes */
    public function updateCompany(Company $company, array $attributes): Company;

    public function deleteCompany(Company $company): void;

    public function paginateBranches(array $filters, ?int $companyId): LengthAwarePaginator;

    /** @param array<string, mixed> $attributes */
    public function createBranch(array $attributes): Branch;

    /** @param array<string, mixed> $attributes */
    public function updateBranch(Branch $branch, array $attributes): Branch;

    public function loadBranchDetails(Branch $branch): Branch;

    public function deleteBranch(Branch $branch): void;

    public function paginateDepartments(array $filters, ?int $companyId): LengthAwarePaginator;

    /** @param array<string, mixed> $attributes */
    public function createDepartment(array $attributes): Department;

    /** @param array<string, mixed> $attributes */
    public function updateDepartment(Department $department, array $attributes): Department;

    public function loadDepartmentDetails(Department $department): Department;

    public function deleteDepartment(Department $department): void;

    public function branchBelongsToCompany(int $branchId, int $companyId): bool;

    public function departmentBelongsToCompany(int $departmentId, int $companyId): bool;

    public function userBelongsToCompany(int $userId, int $companyId): bool;

    public function parentWouldCreateCycle(?int $parentId, int $departmentId): bool;

    /** @param array<string, mixed> $beforeState @param array<string, mixed>|null $afterState */
    public function recordOrganizationChange(User $actor, string $action, int $companyId, string $entityType, int $entityId, array $beforeState, ?array $afterState): void;
}
