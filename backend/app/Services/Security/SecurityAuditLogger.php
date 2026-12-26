<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Models\SecurityAuditLog;
use App\Models\User;
use App\Repositories\Interfaces\SecurityAuditRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class SecurityAuditLogger
{
    /**
     * Daftar kunci rahasia yang wajib disamarkan sebelum disimpan ke JSON diff.
     *
     * @var array<int, string>
     */
    private const REDACTED_KEYS = [
        'password',
        'token',
        'access_token',
        'api_key',
        'secret',
        'webhook_secret',
        'authorization',
    ];

    /**
     * Inisialisasi SecurityAuditLogger dengan repository audit keamanan.
     */
    public function __construct(
        private readonly SecurityAuditRepositoryInterface $auditRepository,
    ) {}

    /**
     * Mencatat aksi sensitif secara immutable beserta metadata IP, User-Agent, dan diff JSON.
     *
     * @param  array<string, mixed>|null  $beforeState
     * @param  array<string, mixed>|null  $afterState
     */
    public function record(
        string $action,
        ?User $actor = null,
        ?string $entityType = null,
        int|string|null $entityId = null,
        ?array $beforeState = null,
        ?array $afterState = null,
        ?Request $request = null,
    ): ?SecurityAuditLog {
        if (! Schema::hasTable('security_audit_logs')) {
            return null;
        }

        $activeRequest = $request ?? (app()->bound('request') ? request() : null);
        $numericEntityId = is_numeric($entityId) ? (int) $entityId : null;

        return $this->auditRepository->create([
            'actor_user_id' => $actor?->getKey(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $numericEntityId,
            'ip_address' => $activeRequest?->ip(),
            'user_agent' => $activeRequest?->userAgent(),
            'before_state' => $this->redactSensitiveFields($beforeState),
            'after_state' => $this->redactSensitiveFields($afterState),
            'created_at' => now(),
        ]);
    }

    /**
     * Mencatat aktivitas autentikasi pengguna (login sukses, gagal, atau logout).
     *
     * @param  array<string, mixed>  $context
     */
    public function logAuthEvent(
        string $action,
        ?User $actor,
        array $context = [],
        ?Request $request = null,
    ): ?SecurityAuditLog {
        return $this->record(
            action: $action,
            actor: $actor,
            entityType: 'user',
            entityId: $actor?->getKey(),
            beforeState: null,
            afterState: $context !== [] ? $context : null,
            request: $request,
        );
    }

    /**
     * Mencatat keputusan atau override HRD terhadap laporan harian karyawan.
     *
     * @param  array<string, mixed>  $beforeState
     * @param  array<string, mixed>  $afterState
     */
    public function logHrdDecision(
        User $actor,
        int $dailyReportId,
        string $decisionType,
        array $beforeState,
        array $afterState,
        ?Request $request = null,
    ): ?SecurityAuditLog {
        return $this->record(
            action: "hrd.{$decisionType}",
            actor: $actor,
            entityType: 'daily_report',
            entityId: $dailyReportId,
            beforeState: $beforeState,
            afterState: $afterState,
            request: $request,
        );
    }

    /**
     * Mencatat penerbitan atau konfirmasi surat peringatan (Notice / SP1-SP3).
     *
     * @param  array<string, mixed>|null  $beforeState
     * @param  array<string, mixed>  $afterState
     */
    public function logWarningLetterEvent(
        User $actor,
        string $eventAction,
        int $warningLetterId,
        ?array $beforeState,
        array $afterState,
        ?Request $request = null,
    ): ?SecurityAuditLog {
        return $this->record(
            action: "discipline.{$eventAction}",
            actor: $actor,
            entityType: 'warning_letter',
            entityId: $warningLetterId,
            beforeState: $beforeState,
            afterState: $afterState,
            request: $request,
        );
    }

    /**
     * Mencatat perubahan konfigurasi sistem (RBAC, 9Router AI, Bot, atau aturan pelanggaran).
     *
     * @param  array<string, mixed>|null  $beforeState
     * @param  array<string, mixed>  $afterState
     */
    public function logConfigChange(
        User $actor,
        string $configDomain,
        int|string|null $entityId,
        ?array $beforeState,
        array $afterState,
        ?Request $request = null,
    ): ?SecurityAuditLog {
        return $this->record(
            action: "config.{$configDomain}",
            actor: $actor,
            entityType: $configDomain,
            entityId: $entityId,
            beforeState: $beforeState,
            afterState: $afterState,
            request: $request,
        );
    }

    /**
     * Mengambil daftar jejak audit keamanan secara berhalaman (paginated).
     *
     * @param  array{action?: string|null, actor_user_id?: int|null, entity_type?: string|null}  $filters
     */
    public function listPaginatedLogs(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->auditRepository->paginateLogs($filters, $perPage);
    }

    /**
     * Menyamarkan nilai kredensial atau token pada state JSON secara rekursif.
     *
     * @param  array<string, mixed>|null  $state
     * @return array<string, mixed>|null
     */
    private function redactSensitiveFields(?array $state): ?array
    {
        if ($state === null) {
            return null;
        }

        $sanitized = [];

        foreach ($state as $key => $value) {
            $normalizedKey = mb_strtolower((string) $key);
            $isSensitive = false;

            foreach (self::REDACTED_KEYS as $secretKeyword) {
                if (str_contains($normalizedKey, $secretKeyword)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            $sanitized[$key] = is_array($value)
                ? $this->redactSensitiveFields($value)
                : $value;
        }

        return $sanitized;
    }
}
