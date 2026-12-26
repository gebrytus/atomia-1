<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

use App\Models\User;
use App\Repositories\Interfaces\AutonomousWorkforceRepositoryInterface;
use App\Services\AI\AiOrchestratorService;
use App\Services\Integrations\GitSyncService;
use App\Services\Security\SecurityAuditLogger;
use Carbon\CarbonImmutable;

class PlannerAgentService
{
    /**
     * Inisialisasi PlannerAgentService dengan orchestrator AI, repository workforce, GitSync, dan AuditLogger.
     */
    public function __construct(
        private readonly AiOrchestratorService $orchestrator,
        private readonly AutonomousWorkforceRepositoryInterface $workforceRepository,
        private readonly GitSyncService $gitSyncService,
        private readonly SecurityAuditLogger $auditLogger,
    ) {}

    /**
     * Memecah brief proyek bulanan menjadi 30 micro-task harian unik beserta criteria berbobot 100% dan dependencies (G-21).
     *
     * @return array{project: array<string, mixed>, model_used: string, used_fallback: bool, tasks_count: int, tasks: array<int, array<string, mixed>>}
     */
    public function generateThirtyDayBreakdown(int $projectId, User $actor): array
    {
        $project = $this->workforceRepository->findProjectOrFail($projectId);
        $members = $this->workforceRepository->listProjectMembersWithSkills($projectId);
        $memories = $this->orchestrator->listMemories('project', $projectId, 'planner');

        $startDate = CarbonImmutable::parse((string) $project['start_date']);
        $skipWeekends = (bool) $project['skip_weekends'];
        $workdays = $this->calculateThirtyWorkdays($startDate, $skipWeekends);

        $systemPrompt = 'Kamu adalah Planner Agent (WBS Architect). Pecah proyek menjadi tepat 30 micro-task harian unik (day_sequence 1 s.d. 30). '
            .'Setiap task wajib memiliki title, description, priority (high|medium|low), assignee_user_id (dari daftar anggota), '
            .'depends_on_day (integer hari sebelumnya atau null), dan criteria (array 2-3 item berisi criterion_text, weight_percent total 100, is_mandatory boolean). '
            .'Kembalikan JSON {"milestones": [{"week_number": 1, "title": "..."}], "tasks": [...]}.';

        $userPrompt = json_encode([
            'project_name' => $project['name'],
            'goal_brief' => $project['goal_brief'],
            'members' => $members,
            'prior_memories' => array_column($memories, 'memory_summary'),
        ], JSON_THROW_ON_ERROR);

        $aiResult = $this->orchestrator->runJsonAgentGracefully(
            agentKey: 'planner',
            systemPrompt: $systemPrompt,
            userPrompt: $userPrompt,
            requiredKeys: ['tasks'],
            fallbackFactory: fn (): array => $this->buildDeterministicThirtyDayPlan($project, $members),
        );

        $normalizedMilestones = $this->normalizeMilestones($aiResult['data']['milestones'] ?? [], $project, $workdays);
        $normalizedTasks = $this->normalizeThirtyTasks(
            rawTasks: is_array($aiResult['data']['tasks'] ?? null) ? $aiResult['data']['tasks'] : [],
            project: $project,
            members: $members,
            workdays: $workdays,
            creatorId: (int) $actor->getKey(),
        );

        $savedTasks = $this->workforceRepository->replaceProjectWbs($projectId, $normalizedMilestones, $normalizedTasks);

        $this->orchestrator->rememberContext(
            scopeType: 'project',
            scopeId: $projectId,
            agentKey: 'planner',
            summary: "WBS 30 hari dibuat untuk '{$project['name']}' dengan ".count($savedTasks).' task unik terdistribusi.',
            importanceScore: 1.5,
        );

        return [
            'project' => $project,
            'model_used' => $aiResult['model_used'],
            'used_fallback' => $aiResult['used_fallback'],
            'tasks_count' => count($savedTasks),
            'tasks' => $savedTasks,
        ];
    }

    /**
     * Mempublikasikan jadwal proyek 30 hari dan otomatis menyinkronkan ke GitHub/GitLab Issues bila diaktifkan (G-21 & G-30).
     *
     * @return array{project: array<string, mixed>, git_sync: array<string, mixed>}
     */
    public function publishProjectSchedule(int $projectId, User $actor): array
    {
        $before = $this->workforceRepository->findProjectOrFail($projectId);
        $published = $this->workforceRepository->markProjectPublished($projectId);
        $gitSync = $this->gitSyncService->syncProjectTasksToGitIssues($projectId);

        $this->auditLogger->logConfigChange(
            actor: $actor,
            configDomain: 'project_schedule_published',
            entityId: $projectId,
            beforeState: ['status' => $before['status']],
            afterState: [
                'status' => $published['status'],
                'synced_issues' => $gitSync['synced_count'],
            ],
        );

        return [
            'project' => $published,
            'git_sync' => $gitSync,
        ];
    }

    /**
     * Menghitung 30 tanggal hari kerja berurutan sesuai kebijakan skip_weekends.
     *
     * @return array<int, CarbonImmutable>
     */
    private function calculateThirtyWorkdays(CarbonImmutable $start, bool $skipWeekends): array
    {
        $days = [];
        $cursor = $start;

        while (count($days) < 30) {
            if (! $skipWeekends || ! $cursor->isWeekend()) {
                $days[] = $cursor;
            }
            $cursor = $cursor->addDay();
        }

        return $days;
    }

    /**
     * Menormalisasi 4 milestone mingguan proyek.
     *
     * @param  array<string, mixed>  $project
     * @param  array<int, CarbonImmutable>  $workdays
     * @return array<int, array<string, mixed>>
     */
    private function normalizeMilestones(mixed $rawMilestones, array $project, array $workdays): array
    {
        $defaults = [
            1 => "Minggu 1: Arsitektur & Fondasi {$project['name']}",
            2 => "Minggu 2: Implementasi Layanan Inti & Validasi {$project['name']}",
            3 => "Minggu 3: Antarmuka Pengguna & Integrasi {$project['name']}",
            4 => "Minggu 4: Pengujian Akhir, Audit Keamanan & Rilis {$project['name']}",
        ];

        $byWeek = [];
        if (is_array($rawMilestones)) {
            foreach ($rawMilestones as $item) {
                if (is_array($item) && isset($item['week_number'], $item['title'])) {
                    $byWeek[(int) $item['week_number']] = (string) $item['title'];
                }
            }
        }

        $dueIndices = [1 => 6, 2 => 14, 3 => 22, 4 => 29];
        $normalized = [];

        foreach ($defaults as $week => $fallbackTitle) {
            $normalized[] = [
                'week_number' => $week,
                'title' => $byWeek[$week] ?? $fallbackTitle,
                'description' => "Milestone Minggu {$week} untuk {$project['name']}",
                'due_date' => $workdays[$dueIndices[$week]]->toDateString(),
            ];
        }

        return $normalized;
    }

    /**
     * Memastikan output Planner Agent selalu menghasilkan tepat 30 task unik dengan bobot criteria 100%.
     *
     * @param  array<int, mixed>  $rawTasks
     * @param  array<string, mixed>  $project
     * @param  array<int, array<string, mixed>>  $members
     * @param  array<int, CarbonImmutable>  $workdays
     * @return array<int, array<string, mixed>>
     */
    private function normalizeThirtyTasks(
        array $rawTasks,
        array $project,
        array $members,
        array $workdays,
        int $creatorId,
    ): array {
        $memberIds = array_values(array_map(static fn (array $m): int => (int) $m['user_id'], $members));
        if ($memberIds === []) {
            $memberIds = [$creatorId];
        }

        $fallbackPlan = $this->buildDeterministicThirtyDayPlan($project, $members)['tasks'];
        $indexedRaw = [];

        foreach ($rawTasks as $idx => $item) {
            if (is_array($item)) {
                $day = isset($item['day_sequence']) ? (int) $item['day_sequence'] : (isset($item['day']) ? (int) $item['day'] : ($idx + 1));
                if ($day >= 1 && $day <= 30) {
                    $indexedRaw[$day] = $item;
                }
            }
        }

        $result = [];
        for ($day = 1; $day <= 30; $day++) {
            $source = $indexedRaw[$day] ?? $fallbackPlan[$day - 1];
            $candidateAssignee = isset($source['assignee_user_id']) ? (int) $source['assignee_user_id'] : 0;
            $assigneeId = in_array($candidateAssignee, $memberIds, true)
                ? $candidateAssignee
                : $memberIds[($day - 1) % count($memberIds)];

            $priority = in_array($source['priority'] ?? '', ['high', 'medium', 'low'], true)
                ? (string) $source['priority']
                : ($day <= 10 ? 'high' : 'medium');

            $result[] = [
                'day_sequence' => $day,
                'week_number' => $day <= 7 ? 1 : ($day <= 15 ? 2 : ($day <= 23 ? 3 : 4)),
                'scheduled_date' => $workdays[$day - 1]->toDateString(),
                'assigned_to' => $assigneeId,
                'created_by' => $creatorId,
                'title' => trim((string) ($source['title'] ?? $fallbackPlan[$day - 1]['title'])),
                'description' => trim((string) ($source['description'] ?? $fallbackPlan[$day - 1]['description'])),
                'priority' => $priority,
                'depends_on_day' => $day > 1 ? ($day - 1) : 0,
                'criteria' => $this->normalizeCriteriaWeights($source['criteria'] ?? [], $day, (string) $project['name']),
            ];
        }

        return $result;
    }

    /**
     * Menormalisasi daftar acceptance criteria sehingga total weight_percent tepat 100%.
     *
     * @return array<int, array{criterion_text: string, weight_percent: int, is_mandatory: bool}>
     */
    private function normalizeCriteriaWeights(mixed $rawCriteria, int $day, string $projectName): array
    {
        $parsed = [];
        if (is_array($rawCriteria)) {
            foreach ($rawCriteria as $entry) {
                if (is_array($entry) && ! empty($entry['criterion_text'])) {
                    $parsed[] = [
                        'criterion_text' => trim((string) $entry['criterion_text']),
                        'weight_percent' => max(10, (int) ($entry['weight_percent'] ?? 50)),
                        'is_mandatory' => (bool) ($entry['is_mandatory'] ?? true),
                    ];
                }
            }
        }

        if (count($parsed) < 2) {
            return [
                [
                    'criterion_text' => "Deliverable utama Hari #{$day} untuk {$projectName} berfungsi sesuai spesifikasi.",
                    'weight_percent' => 60,
                    'is_mandatory' => true,
                ],
                [
                    'criterion_text' => "Pengujian otomatis dan dokumentasi perubahan Hari #{$day} terlampir lengkap.",
                    'weight_percent' => 40,
                    'is_mandatory' => true,
                ],
            ];
        }

        $parsed = array_slice($parsed, 0, 3);
        $sum = array_sum(array_column($parsed, 'weight_percent'));

        if ($sum !== 100 && $sum > 0) {
            $running = 0;
            $lastIndex = count($parsed) - 1;
            foreach ($parsed as $i => &$item) {
                if ($i === $lastIndex) {
                    $item['weight_percent'] = max(1, 100 - $running);
                } else {
                    $scaled = (int) round(($item['weight_percent'] / $sum) * 100);
                    $item['weight_percent'] = max(10, min(80, $scaled));
                    $running += $item['weight_percent'];
                }
            }
            unset($item);
        }

        return $parsed;
    }

    /**
     * Menghasilkan rencana deterministik 30 task unik berdasarkan nama proyek dan anggota tim saat mode offline.
     *
     * @param  array<string, mixed>  $project
     * @param  array<int, array<string, mixed>>  $members
     * @return array{tasks: array<int, array<string, mixed>>}
     */
    private function buildDeterministicThirtyDayPlan(array $project, array $members): array
    {
        $stages = [
            'Analisis Kebutuhan & Kontrak Domain',
            'Perancangan Skema Tabel & Indeks MySQL',
            'Pembuatan Migrasi & Relasi Foreign Key',
            'Penyusunan Data Seeder Realistis',
            'Kontrak Interface & Repository Query Eloquent',
            'Implementasi Service & Transaksi Bisnis Inti',
            'FormRequest Validasi & Pesan Error Operasional',
            'Endpoint Controller & Transformasi API Resource',
            'Middleware Keamanan & Kebijakan Hak Akses',
            'Feature Test PHPUnit Skenario Sukses & Gagal',
            'Wireframe Layout & Hierarki Komponen Antarmuka',
            'Tipe Data TypeScript & Skema Validasi Zod',
            'Fungsi Klien API Axios & Penanganan Error',
            'Custom Hooks TanStack Query & Invalidasi Cache',
            'Komponen Tabel Utama & Indikator Status',
            'Modal Form Input dengan React Hook Form',
            'Penanganan Loading, Empty, Error & Success State',
            'Filter Pencarian & Paginasi Terintegrasi',
            'Integrasi Notifikasi In-App & Kanal Bot',
            'Sinkronisasi Tautan Issue & Bukti Commit Git',
            'Audit Aksesibilitas Keyboard & Atribut ARIA',
            'Verifikasi Kontras Warna WCAG 2.2 AA',
            'Optimasi Eager-Loading & Pencegahan Query N+1',
            'Pencatatan Jejak Audit Keamanan Sensitif',
            'Uji Responsif Mobile 390px & Desktop 1440px',
            'Penyelarasan Copywriting & Microcopy Anti-Slop',
            'Pengujian Regresi Lintas Peran Pengguna',
            'Pembersihan Kode & Pemeriksaan Linter Produksi',
            'Penyusunan Dokumentasi Halaman 12 Bagian SOP',
            'Uji Asap Akhir & Serah Terima Rilis Modul',
        ];

        $memberIds = array_values(array_map(static fn (array $m): int => (int) $m['user_id'], $members));
        $tasks = [];

        foreach ($stages as $index => $stageTitle) {
            $day = $index + 1;
            $assigneeId = $memberIds !== [] ? $memberIds[$index % count($memberIds)] : 1;

            $tasks[] = [
                'day_sequence' => $day,
                'assignee_user_id' => $assigneeId,
                'priority' => $day <= 10 ? 'high' : 'medium',
                'title' => "{$stageTitle} — {$project['name']}",
                'description' => "Eksekusi tahap Hari #{$day} ({$stageTitle}) sesuai sasaran proyek: {$project['goal_brief']}",
                'criteria' => [
                    [
                        'criterion_text' => "Implementasi '{$stageTitle}' berjalan tanpa error dan sesuai standar SOP.",
                        'weight_percent' => 60,
                        'is_mandatory' => true,
                    ],
                    [
                        'criterion_text' => 'Bukti commit/PR atau hasil pengujian terlampir dan terverifikasi.',
                        'weight_percent' => 40,
                        'is_mandatory' => true,
                    ],
                ],
            ];
        }

        return ['tasks' => $tasks];
    }
}
