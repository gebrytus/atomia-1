<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Workforce\EveningAuditService;
use App\Services\Workforce\MorningDispatchService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AutonomousAgentsAndWebhooksTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Menguji Planner Agent WBS 30 hari, Prompt Versioning, dan auto-sync GitHub Issues saat Publish (G-21 & G-30).
     */
    public function test_planner_agent_generates_30_day_wbs_with_prompt_versioning_and_syncs_github_issues(): void
    {
        config([
            'ai.api_key' => '',
            'integrations.github.token' => 'ghp-fake-token',
        ]);

        $issueSeq = 500;
        Http::fake([
            'https://api.github.com/repos/*/issues' => function () use (&$issueSeq) {
                $issueSeq++;

                return Http::response([
                    'number' => $issueSeq,
                    'html_url' => "https://github.com/genthaandikaa/atomia/issues/{$issueSeq}",
                ], 201);
            },
        ]);

        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'super_admin')->firstOrFail();
        $pm = User::query()->where('role', 'pm')->firstOrFail();
        $project = DB::table('projects')->where('code', 'PRJ-ADMIN-ROLE')->firstOrFail();

        $promptRes = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/ai/prompts', [
            'agent_key' => 'planner',
            'system_prompt' => 'Kamu adalah Planner Agent v2 yang menyusun WBS 30 hari sangat terukur.',
            'user_prompt_template' => '{{context_json}}',
            'activate' => true,
        ]);

        $promptRes->assertCreated()->assertJsonPath('data.version', 2);

        $wbsRes = $this->actingAs($pm, 'sanctum')
            ->postJson("/api/v1/projects/{$project->id}/ai-breakdown");

        $wbsRes
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.tasks_count', 30);

        DB::table('external_task_links')->delete();

        $publishRes = $this->actingAs($pm, 'sanctum')
            ->postJson("/api/v1/projects/{$project->id}/publish");

        $publishRes
            ->assertOk()
            ->assertJsonPath('data.git_sync.synced_count', 30);

        $this->assertSame(30, DB::table('external_task_links')->count());
    }

    /**
     * Menguji idempotensi scheduler 04:00 WIB, guard cuti yang menggeser jadwal tanpa penalti, dan guard hari libur (G-22).
     */
    public function test_morning_dispatch_is_idempotent_and_respects_approved_leave_and_holidays(): void
    {
        config(['ai.api_key' => '']);
        $this->seed(DatabaseSeeder::class);

        $project = DB::table('projects')->where('code', 'PRJ-ADMIN-ROLE')->firstOrFail();
        $firstTask = DB::table('tasks')
            ->where('project_id', $project->id)
            ->orderBy('day_sequence')
            ->firstOrFail();

        $dispatchDate = (string) $firstTask->scheduled_date;
        $assigneeId = (int) $firstTask->assigned_to;

        // Buat karyawan kedua memiliki tugas di tanggal yang sama namun sedang cuti approved.
        $leaveEmployee = User::query()
            ->where('role', 'employee')
            ->where('id', '!=', $assigneeId)
            ->firstOrFail();

        $leaveTaskId = DB::table('tasks')->insertGetId([
            'project_id' => $project->id,
            'assigned_to' => $leaveEmployee->id,
            'day_sequence' => 99,
            'scheduled_date' => $dispatchDate,
            'original_scheduled_date' => $dispatchDate,
            'title' => 'Tugas Karyawan Sedang Cuti',
            'priority' => 'medium',
            'status' => 'scheduled',
            'is_pull_ahead' => false,
            'pull_ahead_penalty_exempt' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $annualLeaveTypeId = (int) DB::table('leave_types')->where('code', 'ANNUAL')->value('id');
        DB::table('leave_requests')->insert([
            'user_id' => $leaveEmployee->id,
            'leave_type_id' => $annualLeaveTypeId,
            'start_date' => $dispatchDate,
            'end_date' => $dispatchDate,
            'total_days' => 1,
            'reason' => 'Keperluan keluarga terjadwal',
            'status' => 'approved',
            'ai_schedule_shifted' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        /** @var MorningDispatchService $dispatcher */
        $dispatcher = app(MorningDispatchService::class);

        $firstRun = $dispatcher->dispatchForDate($dispatchDate);
        $this->assertGreaterThanOrEqual(1, $firstRun['dispatched_count']);
        $this->assertSame(1, $firstRun['skipped_leave_count']);
        $this->assertGreaterThanOrEqual(1, $firstRun['shifted_tasks_count']);

        $shiftedTask = DB::table('tasks')->where('id', $leaveTaskId)->firstOrFail();
        $this->assertNotSame($dispatchDate, $shiftedTask->scheduled_date);
        $this->assertSame('scheduled', $shiftedTask->status);

        $notificationsAfterFirst = DB::table('notifications')->where('category', 'morning_briefing')->count();

        // Jalankan kali kedua di tanggal sama -> wajib idempoten (0 duplikasi).
        $secondRun = $dispatcher->dispatchForDate($dispatchDate);
        $this->assertSame(0, $secondRun['dispatched_count']);
        $this->assertGreaterThanOrEqual(1, $secondRun['skipped_already_dispatched']);
        $this->assertSame($notificationsAfterFirst, DB::table('notifications')->where('category', 'morning_briefing')->count());
    }

    /**
     * Menguji Zero-Penalty Pull-Ahead (< 15:00 unlock), evaluasi 17:00 (0 penalti Pull-Ahead vs eskalasi wajib),
     * HRD Approval + SP1 Drafter, Dispute Mediator, dan Analyst Burnout Rebalancing (G-23, G-24, G-25, G-26).
     */
    public function test_zero_penalty_pull_ahead_evening_escalation_hrd_sp_drafter_mediator_and_burnout_rebalance(): void
    {
        config(['ai.api_key' => '']);
        $this->seed(DatabaseSeeder::class);

        $project = DB::table('projects')->where('code', 'PRJ-ADMIN-ROLE')->firstOrFail();
        $employee = User::query()->where('employee_code', 'ATM-005')->firstOrFail();
        $secondEmployee = User::query()->where('employee_code', 'ATM-006')->firstOrFail();
        $hrd = User::query()->where('role', 'hrd')->firstOrFail();
        $deptHead = User::query()->where('role', 'dept_head')->firstOrFail();

        $day1Task = DB::table('tasks')
            ->where('project_id', $project->id)
            ->where('assigned_to', $employee->id)
            ->orderBy('day_sequence')
            ->firstOrFail();

        $activeDate = (string) $day1Task->scheduled_date;

        // Pastikan task berikutnya milik employee yang sama tidak terblokir task orang lain agar langsung unlock saat Pull-Ahead.
        $nextEmployeeTask = DB::table('tasks')
            ->where('project_id', $project->id)
            ->where('assigned_to', $employee->id)
            ->where('day_sequence', '>', $day1Task->day_sequence)
            ->orderBy('day_sequence')
            ->firstOrFail();
        DB::table('task_dependencies')->where('task_id', $nextEmployeeTask->id)->delete();

        // Tambahkan 1 task wajib karyawan kedua pada tanggal sama yang sengaja tidak dikirim sampai 17:00.
        $missedMandatoryTaskId = DB::table('tasks')->insertGetId([
            'project_id' => $project->id,
            'assigned_to' => $secondEmployee->id,
            'day_sequence' => 98,
            'scheduled_date' => $activeDate,
            'original_scheduled_date' => $activeDate,
            'title' => 'Tugas Wajib Belum Lapor Sore',
            'priority' => 'high',
            'status' => 'in_progress',
            'is_pull_ahead' => false,
            'pull_ahead_penalty_exempt' => false,
            'dispatched_at' => $activeDate.' 04:00:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        /** @var MorningDispatchService $morningDispatch */
        $morningDispatch = app(MorningDispatchService::class);
        $morningDispatch->dispatchForDate($activeDate);

        $criterionIds = DB::table('task_acceptance_criteria')
            ->where('task_id', $day1Task->id)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        // Submit pukul 12:00 WIB (< 15:00) -> lulus Auditor Agent -> unlock task besok berstatus pull_ahead_active!
        $submitRes = $this->actingAs($employee, 'sanctum')
            ->postJson("/api/v1/tasks/{$day1Task->id}/reports", [
                'summary' => 'Migrasi tabel roles & permissions selesai beserta indeks unik dan lulus feature test.',
                'work_duration_minutes' => 210,
                'checked_criteria_ids' => $criterionIds,
                'submitted_at' => $activeDate.' 12:00:00',
                'evidences' => [
                    [
                        'evidence_type' => 'github_pr',
                        'title' => 'PR #101 Skema RBAC',
                        'url_or_path' => 'https://github.com/genthaandikaa/atomia/pull/101',
                    ],
                ],
            ]);

        $submitRes
            ->assertCreated()
            ->assertJsonPath('data.task_status', 'completed')
            ->assertJsonPath('data.unlocked_pull_ahead_task.id', $nextEmployeeTask->id)
            ->assertJsonPath('data.unlocked_pull_ahead_task.status', 'pull_ahead_active');

        // Evaluasi 17:00 WIB: Pull-Ahead yang belum tuntas WAJIB 0 penalti, sedangkan tugas wajib terlewat dieskalasi ke HRD!
        /** @var EveningAuditService $eveningAudit */
        $eveningAudit = app(EveningAuditService::class);
        $eodStats = $eveningAudit->evaluateDeadlineForDate($activeDate);

        $this->assertSame(1, $eodStats['zero_penalty_pull_ahead']);
        $this->assertGreaterThanOrEqual(1, $eodStats['escalated_to_hrd']);
        $this->assertSame(0, DB::table('point_ledgers')->where('user_id', $employee->id)->count());

        $escalatedReport = DB::table('daily_reports')->where('task_id', $missedMandatoryTaskId)->firstOrFail();

        // HRD mengonfirmasi pelanggaran 35 poin -> memicu point_ledgers, Messenger Agent, dan SP Drafter Agent (SP1 >= 31)!
        $hrdRes = $this->actingAs($hrd, 'sanctum')
            ->postJson("/api/v1/approvals/{$escalatedReport->id}/decide", [
                'decision' => 'violation_confirmed',
                'points_delta' => 35,
                'reviewer_note' => 'Laporan wajib terlewat tanpa konfirmasi blocker.',
            ]);

        $hrdRes
            ->assertOk()
            ->assertJsonPath('data.total_violation_points', 35)
            ->assertJsonPath('data.drafted_warning_letter.level', 'SP1');

        $approvalId = (int) $hrdRes->json('data.approval_id');

        // Ajukan banding lalu jalankan Dispute Mediator Agent.
        $disputeId = DB::table('violation_disputes')->insertGetId([
            'hrd_approval_id' => $approvalId,
            'user_id' => $secondEmployee->id,
            'reason' => 'Terjadi gangguan jaringan ISP kantor cabang sejak pukul 15:30 WIB.',
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($hrd, 'sanctum')
            ->postJson("/api/v1/disputes/{$disputeId}/mediate")
            ->assertOk()
            ->assertJsonPath('data.dispute_id', $disputeId);

        $this->assertNotNull(DB::table('violation_disputes')->where('id', $disputeId)->value('ai_mediator_summary'));

        // Analyst Agent Burnout Scan & Rebalance approval.
        DB::table('overtime_requests')->insert([
            'user_id' => $employee->id,
            'work_date' => $activeDate,
            'start_time' => '18:00:00',
            'end_time' => '22:00:00',
            'duration_minutes' => 240,
            'reason' => 'Lembur integrasi skema keamanan',
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $scanRes = $this->actingAs($deptHead, 'sanctum')->postJson('/api/v1/ai/rebalance/scan');
        $scanRes->assertOk();
        $this->assertGreaterThanOrEqual(1, (int) $scanRes->json('data.recommendations_created'));

        $recId = (int) $scanRes->json('data.recommendations.0.id');
        $this->actingAs($deptHead, 'sanctum')
            ->patchJson("/api/v1/ai/rebalance/{$recId}", ['decision' => 'approved'])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');
    }

    /**
     * Menguji pairing Telegram 6 digit, perintah /today /checkin /blocker, WhatsApp guard, GitHub HMAC-SHA256 auto-evidence, dan Replay (G-27..G-31 & G-34).
     */
    public function test_telegram_pairing_commands_whatsapp_guard_github_hmac_auto_evidence_replay_and_demo_simulator(): void
    {
        config([
            'ai.api_key' => '',
            'integrations.telegram.bot_token' => '123456:TEST-TG-TOKEN',
            'integrations.telegram.webhook_secret' => 'tg-secret-token-99',
            'integrations.whatsapp.webhook_secret' => 'wa-secret-token-88',
            'integrations.github.webhook_secret' => 'gh-hmac-secret-77',
        ]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]], 200),
        ]);

        $this->seed(DatabaseSeeder::class);

        $employee = User::query()->where('employee_code', 'ATM-005')->firstOrFail();
        $admin = User::query()->where('role', 'super_admin')->firstOrFail();
        $task = DB::table('tasks')->where('assigned_to', $employee->id)->orderBy('day_sequence')->firstOrFail();

        // 1. Buat kode pairing Telegram 6 digit.
        $pairRes = $this->actingAs($employee, 'sanctum')->postJson('/api/v1/integrations/pairing-code', [
            'channel_type' => 'telegram_bot',
        ]);
        $pairRes->assertCreated();
        $code = (string) $pairRes->json('data.pairing_code');
        $this->assertSame(6, strlen($code));

        // Secret salah -> 401.
        $this->postJson('/api/v1/webhooks/telegram', ['update_id' => 1], [
            'X-Telegram-Bot-Api-Secret-Token' => 'wrong',
        ])->assertUnauthorized();

        // /start <code> -> terhubung!
        $this->postJson('/api/v1/webhooks/telegram', [
            'update_id' => 1001,
            'message' => ['chat' => ['id' => 778899], 'text' => "/start {$code}"],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret-token-99'])
            ->assertOk()
            ->assertJsonPath('data.command', '/start');

        // Duplicate update_id -> idempotent duplicate=true.
        $this->postJson('/api/v1/webhooks/telegram', [
            'update_id' => 1001,
            'message' => ['chat' => ['id' => 778899], 'text' => "/start {$code}"],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret-token-99'])
            ->assertOk()
            ->assertJsonPath('data.duplicate', true);

        // /checkin & /blocker via Telegram.
        $this->postJson('/api/v1/webhooks/telegram', [
            'update_id' => 1002,
            'message' => ['chat' => ['id' => 778899], 'text' => '/checkin'],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret-token-99'])->assertOk();

        $this->assertDatabaseHas('attendances', [
            'user_id' => $employee->id,
            'source_channel' => 'telegram_bot',
        ]);

        $this->postJson('/api/v1/webhooks/telegram', [
            'update_id' => 1003,
            'message' => ['chat' => ['id' => 778899], 'text' => '/blocker Menunggu pembukaan firewall database staging'],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret-token-99'])->assertOk();

        $this->assertDatabaseHas('task_blockers', ['reported_by' => $employee->id]);

        // 2. WhatsApp webhook secret guard.
        $this->postJson('/api/v1/webhooks/whatsapp', ['message_id' => 'w1'])->assertUnauthorized();
        $this->postJson('/api/v1/webhooks/whatsapp', [
            'message_id' => 'w1',
            'from' => '628123456789',
            'text' => 'halo',
        ], ['X-WhatsApp-Webhook-Secret' => 'wa-secret-token-88'])->assertOk();

        // 3. GitHub HMAC-SHA256 verification & PR auto-evidence.
        $prBodyArray = [
            'action' => 'opened',
            'repository' => ['full_name' => 'genthaandikaa/atomia'],
            'pull_request' => [
                'title' => "[CD-{$task->id}] Implementasi skema RBAC",
                'body' => "Menyelesaikan [CD-{$task->id}]",
                'html_url' => 'https://github.com/genthaandikaa/atomia/pull/205',
                'changed_files' => 3,
                'additions' => 95,
                'deletions' => 4,
                'head' => ['sha' => 'abc12345def'],
            ],
        ];
        $rawJson = json_encode($prBodyArray, JSON_THROW_ON_ERROR);
        $validHmac = 'sha256='.hash_hmac('sha256', $rawJson, 'gh-hmac-secret-77');

        // Invalid HMAC -> 401.
        $this->call(
            'POST',
            '/api/v1/webhooks/github',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_HUB_SIGNATURE_256' => 'sha256=invalid',
                'HTTP_X_GITHUB_EVENT' => 'pull_request',
            ],
            $rawJson,
        )->assertUnauthorized();

        // Valid HMAC -> auto-evidence masuk ke report_evidences!
        $ghRes = $this->call(
            'POST',
            '/api/v1/webhooks/github',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_HUB_SIGNATURE_256' => $validHmac,
                'HTTP_X_GITHUB_EVENT' => 'pull_request',
                'HTTP_X_GITHUB_DELIVERY' => 'gh-deliv-001',
            ],
            $rawJson,
        );

        $ghRes->assertOk()->assertJsonPath('data.matched_task_id', $task->id);
        $this->assertDatabaseHas('report_evidences', [
            'evidence_type' => 'github_pr',
            'url_or_path' => 'https://github.com/genthaandikaa/atomia/pull/205',
            'is_auto_verified' => 1,
        ]);

        // 4. 1-Klik Webhook Replay oleh Super Admin.
        $anyLogId = (int) DB::table('integration_webhook_logs')->value('id');
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/integrations/logs/{$anyLogId}/replay")
            ->assertOk()
            ->assertJsonPath('status', true);

        // 5. Demo Time-Travel Simulator End-to-End 1-klik per tahap.
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/demo/simulate-0400')->assertOk();
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/demo/simulate-git-pr')->assertOk();
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/demo/simulate-1200')->assertOk();
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/demo/simulate-1700')->assertOk();
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/demo/simulate-burnout')->assertOk();
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/demo/reset')->assertOk();
    }

    /**
     * Menguji Artisan scheduler commands, hari libur perusahaan, promosi Pull-Ahead keesokan pagi, dan webhook GitLab (G-22, G-23, G-31, G-35).
     */
    public function test_artisan_scheduler_commands_holiday_pause_pull_ahead_morning_promotion_and_gitlab_webhook(): void
    {
        config([
            'ai.api_key' => '',
            'integrations.gitlab.webhook_secret' => 'gl-secret-55',
        ]);

        $this->seed(DatabaseSeeder::class);

        $companyId = (int) DB::table('companies')->where('code', 'ATOMIA-ID')->value('id');
        $employee = User::query()->where('employee_code', 'ATM-005')->firstOrFail();
        $task = DB::table('tasks')->where('assigned_to', $employee->id)->orderBy('day_sequence')->firstOrFail();

        // 1. Uji hari libur nasional menjeda dispatch dan menggeser jadwal tugas +1 hari kerja.
        $holidayDate = '2026-12-25';
        DB::table('tasks')->where('id', $task->id)->update([
            'scheduled_date' => $holidayDate,
            'status' => 'scheduled',
            'dispatched_at' => null,
        ]);

        $this->artisan("chronodesk:dispatch-morning --date={$holidayDate}")->assertExitCode(0);

        $afterHoliday = DB::table('tasks')->where('id', $task->id)->firstOrFail();
        $this->assertNotSame($holidayDate, $afterHoliday->scheduled_date);
        $this->assertNull($afterHoliday->dispatched_at);

        // 2. Uji promosi tugas pull_ahead_active menjadi tugas utama in_progress pada pagi hari berikutnya.
        $nextWorkDate = '2026-12-28';
        DB::table('tasks')->where('id', $task->id)->update([
            'status' => 'pull_ahead_active',
            'is_pull_ahead' => true,
            'scheduled_date' => '2026-12-29',
        ]);

        $this->artisan("chronodesk:dispatch-morning --date={$nextWorkDate}")->assertExitCode(0);

        $promoted = DB::table('tasks')->where('id', $task->id)->firstOrFail();
        $this->assertSame('in_progress', $promoted->status);
        $this->assertSame(0, (int) $promoted->is_pull_ahead);
        $this->assertSame($nextWorkDate, $promoted->scheduled_date);

        // 3. Uji GitLab X-Gitlab-Token guard & Merge Request auto-evidence.
        $this->postJson('/api/v1/webhooks/gitlab', ['object_kind' => 'merge_request'])->assertUnauthorized();

        $this->postJson('/api/v1/webhooks/gitlab', [
            'project' => ['path_with_namespace' => 'genthaandikaa/atomia'],
            'object_attributes' => [
                'title' => "[CD-{$task->id}] Merge Request RBAC",
                'description' => "Menyelesaikan [CD-{$task->id}]",
                'url' => 'https://gitlab.com/genthaandikaa/atomia/-/merge_requests/12',
                'state' => 'opened',
                'last_commit' => ['id' => 'glsha998877'],
            ],
        ], [
            'X-Gitlab-Token' => 'gl-secret-55',
            'X-Gitlab-Event-UUID' => 'gl-uuid-001',
        ])->assertOk()->assertJsonPath('data.matched_task_id', $task->id);

        $this->assertDatabaseHas('report_evidences', [
            'evidence_type' => 'gitlab_mr',
            'is_auto_verified' => 1,
        ]);

        $this->artisan("chronodesk:evaluate-evening --date={$nextWorkDate}")->assertExitCode(0);
        $this->assertGreaterThan(0, $companyId);
    }
}
