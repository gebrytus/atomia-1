<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\DepartmentRequest;
use App\Http\Resources\DepartmentResource;
use App\Models\Department;
use App\Models\User;
use App\Services\OrganizationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class DepartmentController extends Controller
{
    public function __construct(private readonly OrganizationService $organizationService) {}

    public function index(DepartmentRequest $request): JsonResponse
    {
        try {
            $actor = $request->user();
            if (! $actor instanceof User) {
                return ResponseHelper::error('Sesi tidak valid.', 401);
            }
            $paginator = $this->organizationService->departments($request->safe()->only([
                'company_id', 'branch_id', 'parent_id', 'search', 'per_page',
            ]), $actor);

            return ResponseHelper::paginated(DepartmentResource::collection($paginator->getCollection()), $paginator, 'Daftar departemen berhasil diambil.');
        } catch (\Throwable $exception) {
            Log::error('DepartmentController@index', ['exception' => $exception]);

            return ResponseHelper::error('Gagal mengambil daftar departemen.');
        }
    }

    public function show(Department $department, DepartmentRequest $request): JsonResponse
    {
        try {
            $actor = $request->user();
            if (! $actor instanceof User) {
                return ResponseHelper::error('Sesi tidak valid.', 401);
            }
            $departmentDetails = $this->organizationService->departmentDetails($department, $actor);

            return ResponseHelper::success(new DepartmentResource($departmentDetails), 'Detail departemen berhasil diambil.');
        } catch (AuthorizationException $exception) {
            return ResponseHelper::error($exception->getMessage(), 403);
        } catch (\Throwable $exception) {
            Log::error('DepartmentController@show', ['exception' => $exception]);

            return ResponseHelper::error('Gagal mengambil detail departemen.');
        }
    }

    public function store(DepartmentRequest $request): JsonResponse
    {
        try {
            $actor = $request->user();
            if (! $actor instanceof User) {
                return ResponseHelper::error('Sesi tidak valid.', 401);
            }
            $department = $this->organizationService->createDepartment($request->safe()->only([
                'company_id', 'branch_id', 'parent_id', 'head_user_id', 'name', 'code',
            ]), $actor);

            return ResponseHelper::success(new DepartmentResource($department), 'Departemen berhasil dibuat.', 201);
        } catch (AuthorizationException $exception) {
            return ResponseHelper::error($exception->getMessage(), 403);
        } catch (ValidationException $exception) {
            return ResponseHelper::error('Validasi gagal.', 422, $exception->errors());
        } catch (\Throwable $exception) {
            Log::error('DepartmentController@store', ['exception' => $exception]);

            return ResponseHelper::error('Gagal membuat departemen.');
        }
    }

    public function update(DepartmentRequest $request, Department $department): JsonResponse
    {
        try {
            $actor = $request->user();
            if (! $actor instanceof User) {
                return ResponseHelper::error('Sesi tidak valid.', 401);
            }
            $updatedDepartment = $this->organizationService->updateDepartment($department, $request->safe()->only([
                'company_id', 'branch_id', 'parent_id', 'head_user_id', 'name', 'code',
            ]), $actor);

            return ResponseHelper::success(new DepartmentResource($updatedDepartment), 'Departemen berhasil diperbarui.');
        } catch (AuthorizationException $exception) {
            return ResponseHelper::error($exception->getMessage(), 403);
        } catch (ValidationException $exception) {
            return ResponseHelper::error('Validasi gagal.', 422, $exception->errors());
        } catch (\Throwable $exception) {
            Log::error('DepartmentController@update', ['exception' => $exception]);

            return ResponseHelper::error('Gagal memperbarui departemen.');
        }
    }

    public function destroy(Department $department, DepartmentRequest $request): JsonResponse
    {
        try {
            $actor = $request->user();
            if (! $actor instanceof User) {
                return ResponseHelper::error('Sesi tidak valid.', 401);
            }
            $this->organizationService->deleteDepartment($department, $actor);

            return ResponseHelper::success(message: 'Departemen berhasil dihapus.');
        } catch (AuthorizationException $exception) {
            return ResponseHelper::error($exception->getMessage(), 403);
        } catch (\Throwable $exception) {
            Log::error('DepartmentController@destroy', ['exception' => $exception]);

            return ResponseHelper::error('Gagal menghapus departemen.');
        }
    }
}
