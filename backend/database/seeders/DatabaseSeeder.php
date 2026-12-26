<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Menjalankan seluruh seeder domain realistis perusahaan, HRIS, RBAC, dan proyek 30 hari.
     */
    public function run(): void
    {
        $this->call([
            OrganizationSeeder::class,
            RbacSeeder::class,
            EmployeeAndSkillSeeder::class,
            HrisShiftHolidayLeaveSeeder::class,
            SampleProjectAndRulesSeeder::class,
        ]);
    }
}
