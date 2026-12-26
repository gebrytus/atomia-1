<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseSeedersTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Memastikan seluruh seeder G-39 s.d. G-42 terisi lengkap, realistis, dan idempoten saat dijalankan ulang.
     */
    public function test_enterprise_seeders_populate_realistic_organization_hris_and_30_day_project_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, DB::table('companies')->count());
        $this->assertSame(2, DB::table('branches')->count());
        $this->assertSame(4, DB::table('departments')->count());
        $this->assertSame(10, DB::table('positions')->count());
        $this->assertSame(5, DB::table('roles')->count());
        $this->assertSame(12, DB::table('users')->count());
        $this->assertSame(3, DB::table('work_shifts')->count());
        $this->assertGreaterThanOrEqual(8, DB::table('company_holidays')->count());
        $this->assertSame(4, DB::table('leave_types')->count());
        $this->assertGreaterThanOrEqual(72, DB::table('leave_balances')->count());
        $this->assertSame(4, DB::table('violation_rules')->count());

        $project = DB::table('projects')->where('code', 'PRJ-ADMIN-ROLE')->first();
        $this->assertNotNull($project);
        $this->assertSame('Modul Admin Role', $project->name);

        $this->assertSame(4, DB::table('project_milestones')->where('project_id', $project->id)->count());
        $this->assertSame(30, DB::table('tasks')->where('project_id', $project->id)->count());
        $this->assertSame(60, DB::table('task_acceptance_criteria')->count());
        $this->assertSame(29, DB::table('task_dependencies')->count());
    }
}
