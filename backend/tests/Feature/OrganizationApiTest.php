<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\OrganizationPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_list_returns_200_and_pagination(): void
    {
        $this->signInAsSuperAdmin();
        Company::factory()->create(['name' => 'Atomia Demo', 'code' => 'ATOMIA-DEMO']);

        $this->getJson('/api/v1/companies')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.0.code', 'ATOMIA-DEMO')
            ->assertJsonPath('pagination.total', 1);
    }

    public function test_company_create_returns_201_and_writes_audit_log(): void
    {
        $actor = $this->signInAsSuperAdmin();

        $this->postJson('/api/v1/companies', [
            'name' => 'Atomia Demo',
            'code' => 'ATOMIA-DEMO',
            'timezone' => 'Asia/Jakarta',
        ])
            ->assertCreated()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.code', 'ATOMIA-DEMO');

        $company = Company::query()->where('code', 'ATOMIA-DEMO')->firstOrFail();
        $this->assertDatabaseHas('security_audit_logs', [
            'actor_user_id' => $actor->id,
            'company_id' => $company->id,
            'action' => 'organization.company.created',
            'entity_id' => $company->id,
        ]);
    }

    public function test_company_update_and_delete_return_200_and_persist_changes(): void
    {
        $this->signInAsSuperAdmin();
        $company = Company::factory()->create(['name' => 'Before Update', 'code' => 'ATOMIA-OLD']);

        $this->putJson('/api/v1/companies/'.$company->id, ['name' => 'After Update'])
            ->assertOk()
            ->assertJsonPath('data.name', 'After Update');
        $this->assertDatabaseHas('companies', ['id' => $company->id, 'name' => 'After Update']);

        $this->deleteJson('/api/v1/companies/'.$company->id)->assertOk();
        $this->assertDatabaseMissing('companies', ['id' => $company->id]);
    }

    public function test_branch_create_returns_201_and_persists_company_relation(): void
    {
        $this->signInAsSuperAdmin();
        $company = Company::factory()->create();

        $this->postJson('/api/v1/branches', [
            'company_id' => $company->id,
            'name' => 'Pusat Atomia',
            'code' => 'ATOMIA-HQ',
            'is_headquarters' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('data.company_id', $company->id)
            ->assertJsonPath('data.company.id', $company->id);

        $this->assertDatabaseHas('branches', [
            'company_id' => $company->id,
            'code' => 'ATOMIA-HQ',
            'is_headquarters' => true,
        ]);
    }

    public function test_department_create_returns_201_and_links_parent_department(): void
    {
        $this->signInAsSuperAdmin();
        $company = Company::factory()->create();
        $branch = Branch::factory()->for($company)->create();
        $parent = Department::factory()->for($company)->create([
            'branch_id' => $branch->id,
            'name' => 'Engineering',
            'code' => 'ENG',
        ]);

        $this->postJson('/api/v1/departments', [
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'parent_id' => $parent->id,
            'name' => 'Platform',
            'code' => 'PLATFORM',
        ])
            ->assertCreated()
            ->assertJsonPath('data.parent_id', $parent->id)
            ->assertJsonPath('data.parent.code', 'ENG');

        $this->assertDatabaseHas('departments', [
            'company_id' => $company->id,
            'parent_id' => $parent->id,
            'code' => 'PLATFORM',
        ]);
    }

    public function test_api_returns_401_json_without_authentication(): void
    {
        $this->get('/api/v1/companies')
            ->assertUnauthorized()
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'Sesi tidak valid atau belum login.');
    }

    public function test_api_returns_403_without_company_view_permission(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/v1/companies')
            ->assertForbidden()
            ->assertJsonPath('status', false);
    }

    public function test_api_returns_404_for_missing_company(): void
    {
        $this->signInAsSuperAdmin();

        $this->getJson('/api/v1/companies/999999')
            ->assertNotFound()
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'Data atau endpoint tidak ditemukan.');
    }

    public function test_company_create_returns_422_for_empty_payload(): void
    {
        $this->signInAsSuperAdmin();

        $this->postJson('/api/v1/companies', [])
            ->assertUnprocessable()
            ->assertJsonPath('status', false)
            ->assertJsonStructure(['errors' => ['name', 'code']]);
    }

    /** Create a user with the organization permissions needed by this request.
     *
     */
    private function signInAsSuperAdmin(): User
    {
        $this->seed(OrganizationPermissionSeeder::class);
        $roleId = Role::query()->where('slug', 'super_admin')->value('id');
        $user = User::factory()->create([
            'role' => 'super_admin',
            'role_id' => $roleId,
        ]);

        $this->actingAs($user, 'sanctum');

        return $user;
    }
}
