<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class EmployeeAndSkillSeeder extends Seeder
{
    /**
     * Menyiapkan 12 akun karyawan realistis di 5 role beserta matriks keahlian 1-5 (G-40).
     */
    public function run(): void
    {
        $this->call(RbacSeeder::class);

        $companyId = (int) DB::table('companies')->where('code', 'ATOMIA-ID')->value('id');
        if ($companyId === 0) {
            $this->call(OrganizationSeeder::class);
            $companyId = (int) DB::table('companies')->where('code', 'ATOMIA-ID')->value('id');
        }

        $branchIds = DB::table('branches')
            ->where('company_id', $companyId)
            ->pluck('id', 'code')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $departmentIds = DB::table('departments')
            ->where('company_id', $companyId)
            ->pluck('id', 'code')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $positionIds = DB::table('positions')
            ->where('company_id', $companyId)
            ->pluck('id', 'title')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $roleIds = DB::table('roles')
            ->pluck('id', 'slug')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $now = now();
        $skillCatalog = [
            ['name' => 'Laravel & MySQL Architecture', 'category' => 'Backend'],
            ['name' => 'React 19 & TypeScript Strict', 'category' => 'Frontend'],
            ['name' => '9Router Multi-Agent AI', 'category' => 'AI Engineering'],
            ['name' => 'API Security & Granular RBAC', 'category' => 'Security'],
            ['name' => 'Design System & WCAG 2.2 AA', 'category' => 'Product Design'],
            ['name' => 'Automated QA & Feature Testing', 'category' => 'Quality Assurance'],
            ['name' => 'GitHub/GitLab Webhook & CI/CD', 'category' => 'DevOps'],
            ['name' => 'Project WBS & Risk Planning', 'category' => 'Management'],
            ['name' => 'HRIS & Governance Compliance', 'category' => 'People Ops'],
            ['name' => 'Technical Copywriting & Docs', 'category' => 'Product'],
        ];

        $skillIds = [];
        foreach ($skillCatalog as $skill) {
            DB::table('skills')->updateOrInsert(
                ['company_id' => $companyId, 'name' => $skill['name']],
                [
                    'category' => $skill['category'],
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );

            $skillIds[$skill['name']] = (int) DB::table('skills')
                ->where('company_id', $companyId)
                ->where('name', $skill['name'])
                ->value('id');
        }

        $sharedPasswordHash = Hash::make('password123');

        $employees = [
            [
                'code' => 'ATM-001',
                'name' => 'Nadia Kusuma',
                'username' => 'admin.nadia',
                'email' => 'admin@atomia.id',
                'role' => 'super_admin',
                'branch' => 'HQ-JKT',
                'dept' => 'ENG',
                'position' => 'Principal Systems & Security Architect',
                'streak' => 18,
                'manager_code' => null,
                'github' => 'nadiakusuma',
                'skills' => [
                    'API Security & Granular RBAC' => 5,
                    '9Router Multi-Agent AI' => 5,
                    'Laravel & MySQL Architecture' => 5,
                ],
            ],
            [
                'code' => 'ATM-002',
                'name' => 'Rina Maharani',
                'username' => 'hrd.rina',
                'email' => 'hrd@atomia.id',
                'role' => 'hrd',
                'branch' => 'HQ-JKT',
                'dept' => 'HRG',
                'position' => 'Manajer SDM & Tata Kelola',
                'streak' => 15,
                'manager_code' => 'ATM-001',
                'github' => null,
                'skills' => [
                    'HRIS & Governance Compliance' => 5,
                    'Technical Copywriting & Docs' => 4,
                ],
            ],
            [
                'code' => 'ATM-003',
                'name' => 'Bima Saputra',
                'username' => 'head.bima',
                'email' => 'depthead@atomia.id',
                'role' => 'dept_head',
                'branch' => 'HUB-BDG',
                'dept' => 'ENG',
                'position' => 'Kepala Departemen Rekayasa',
                'streak' => 14,
                'manager_code' => 'ATM-001',
                'github' => 'bimasaputra',
                'skills' => [
                    'Laravel & MySQL Architecture' => 5,
                    'Project WBS & Risk Planning' => 4,
                    'GitHub/GitLab Webhook & CI/CD' => 4,
                ],
            ],
            [
                'code' => 'ATM-004',
                'name' => 'Arif Pratama',
                'username' => 'pm.arif',
                'email' => 'pm@atomia.id',
                'role' => 'pm',
                'branch' => 'HQ-JKT',
                'dept' => 'PRD',
                'position' => 'Technical Project Manager',
                'streak' => 12,
                'manager_code' => 'ATM-003',
                'github' => 'arifpratama-pm',
                'skills' => [
                    'Project WBS & Risk Planning' => 5,
                    'GitHub/GitLab Webhook & CI/CD' => 4,
                    'Technical Copywriting & Docs' => 4,
                ],
            ],
            [
                'code' => 'ATM-005',
                'name' => 'Damar Wijaya',
                'username' => 'damar.wijaya',
                'email' => 'damar@atomia.id',
                'role' => 'employee',
                'branch' => 'HUB-BDG',
                'dept' => 'ENG',
                'position' => 'Senior Backend Laravel Engineer',
                'streak' => 11,
                'manager_code' => 'ATM-003',
                'github' => 'damarwijaya',
                'skills' => [
                    'Laravel & MySQL Architecture' => 5,
                    'API Security & Granular RBAC' => 5,
                    'GitHub/GitLab Webhook & CI/CD' => 4,
                ],
            ],
            [
                'code' => 'ATM-006',
                'name' => 'Sinta Lestari',
                'username' => 'sinta.lestari',
                'email' => 'sinta@atomia.id',
                'role' => 'employee',
                'branch' => 'HUB-BDG',
                'dept' => 'ENG',
                'position' => 'Frontend TypeScript Engineer',
                'streak' => 9,
                'manager_code' => 'ATM-003',
                'github' => 'sintalestari',
                'skills' => [
                    'React 19 & TypeScript Strict' => 5,
                    'Design System & WCAG 2.2 AA' => 4,
                ],
            ],
            [
                'code' => 'ATM-007',
                'name' => 'Raka Hidayat',
                'username' => 'raka.hidayat',
                'email' => 'raka@atomia.id',
                'role' => 'employee',
                'branch' => 'HUB-BDG',
                'dept' => 'ENG',
                'position' => 'AI & Automation Engineer',
                'streak' => 13,
                'manager_code' => 'ATM-003',
                'github' => 'rakahidayat',
                'skills' => [
                    '9Router Multi-Agent AI' => 5,
                    'Laravel & MySQL Architecture' => 4,
                    'GitHub/GitLab Webhook & CI/CD' => 4,
                ],
            ],
            [
                'code' => 'ATM-008',
                'name' => 'Maya Putri',
                'username' => 'maya.putri',
                'email' => 'maya@atomia.id',
                'role' => 'employee',
                'branch' => 'HQ-JKT',
                'dept' => 'PRD',
                'position' => 'Product UI/UX Designer',
                'streak' => 8,
                'manager_code' => 'ATM-004',
                'github' => 'mayaputri-ux',
                'skills' => [
                    'Design System & WCAG 2.2 AA' => 5,
                    'Technical Copywriting & Docs' => 4,
                    'React 19 & TypeScript Strict' => 3,
                ],
            ],
            [
                'code' => 'ATM-009',
                'name' => 'Fajar Nugroho',
                'username' => 'fajar.nugroho',
                'email' => 'fajar@atomia.id',
                'role' => 'employee',
                'branch' => 'HUB-BDG',
                'dept' => 'OPS',
                'position' => 'Quality Assurance & Operations Analyst',
                'streak' => 7,
                'manager_code' => 'ATM-003',
                'github' => 'fajarnugroho-qa',
                'skills' => [
                    'Automated QA & Feature Testing' => 5,
                    'API Security & Granular RBAC' => 4,
                ],
            ],
            [
                'code' => 'ATM-010',
                'name' => 'Citra Permata',
                'username' => 'citra.permata',
                'email' => 'citra@atomia.id',
                'role' => 'employee',
                'branch' => 'HUB-BDG',
                'dept' => 'ENG',
                'position' => 'Frontend TypeScript Engineer',
                'streak' => 6,
                'manager_code' => 'ATM-003',
                'github' => 'citrapermata',
                'skills' => [
                    'React 19 & TypeScript Strict' => 4,
                    'Design System & WCAG 2.2 AA' => 4,
                    'Automated QA & Feature Testing' => 3,
                ],
            ],
            [
                'code' => 'ATM-011',
                'name' => 'Bagas Kurniawan',
                'username' => 'bagas.kurniawan',
                'email' => 'bagas@atomia.id',
                'role' => 'employee',
                'branch' => 'HUB-BDG',
                'dept' => 'ENG',
                'position' => 'Senior Backend Laravel Engineer',
                'streak' => 10,
                'manager_code' => 'ATM-003',
                'github' => 'bagaskurniawan',
                'skills' => [
                    'Laravel & MySQL Architecture' => 4,
                    'API Security & Granular RBAC' => 4,
                    'Automated QA & Feature Testing' => 4,
                ],
            ],
            [
                'code' => 'ATM-012',
                'name' => 'Tiara Anindya',
                'username' => 'tiara.anindya',
                'email' => 'tiara@atomia.id',
                'role' => 'employee',
                'branch' => 'HQ-JKT',
                'dept' => 'HRG',
                'position' => 'People Operations Specialist',
                'streak' => 9,
                'manager_code' => 'ATM-002',
                'github' => null,
                'skills' => [
                    'HRIS & Governance Compliance' => 4,
                    'Technical Copywriting & Docs' => 4,
                ],
            ],
        ];

        $userIdByCode = [];

        foreach ($employees as $emp) {
            DB::table('users')->updateOrInsert(
                ['email' => $emp['email']],
                [
                    'company_id' => $companyId,
                    'branch_id' => $branchIds[$emp['branch']],
                    'department_id' => $departmentIds[$emp['dept']],
                    'position_id' => $positionIds[$emp['position']],
                    'role' => $emp['role'],
                    'role_id' => $roleIds[$emp['role']],
                    'employee_code' => $emp['code'],
                    'name' => $emp['name'],
                    'username' => $emp['username'],
                    'password' => $sharedPasswordHash,
                    'current_streak' => $emp['streak'],
                    'employment_status' => 'active',
                    'email_verified_at' => $now,
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );

            $userId = (int) DB::table('users')->where('email', $emp['email'])->value('id');
            $userIdByCode[$emp['code']] = $userId;

            foreach ($emp['skills'] as $skillName => $level) {
                DB::table('user_skills')->updateOrInsert(
                    ['user_id' => $userId, 'skill_id' => $skillIds[$skillName]],
                    [
                        'proficiency_level' => $level,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ],
                );
            }

            if ($emp['github'] !== null) {
                DB::table('user_channel_identities')->updateOrInsert(
                    ['user_id' => $userId, 'channel_type' => 'github'],
                    [
                        'external_identifier' => $emp['github'],
                        'verified_at' => $now,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ],
                );
            }

            foreach (['morning_briefing', 'pull_ahead', 'hrd_decision', 'blocker_alert'] as $category) {
                DB::table('notification_preferences')->updateOrInsert(
                    ['user_id' => $userId, 'event_category' => $category],
                    [
                        'in_app_enabled' => true,
                        'email_enabled' => true,
                        'telegram_enabled' => true,
                        'whatsapp_enabled' => false,
                        'slack_enabled' => false,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ],
                );
            }
        }

        foreach ($employees as $emp) {
            if ($emp['manager_code'] !== null && isset($userIdByCode[$emp['manager_code']])) {
                User::query()
                    ->whereKey($userIdByCode[$emp['code']])
                    ->update(['manager_id' => $userIdByCode[$emp['manager_code']]]);
            }
        }

        $deptHeads = [
            'ENG' => 'ATM-003',
            'PRD' => 'ATM-004',
            'HRG' => 'ATM-002',
            'OPS' => 'ATM-003',
        ];

        foreach ($deptHeads as $deptCode => $headEmpCode) {
            if (isset($departmentIds[$deptCode], $userIdByCode[$headEmpCode])) {
                DB::table('departments')
                    ->where('id', $departmentIds[$deptCode])
                    ->update(['head_user_id' => $userIdByCode[$headEmpCode]]);
            }
        }
    }
}
