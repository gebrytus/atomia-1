<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HrisShiftHolidayLeaveSeeder extends Seeder
{
    /**
     * Menyiapkan master shift kerja, penugasan shift, kalender libur 2026/2027, jenis cuti, dan saldo cuti awal (G-41).
     */
    public function run(): void
    {
        $companyId = (int) DB::table('companies')->where('code', 'ATOMIA-ID')->value('id');
        if ($companyId === 0) {
            $this->call([
                OrganizationSeeder::class,
                EmployeeAndSkillSeeder::class,
            ]);
            $companyId = (int) DB::table('companies')->where('code', 'ATOMIA-ID')->value('id');
        }

        $now = now();

        $shifts = [
            [
                'name' => 'Shift Reguler Pagi',
                'start_time' => '08:00:00',
                'end_time' => '17:00:00',
                'dispatch_time' => '04:00:00',
                'report_deadline_time' => '17:00:00',
                'is_overnight' => false,
            ],
            [
                'name' => 'Shift Rekayasa Fleksibel',
                'start_time' => '09:00:00',
                'end_time' => '18:00:00',
                'dispatch_time' => '04:00:00',
                'report_deadline_time' => '18:00:00',
                'is_overnight' => false,
            ],
            [
                'name' => 'Shift Operasional Malam',
                'start_time' => '22:00:00',
                'end_time' => '06:00:00',
                'dispatch_time' => '20:00:00',
                'report_deadline_time' => '06:00:00',
                'is_overnight' => true,
            ],
        ];

        $shiftIds = [];
        foreach ($shifts as $shift) {
            DB::table('work_shifts')->updateOrInsert(
                ['company_id' => $companyId, 'name' => $shift['name']],
                [
                    'start_time' => $shift['start_time'],
                    'end_time' => $shift['end_time'],
                    'dispatch_time' => $shift['dispatch_time'],
                    'report_deadline_time' => $shift['report_deadline_time'],
                    'is_overnight' => $shift['is_overnight'],
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );

            $shiftIds[$shift['name']] = (int) DB::table('work_shifts')
                ->where('company_id', $companyId)
                ->where('name', $shift['name'])
                ->value('id');
        }

        $holidays = [
            ['date' => '2026-08-17', 'name' => 'Hari Kemerdekaan Republik Indonesia', 'is_national' => true],
            ['date' => '2026-12-25', 'name' => 'Hari Raya Natal', 'is_national' => true],
            ['date' => '2027-01-01', 'name' => 'Tahun Baru Masehi 2027', 'is_national' => true],
            ['date' => '2027-02-08', 'name' => 'Isra Mikraj Nabi Muhammad SAW', 'is_national' => true],
            ['date' => '2027-02-17', 'name' => 'Tahun Baru Imlek 2578 Kongzili', 'is_national' => true],
            ['date' => '2027-03-09', 'name' => 'Hari Suci Nyepi Tahun Baru Saka 1949', 'is_national' => true],
            ['date' => '2027-03-20', 'name' => 'Hari Raya Idulfitri 1448 Hijriah', 'is_national' => true],
            ['date' => '2027-05-01', 'name' => 'Hari Buruh Internasional', 'is_national' => true],
        ];

        foreach ($holidays as $holiday) {
            $existingHolidayId = DB::table('company_holidays')
                ->where('company_id', $companyId)
                ->whereNull('branch_id')
                ->where('holiday_date', $holiday['date'])
                ->value('id');

            if ($existingHolidayId !== null) {
                DB::table('company_holidays')
                    ->where('id', (int) $existingHolidayId)
                    ->update([
                        'name' => $holiday['name'],
                        'is_national' => $holiday['is_national'],
                        'pause_ai_dispatch' => true,
                        'updated_at' => $now,
                    ]);
            } else {
                DB::table('company_holidays')->insert([
                    'company_id' => $companyId,
                    'branch_id' => null,
                    'holiday_date' => $holiday['date'],
                    'name' => $holiday['name'],
                    'is_national' => $holiday['is_national'],
                    'pause_ai_dispatch' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $leaveTypes = [
            [
                'code' => 'ANNUAL',
                'name' => 'Cuti Tahunan',
                'quota' => 12,
                'requires_attachment' => false,
                'auto_shift_tasks' => true,
            ],
            [
                'code' => 'SICK',
                'name' => 'Izin Sakit',
                'quota' => 14,
                'requires_attachment' => true,
                'auto_shift_tasks' => true,
            ],
            [
                'code' => 'EMERGENCY',
                'name' => 'Izin Mendesak Keluarga',
                'quota' => 3,
                'requires_attachment' => false,
                'auto_shift_tasks' => true,
            ],
            [
                'code' => 'MATERNITY',
                'name' => 'Cuti Melahirkan',
                'quota' => 90,
                'requires_attachment' => true,
                'auto_shift_tasks' => true,
            ],
        ];

        $leaveTypeIds = [];
        foreach ($leaveTypes as $type) {
            DB::table('leave_types')->updateOrInsert(
                ['company_id' => $companyId, 'code' => $type['code']],
                [
                    'name' => $type['name'],
                    'default_annual_quota' => $type['quota'],
                    'requires_attachment' => $type['requires_attachment'],
                    'auto_shift_tasks' => $type['auto_shift_tasks'],
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );

            $leaveTypeIds[$type['code']] = (int) DB::table('leave_types')
                ->where('company_id', $companyId)
                ->where('code', $type['code'])
                ->value('id');
        }

        $users = DB::table('users')
            ->where('company_id', $companyId)
            ->orderBy('id')
            ->get(['id', 'employee_code']);

        foreach ($users as $user) {
            $userId = (int) $user->id;
            $targetShiftId = $user->employee_code === 'ATM-009'
                ? $shiftIds['Shift Operasional Malam']
                : $shiftIds['Shift Reguler Pagi'];

            $hasShift = DB::table('employee_shift_assignments')
                ->where('user_id', $userId)
                ->where('is_active', true)
                ->exists();

            if (! $hasShift) {
                DB::table('employee_shift_assignments')->insert([
                    'user_id' => $userId,
                    'work_shift_id' => $targetShiftId,
                    'effective_from' => '2026-01-01',
                    'effective_until' => null,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach ([2026, 2027] as $year) {
                foreach (['ANNUAL' => 12, 'SICK' => 14, 'EMERGENCY' => 3] as $code => $quota) {
                    DB::table('leave_balances')->updateOrInsert(
                        [
                            'user_id' => $userId,
                            'leave_type_id' => $leaveTypeIds[$code],
                            'year' => $year,
                        ],
                        [
                            'allocated_days' => $quota,
                            'used_days' => 0,
                            'remaining_days' => $quota,
                            'updated_at' => $now,
                            'created_at' => $now,
                        ],
                    );
                }
            }
        }
    }
}
