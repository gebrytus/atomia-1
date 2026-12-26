<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Services\Security\SecurityAuditLogger;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    /**
     * Inisialisasi AuthService dengan repository pengguna dan SecurityAuditLogger.
     */
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly SecurityAuditLogger $auditLogger,
    ) {}

    /**
     * Memverifikasi kredensial (username atau email), membuat token Sanctum, dan mencatat jejak audit.
     *
     * @return array{token: string, user: User}
     *
     * @throws AuthenticationException Jika pengguna tidak ditemukan atau kata sandi salah.
     */
    public function attemptLogin(string $identifier, string $password): array
    {
        $normalized = mb_strtolower(trim($identifier));
        $user = $this->userRepository->findByIdentifier($normalized);

        if ($user === null || ! Hash::check($password, $user->password)) {
            $this->auditLogger->logAuthEvent(
                action: 'auth.login_failed',
                actor: $user,
                context: ['identifier' => $normalized],
            );

            throw new AuthenticationException('Username, email, atau kata sandi salah.');
        }

        $token = $user->createToken('chronodesk-web')->plainTextToken;

        $this->auditLogger->logAuthEvent(
            action: 'auth.login',
            actor: $user,
            context: [
                'identifier' => $normalized,
                'role' => $user->role,
            ],
        );

        return [
            'token' => $token,
            'user' => $user,
        ];
    }

    /**
     * Mencabut token akses yang sedang digunakan oleh pengguna dan mencatat jejak audit.
     */
    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();

        $this->auditLogger->logAuthEvent(
            action: 'auth.logout',
            actor: $user,
            context: ['role' => $user->role],
        );
    }
}
