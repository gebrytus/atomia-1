<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacPermissionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Pengguna dengan izin manage_ai dapat mengakses endpoint konfigurasi AI.
     */
    public function test_user_with_permission_can_access_protected_ai_endpoint(): void
    {
        $this->seed(RbacSeeder::class);

        $superAdminRole = Role::query()->where('slug', 'super_admin')->firstOrFail();
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'role_id' => $superAdminRole->id,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/ai/configs')
            ->assertOk()
            ->assertJsonPath('status', true);
    }

    /**
     * Pengguna tanpa izin manage_ai menerima 403 jelas sesuai SOP.
     */
    public function test_user_without_permission_is_denied_from_protected_ai_endpoint(): void
    {
        $this->seed(RbacSeeder::class);

        $employeeRole = Role::query()->where('slug', 'employee')->firstOrFail();
        $employee = User::factory()->create([
            'role' => 'employee',
            'role_id' => $employeeRole->id,
        ]);

        $this->actingAs($employee, 'sanctum')
            ->getJson('/api/v1/ai/configs')
            ->assertForbidden()
            ->assertJson([
                'status' => false,
                'message' => 'Kamu tidak memiliki izin untuk mengakses resource ini.',
            ]);
    }

    /**
     * Guest tanpa token ditolak 401 sebelum masuk pengecekan permission.
     */
    public function test_guest_is_rejected_before_permission_check(): void
    {
        $this->getJson('/api/v1/ai/configs')->assertUnauthorized();
    }

    /**
     * Super Admin dapat mengelola matriks permission role dan mencegah lockout manage_rbac.
     */
    public function test_super_admin_can_update_role_permissions_and_prevent_self_lockout(): void
    {
        $this->seed(RbacSeeder::class);

        $superAdminRole = Role::query()->where('slug', 'super_admin')->firstOrFail();
        $pmRole = Role::query()->where('slug', 'pm')->firstOrFail();

        $admin = User::factory()->create([
            'role' => 'super_admin',
            'role_id' => $superAdminRole->id,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/roles')
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/permissions')
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/roles/{$pmRole->id}", [
                'permissions' => ['manage_projects', 'view_kpi'],
            ])
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/roles/{$superAdminRole->id}", [
                'permissions' => ['view_kpi'],
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', false);
    }
}
