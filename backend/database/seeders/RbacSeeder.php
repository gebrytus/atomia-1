<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RbacSeeder extends Seeder
{
    /**
     * Daftar 5 peran standar perusahaan ChronoDesk.
     *
     * @return array<string, array{name: string, description: string}>
     */
    public static function defaultRoles(): array
    {
        return [
            'super_admin' => [
                'name' => 'Super Admin',
                'description' => 'Pengelola infrastruktur perusahaan, RBAC, 9Router AI Center, dan integrasi kanal.',
            ],
            'hrd' => [
                'name' => 'HRD / Manager',
                'description' => 'Pengelola SDM, absensi, cuti, antrean persetujuan laporan, banding, SP1-SP3, dan KPI.',
            ],
            'dept_head' => [
                'name' => 'Kepala Departemen',
                'description' => 'Pengawas kesehatan beban kerja divisi, burnout alert, dan persetujuan rebalancing.',
            ],
            'pm' => [
                'name' => 'Project Manager',
                'description' => 'Perencana proyek 30 hari, AI WBS Studio, sinkronisasi GitHub/GitLab, dan penanganan blocker.',
            ],
            'employee' => [
                'name' => 'Karyawan',
                'description' => 'Pelaksana tugas harian, pull-ahead, pengiriman bukti laporan, absensi, dan pairing kanal.',
            ],
        ];
    }

    /**
     * Katalog izin granular per modul sesuai spesifikasi PRD v2.1.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function defaultPermissions(): array
    {
        return [
            'manage_organization' => ['organization', 'Kelola cabang, departemen, jabatan, dan direktori karyawan'],
            'manage_hris' => ['hris', 'Kelola shift kerja, kalender libur, serta persetujuan cuti dan lembur'],
            'manage_rbac' => ['security', 'Kelola matriks peran dan izin akses sistem'],
            'view_audit_logs' => ['security', 'Lihat jejak audit keamanan immutable'],
            'manage_projects' => ['projects', 'Buat proyek, milestone, AI 30-Day WBS, dan sinkronisasi Git'],
            'manage_team_workload' => ['workforce', 'Tinjau sinyal burnout dan terapkan pemindahan beban kerja'],
            'submit_own_reports' => ['reports', 'Kirim laporan harian, bukti kerja, blocker, dan pengajuan pribadi'],
            'approve_reports' => ['reports', 'Tinjau antrean laporan harian, override poin, dan putuskan banding'],
            'manage_discipline' => ['discipline', 'Kelola aturan pelanggaran, buku besar poin, dan surat peringatan SP1-SP3'],
            'view_kpi' => ['performance', 'Lihat dan ekspor rekap KPI bulanan serta leaderboard positif'],
            'manage_ai' => ['ai', 'Kelola provider 9Router, konfigurasi 6 agen AI, versi prompt, dan log telemetri'],
            'manage_integrations' => ['integrations', 'Kelola konektor Telegram, WhatsApp, GitHub, GitLab, dan replay webhook'],
            'run_demo_simulator' => ['demo', 'Jalankan simulator siklus waktu demo presentasi'],
        ];
    }

    /**
     * Menjalankan pengisian master roles, permissions, role_permissions, dan sinkronisasi users.role_id.
     */
    public function run(): void
    {
        $roles = self::defaultRoles();
        $roleIds = [];

        foreach ($roles as $slug => $meta) {
            $roleIds[$slug] = (int) Role::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $meta['name'],
                    'description' => $meta['description'],
                    'is_system' => true,
                ],
            )->getKey();
        }

        $permissions = self::defaultPermissions();
        $permissionIds = [];

        foreach ($permissions as $slug => [$module, $name]) {
            $permissionIds[$slug] = (int) Permission::query()->updateOrCreate(
                ['slug' => $slug],
                ['module' => $module, 'name' => $name],
            )->getKey();
        }

        $grants = [
            'super_admin' => array_keys($permissions),
            'hrd' => [
                'manage_organization',
                'manage_hris',
                'approve_reports',
                'manage_discipline',
                'view_kpi',
                'view_audit_logs',
                'submit_own_reports',
            ],
            'dept_head' => [
                'manage_team_workload',
                'approve_reports',
                'view_kpi',
                'submit_own_reports',
            ],
            'pm' => [
                'manage_projects',
                'manage_team_workload',
                'view_kpi',
                'submit_own_reports',
                'run_demo_simulator',
            ],
            'employee' => [
                'submit_own_reports',
            ],
        ];

        foreach ($grants as $roleSlug => $permissionSlugs) {
            Role::query()->findOrFail($roleIds[$roleSlug])->permissions()->sync(
                array_map(static fn (string $slug): int => $permissionIds[$slug], $permissionSlugs),
            );
        }

        DB::table('users')->orderBy('id')->eachById(
            static function (object $user) use ($roleIds): void {
                $targetRoleId = $roleIds[(string) $user->role] ?? $roleIds['employee'];
                if ((int) ($user->role_id ?? 0) !== $targetRoleId) {
                    DB::table('users')->where('id', $user->id)->update(['role_id' => $targetRoleId]);
                }
            },
        );
    }
}
