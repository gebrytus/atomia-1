<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrganizationSeeder extends Seeder
{
    /**
     * Menyiapkan data master perusahaan, 2 cabang, 4 departemen, dan 10 jabatan realistis Indonesia (G-39).
     */
    public function run(): void
    {
        $now = now();

        DB::table('companies')->updateOrInsert(
            ['code' => 'ATOMIA-ID'],
            [
                'name' => 'PT Atomia Nusantara Teknologi',
                'timezone' => 'Asia/Jakarta',
                'dispatch_time' => '04:00:00',
                'pull_ahead_cutoff_time' => '15:00:00',
                'report_deadline_time' => '17:00:00',
                'dispute_window_hours' => 48,
                'is_active' => true,
                'updated_at' => $now,
                'created_at' => $now,
            ],
        );

        $companyId = (int) DB::table('companies')->where('code', 'ATOMIA-ID')->value('id');

        $branches = [
            [
                'code' => 'HQ-JKT',
                'name' => 'Kantor Pusat Jakarta Selatan',
                'address' => 'Jl. Jend. Sudirman Kav. 52-53, Senayan, Kebayoran Baru, Jakarta Selatan',
                'latitude' => -6.2249650,
                'longitude' => 106.8096480,
                'geofence_radius_meters' => 150,
                'is_headquarters' => true,
            ],
            [
                'code' => 'HUB-BDG',
                'name' => 'Pusat Rekayasa & AI Bandung',
                'address' => 'Jl. Ir. H. Juanda No. 108, Lebakgede, Coblong, Kota Bandung',
                'latitude' => -6.8898360,
                'longitude' => 107.6131440,
                'geofence_radius_meters' => 150,
                'is_headquarters' => false,
            ],
        ];

        $branchIds = [];
        foreach ($branches as $branch) {
            DB::table('branches')->updateOrInsert(
                ['company_id' => $companyId, 'code' => $branch['code']],
                [
                    'name' => $branch['name'],
                    'address' => $branch['address'],
                    'latitude' => $branch['latitude'],
                    'longitude' => $branch['longitude'],
                    'geofence_radius_meters' => $branch['geofence_radius_meters'],
                    'is_headquarters' => $branch['is_headquarters'],
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );

            $branchIds[$branch['code']] = (int) DB::table('branches')
                ->where('company_id', $companyId)
                ->where('code', $branch['code'])
                ->value('id');
        }

        $departments = [
            ['code' => 'ENG', 'name' => 'Rekayasa Perangkat Lunak & AI', 'branch' => 'HUB-BDG'],
            ['code' => 'PRD', 'name' => 'Produk & Desain Antarmuka', 'branch' => 'HQ-JKT'],
            ['code' => 'HRG', 'name' => 'SDM & Tata Kelola Operasional', 'branch' => 'HQ-JKT'],
            ['code' => 'OPS', 'name' => 'Operasional Bisnis & Kualitas', 'branch' => 'HUB-BDG'],
        ];

        $departmentIds = [];
        foreach ($departments as $dept) {
            DB::table('departments')->updateOrInsert(
                ['company_id' => $companyId, 'code' => $dept['code']],
                [
                    'branch_id' => $branchIds[$dept['branch']],
                    'name' => $dept['name'],
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );

            $departmentIds[$dept['code']] = (int) DB::table('departments')
                ->where('company_id', $companyId)
                ->where('code', $dept['code'])
                ->value('id');
        }

        $defaultWeights = json_encode([
            'on_time' => 40,
            'ai_quality' => 30,
            'pull_ahead_streak' => 20,
            'attendance' => 10,
        ], JSON_THROW_ON_ERROR);

        $positions = [
            ['dept' => 'ENG', 'title' => 'Principal Systems & Security Architect', 'grade' => 'L6'],
            ['dept' => 'ENG', 'title' => 'Kepala Departemen Rekayasa', 'grade' => 'L5'],
            ['dept' => 'PRD', 'title' => 'Technical Project Manager', 'grade' => 'L4'],
            ['dept' => 'HRG', 'title' => 'Manajer SDM & Tata Kelola', 'grade' => 'L5'],
            ['dept' => 'ENG', 'title' => 'Senior Backend Laravel Engineer', 'grade' => 'L4'],
            ['dept' => 'ENG', 'title' => 'Frontend TypeScript Engineer', 'grade' => 'L3'],
            ['dept' => 'ENG', 'title' => 'AI & Automation Engineer', 'grade' => 'L4'],
            ['dept' => 'PRD', 'title' => 'Product UI/UX Designer', 'grade' => 'L3'],
            ['dept' => 'OPS', 'title' => 'Quality Assurance & Operations Analyst', 'grade' => 'L3'],
            ['dept' => 'HRG', 'title' => 'People Operations Specialist', 'grade' => 'L2'],
        ];

        foreach ($positions as $pos) {
            DB::table('positions')->updateOrInsert(
                [
                    'company_id' => $companyId,
                    'title' => $pos['title'],
                ],
                [
                    'department_id' => $departmentIds[$pos['dept']],
                    'grade_level' => $pos['grade'],
                    'daily_work_hours' => 8.00,
                    'kpi_weight_profile' => $defaultWeights,
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );
        }
    }
}
