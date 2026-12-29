<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrganizationPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissionNames = [
            'companies.view' => ['companies', 'Lihat perusahaan'],
            'companies.create' => ['companies', 'Buat perusahaan'],
            'companies.update' => ['companies', 'Ubah perusahaan'],
            'companies.delete' => ['companies', 'Hapus perusahaan'],
            'branches.view' => ['branches', 'Lihat cabang'],
            'branches.create' => ['branches', 'Buat cabang'],
            'branches.update' => ['branches', 'Ubah cabang'],
            'branches.delete' => ['branches', 'Hapus cabang'],
            'departments.view' => ['departments', 'Lihat departemen'],
            'departments.create' => ['departments', 'Buat departemen'],
            'departments.update' => ['departments', 'Ubah departemen'],
            'departments.delete' => ['departments', 'Hapus departemen'],
        ];

        foreach ($permissionNames as $slug => [$module, $name]) {
            Permission::query()->updateOrCreate(['slug' => $slug], [
                'module' => $module,
                'name' => $name,
            ]);
        }

        $superAdmin = Role::query()->updateOrCreate(['slug' => 'super_admin'], [
            'name' => 'Super Admin',
            'description' => 'Akses penuh pengaturan organisasi.',
            'is_system' => true,
        ]);
        $superAdmin->permissions()->sync(Permission::query()->whereIn('slug', array_keys($permissionNames))->pluck('id'));

        $hrd = Role::query()->updateOrCreate(['slug' => 'hrd'], [
            'name' => 'HRD',
            'description' => 'Mengelola cabang dan departemen perusahaan.',
            'is_system' => true,
        ]);
        $hrd->permissions()->sync(Permission::query()->whereIn('slug', [
            'companies.view', 'branches.view', 'branches.create', 'branches.update', 'branches.delete',
            'departments.view', 'departments.create', 'departments.update', 'departments.delete',
        ])->pluck('id'));

        $departmentHead = Role::query()->updateOrCreate(['slug' => 'dept_head'], [
            'name' => 'Kepala Departemen',
            'description' => 'Melihat struktur organisasi dan memperbarui departemen.',
            'is_system' => true,
        ]);
        $departmentHead->permissions()->sync(Permission::query()->whereIn('slug', [
            'companies.view', 'branches.view', 'departments.view', 'departments.update',
        ])->pluck('id'));

        User::query()
            ->whereNull('role_id')
            ->whereIn('role', ['super_admin', 'hrd', 'dept_head'])
            ->each(function (User $user): void {
                $roleId = Role::query()->where('slug', $user->role)->value('id');
                if ($roleId !== null) {
                    $user->forceFill(['role_id' => $roleId])->save();
                }
            });
    }
}
