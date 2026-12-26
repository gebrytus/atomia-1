<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'company_id',
    'branch_id',
    'department_id',
    'position_id',
    'role_id',
    'manager_id',
    'employee_code',
    'current_streak',
    'employment_status',
    'name',
    'username',
    'email',
    'password',
    'role',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Cache daftar slug permission selama siklus request agar bebas query berulang dan bebas lazy-loading.
     *
     * @var array<int, string>|null
     */
    private ?array $cachedPermissionSlugs = null;

    /**
     * Role granular yang ditautkan ke akun ini.
     *
     * @return BelongsTo<Role, $this>
     */
    public function assignedRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * Mengambil seluruh daftar slug permission yang dimiliki akun melalui tabel role_permissions.
     *
     * @return array<int, string>
     */
    public function permissionSlugs(): array
    {
        if ($this->cachedPermissionSlugs !== null) {
            return $this->cachedPermissionSlugs;
        }

        if (! Schema::hasTable('roles') || ! Schema::hasTable('role_permissions') || ! Schema::hasTable('permissions')) {
            return $this->cachedPermissionSlugs = [];
        }

        $resolvedRoleId = $this->role_id;

        if ($resolvedRoleId === null && is_string($this->role) && $this->role !== '') {
            $resolvedRoleId = DB::table('roles')->where('slug', $this->role)->value('id');
        }

        if ($resolvedRoleId === null) {
            return $this->cachedPermissionSlugs = [];
        }

        /** @var array<int, string> $slugs */
        $slugs = DB::table('role_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('role_permissions.role_id', (int) $resolvedRoleId)
            ->orderBy('permissions.slug')
            ->pluck('permissions.slug')
            ->map(static fn (mixed $slug): string => (string) $slug)
            ->all();

        return $this->cachedPermissionSlugs = $slugs;
    }

    /**
     * Menghapus cache permission lokal setelah perubahan role_id atau sinkronisasi izin.
     */
    public function flushPermissionCache(): void
    {
        $this->cachedPermissionSlugs = null;
    }

    /**
     * Memeriksa apakah akun memiliki satu permission granular tertentu.
     */
    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissionSlugs(), true);
    }

    /**
     * Memeriksa apakah akun memiliki minimal satu dari daftar permission yang diberikan.
     *
     * @param  array<int, string>  $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Memeriksa apakah akun memakai salah satu slug role.
     */
    public function hasRole(string ...$roles): bool
    {
        $roleSlug = null;

        if ($this->role_id !== null && Schema::hasTable('roles')) {
            $roleSlug = DB::table('roles')->where('id', $this->role_id)->value('slug');
        }

        $effectiveSlug = is_string($roleSlug) && $roleSlug !== '' ? $roleSlug : (string) $this->role;

        return in_array($effectiveSlug, $roles, true);
    }

    /**
     * Menentukan casting atribut model User.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'current_streak' => 'integer',
        ];
    }
}
