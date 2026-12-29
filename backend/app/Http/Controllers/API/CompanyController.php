<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\CompanyRequest;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Models\User;
use App\Services\OrganizationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class CompanyController extends Controller
{
    public function __construct(private readonly OrganizationService $organizationService) {}

    public function index(CompanyRequest $request): JsonResponse
    {
        try {
            $actor = $request->user();
            if (! $actor instanceof User) {
                return ResponseHelper::error('Sesi tidak valid.', 401);
            }

            $paginator = $this->organizationService->companies($request->safe()->only(['search', 'is_active', 'per_page']), $actor);

            return ResponseHelper::paginated(CompanyResource::collection($paginator->getCollection()), $paginator, 'Daftar perusahaan berhasil diambil.');
        } catch (\Throwable $exception) {
            Log::error('CompanyController@index', ['exception' => $exception]);

            return ResponseHelper::error('Gagal mengambil daftar perusahaan.');
        }
    }

    public function show(Company $company, CompanyRequest $request): JsonResponse
    {
        try {
            $actor = $request->user();
            if (! $actor instanceof User) {
                return ResponseHelper::error('Sesi tidak valid.', 401);
            }
            $this->organizationService->assertCompanyAccessForResponse($company->id, $actor);

            return ResponseHelper::success(new CompanyResource($company), 'Detail perusahaan berhasil diambil.');
        } catch (AuthorizationException $exception) {
            return ResponseHelper::error($exception->getMessage(), 403);
        } catch (\Throwable $exception) {
            Log::error('CompanyController@show', ['exception' => $exception]);

            return ResponseHelper::error('Gagal mengambil detail perusahaan.');
        }
    }

    public function store(CompanyRequest $request): JsonResponse
    {
        try {
            $actor = $request->user();
            if (! $actor instanceof User) {
                return ResponseHelper::error('Sesi tidak valid.', 401);
            }
            $company = $this->organizationService->createCompany($request->safe()->only([
                'name', 'code', 'timezone', 'dispatch_time', 'pull_ahead_cutoff_time',
                'report_deadline_time', 'dispute_window_hours', 'is_active',
            ]), $actor);

            return ResponseHelper::success(new CompanyResource($company), 'Perusahaan berhasil dibuat.', 201);
        } catch (\Throwable $exception) {
            Log::error('CompanyController@store', ['exception' => $exception]);

            return ResponseHelper::error('Gagal membuat perusahaan.');
        }
    }

    public function update(CompanyRequest $request, Company $company): JsonResponse
    {
        try {
            $actor = $request->user();
            if (! $actor instanceof User) {
                return ResponseHelper::error('Sesi tidak valid.', 401);
            }
            $updatedCompany = $this->organizationService->updateCompany($company, $request->safe()->only([
                'name', 'code', 'timezone', 'dispatch_time', 'pull_ahead_cutoff_time',
                'report_deadline_time', 'dispute_window_hours', 'is_active',
            ]), $actor);

            return ResponseHelper::success(new CompanyResource($updatedCompany), 'Perusahaan berhasil diperbarui.');
        } catch (AuthorizationException $exception) {
            return ResponseHelper::error($exception->getMessage(), 403);
        } catch (ValidationException $exception) {
            return ResponseHelper::error('Validasi gagal.', 422, $exception->errors());
        } catch (\Throwable $exception) {
            Log::error('CompanyController@update', ['exception' => $exception]);

            return ResponseHelper::error('Gagal memperbarui perusahaan.');
        }
    }

    public function destroy(Company $company, CompanyRequest $request): JsonResponse
    {
        try {
            $actor = $request->user();
            if (! $actor instanceof User) {
                return ResponseHelper::error('Sesi tidak valid.', 401);
            }
            $this->organizationService->deleteCompany($company, $actor);

            return ResponseHelper::success(message: 'Perusahaan berhasil dihapus.');
        } catch (AuthorizationException $exception) {
            return ResponseHelper::error($exception->getMessage(), 403);
        } catch (\Throwable $exception) {
            Log::error('CompanyController@destroy', ['exception' => $exception]);

            return ResponseHelper::error('Gagal menghapus perusahaan.');
        }
    }
}
