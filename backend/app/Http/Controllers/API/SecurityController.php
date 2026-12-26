<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Security\ListAuditLogsRequest;
use App\Http\Requests\Security\UpdateRolePermissionsRequest;
use App\Http\Resources\PermissionResource;
use App\Http\Resources\RoleResource;
use App\Http\Resources\SecurityAuditLogResource;
use App\Services\Security\RbacService;
use App\Services\Security\SecurityAuditLogger;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class SecurityController extends Controller
{
    /**
     * Inisialisasi SecurityController dengan RbacService dan SecurityAuditLogger.
     */
    public function __construct(
        private readonly RbacService $rbacService,
        private readonly SecurityAuditLogger $auditLogger,
    ) {}

    /**
     * Menampilkan seluruh daftar peran beserta izin granular masing-masing.
     */
    public function roles(): JsonResponse
    {
        try {
            $roles = $this->rbacService->listRoles();

            return ResponseHelper::success(
                data: RoleResource::collection($roles),
                message: 'Daftar peran dan izin berhasil diambil.',
            );
        } catch (\Throwable $exception) {
            Log::error('SecurityController@roles', ['exception' => $exception]);

            return ResponseHelper::error(
                message: 'Gagal mengambil daftar peran.',
                statusCode: 500,
            );
        }
    }

    /**
     * Menampilkan seluruh katalog master izin per modul.
     */
    public function permissions(): JsonResponse
    {
        try {
            $permissions = $this->rbacService->listPermissions();

            return ResponseHelper::success(
                data: PermissionResource::collection($permissions),
                message: 'Katalog izin berhasil diambil.',
            );
        } catch (\Throwable $exception) {
            Log::error('SecurityController@permissions', ['exception' => $exception]);

            return ResponseHelper::error(
                message: 'Gagal mengambil katalog izin.',
                statusCode: 500,
            );
        }
    }

    /**
     * Memperbarui daftar permission sebuah role dan mencatat audit keamanan.
     */
    public function updateRole(UpdateRolePermissionsRequest $request, int $roleId): JsonResponse
    {
        try {
            $actor = $request->user();
            if ($actor === null) {
                return ResponseHelper::error(message: 'Sesi tidak valid.', statusCode: 401);
            }

            /** @var array<int, string> $permissions */
            $permissions = $request->validated('permissions', []);

            $updatedRole = $this->rbacService->updateRolePermissions(
                roleId: $roleId,
                permissionSlugs: $permissions,
                actor: $actor,
                request: $request,
            );

            return ResponseHelper::success(
                data: new RoleResource($updatedRole),
                message: 'Matriks izin peran berhasil diperbarui.',
            );
        } catch (ModelNotFoundException) {
            return ResponseHelper::error(
                message: 'Peran tidak ditemukan.',
                statusCode: 404,
            );
        } catch (InvalidArgumentException $exception) {
            return ResponseHelper::error(
                message: $exception->getMessage(),
                statusCode: 422,
            );
        } catch (\Throwable $exception) {
            Log::error('SecurityController@updateRole', ['exception' => $exception]);

            return ResponseHelper::error(
                message: 'Gagal memperbarui matriks izin peran.',
                statusCode: 500,
            );
        }
    }

    /**
     * Menampilkan daftar jejak audit keamanan secara berhalaman (paginated).
     */
    public function auditLogs(ListAuditLogsRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $perPage = isset($validated['per_page']) ? (int) $validated['per_page'] : 20;

            $paginator = $this->auditLogger->listPaginatedLogs(
                filters: [
                    'action' => $validated['action'] ?? null,
                    'actor_user_id' => isset($validated['actor_user_id']) ? (int) $validated['actor_user_id'] : null,
                    'entity_type' => $validated['entity_type'] ?? null,
                ],
                perPage: $perPage,
            );

            return ResponseHelper::paginated(
                collection: SecurityAuditLogResource::collection($paginator->getCollection()),
                paginator: $paginator,
                message: 'Jejak audit keamanan berhasil diambil.',
            );
        } catch (\Throwable $exception) {
            Log::error('SecurityController@auditLogs', ['exception' => $exception]);

            return ResponseHelper::error(
                message: 'Gagal mengambil jejak audit keamanan.',
                statusCode: 500,
            );
        }
    }
}
