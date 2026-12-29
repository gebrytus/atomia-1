<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\BranchRequest;
use App\Http\Resources\BranchResource;
use App\Models\Branch;
use App\Models\User;
use App\Services\OrganizationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class BranchController extends Controller
{
    public function __construct(private readonly OrganizationService $organizationService) {}

    public function index(BranchRequest $request): JsonResponse
    {
        try {
            $actor = $request->user();
            if (! $actor instanceof User) {
                return ResponseHelper::error('Sesi tidak valid.', 401);
            }
            $paginator = $this->organizationService->branches($request->safe()->only(['company_id', 'search', 'is_active', 'per_page']), $actor);

            return ResponseHelper::paginated(BranchResource::collection($paginator->getCollection()), $paginator, 'Daftar cabang berhasil diambil.');
        } catch (\Throwable $exception) {
            Log::error('BranchController@index', ['exception' => $exception]);

            return ResponseHelper::error('Gagal mengambil daftar cabang.');
        }
    }

    public function show(Branch $branch, BranchRequest $request): JsonResponse
    {
        try {
            $actor = $request->user();
            if (! $actor instanceof User) {
                return ResponseHelper::error('Sesi tidak valid.', 401);
            }
            $branchDetails = $this->organizationService->branchDetails($branch, $actor);

            return ResponseHelper::success(new BranchResource($branchDetails), 'Detail cabang berhasil diambil.');
        } catch (AuthorizationException $exception) {
            return ResponseHelper::error($exception->getMessage(), 403);
        } catch (\Throwable $exception) {
            Log::error('BranchController@show', ['exception' => $exception]);

            return ResponseHelper::error('Gagal mengambil detail cabang.');
        }
    }

    public function store(BranchRequest $request): JsonResponse
    {
        try {
            $actor = $request->user();
            if (! $actor instanceof User) {
                return ResponseHelper::error('Sesi tidak valid.', 401);
            }
            $branch = $this->organizationService->createBranch($request->safe()->only([
                'company_id', 'name', 'code', 'address', 'latitude', 'longitude',
                'geofence_radius_meters', 'is_headquarters', 'is_active',
            ]), $actor);

            return ResponseHelper::success(new BranchResource($branch), 'Cabang berhasil dibuat.', 201);
        } catch (AuthorizationException $exception) {
            return ResponseHelper::error($exception->getMessage(), 403);
        } catch (ValidationException $exception) {
            return ResponseHelper::error('Validasi gagal.', 422, $exception->errors());
        } catch (\Throwable $exception) {
            Log::error('BranchController@store', ['exception' => $exception]);

            return ResponseHelper::error('Gagal membuat cabang.');
        }
    }

    public function update(BranchRequest $request, Branch $branch): JsonResponse
    {
        try {
            $actor = $request->user();
            if (! $actor instanceof User) {
                return ResponseHelper::error('Sesi tidak valid.', 401);
            }
            $updatedBranch = $this->organizationService->updateBranch($branch, $request->safe()->only([
                'company_id', 'name', 'code', 'address', 'latitude', 'longitude',
                'geofence_radius_meters', 'is_headquarters', 'is_active',
            ]), $actor);

            return ResponseHelper::success(new BranchResource($updatedBranch), 'Cabang berhasil diperbarui.');
        } catch (AuthorizationException $exception) {
            return ResponseHelper::error($exception->getMessage(), 403);
        } catch (ValidationException $exception) {
            return ResponseHelper::error('Validasi gagal.', 422, $exception->errors());
        } catch (\Throwable $exception) {
            Log::error('BranchController@update', ['exception' => $exception]);

            return ResponseHelper::error('Gagal memperbarui cabang.');
        }
    }

    public function destroy(Branch $branch, BranchRequest $request): JsonResponse
    {
        try {
            $actor = $request->user();
            if (! $actor instanceof User) {
                return ResponseHelper::error('Sesi tidak valid.', 401);
            }
            $this->organizationService->deleteBranch($branch, $actor);

            return ResponseHelper::success(message: 'Cabang berhasil dihapus.');
        } catch (AuthorizationException $exception) {
            return ResponseHelper::error($exception->getMessage(), 403);
        } catch (\Throwable $exception) {
            Log::error('BranchController@destroy', ['exception' => $exception]);

            return ResponseHelper::error('Gagal menghapus cabang.');
        }
    }
}
