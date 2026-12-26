<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Repositories\Interfaces\AutonomousWorkforceRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class AutonomousWorkforceRepository implements AutonomousWorkforceRepositoryInterface
{
    /**
     * Mengambil satu proyek berdasarkan ID.
     *
     * @return array<string, mixed>
     */
    public function findProjectOrFail(int $projectId): array
    {
        $project = DB::table('projects')->where('id', $projectId)->first();
        if ($project === null) {
            throw new ModelNotFoundException('Proyek tidak ditemukan.');
        }

        return (array) $project;
    }

    /**
     * Mengambil anggota proyek beserta daftar keahlian dan identitas Git mereka.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listProjectMembersWithSkills(int $projectId): array
    {
        $members = DB::table('project_members')
            ->join('users', 'users.id', '=', 'project_members.user_id')
            ->where('project_members.project_id', $projectId)
            ->orderBy('project_members.id')
            ->get([
                'users.id as user_id',
                'users.name',
                'users.username',
                'users.email',
                'users.role',
                'project_members.project_role',
                'project_members.allocation_percent',
            ]);

        if ($members->isEmpty()) {
            $project = $this->findProjectOrFail($projectId);
            $fallbackUsers = DB::table('users')
                ->where('company_id', $project['company_id'])
                ->where('role', 'employee')
                ->orderBy('id')
                ->limit(5)
                ->get(['id as user_id', 'name', 'username', 'email', 'role']);

            $members = $fallbackUsers->map(static function (object $u): object {
                $u->project_role = 'contributor';
                $u->allocation_percent = 100;

                return $u;
            });
        }

        $userIds = $members->pluck('user_id')->map(static fn (mixed $id): int => (int) $id)->all();

        $skillsByUser = DB::table('user_skills')
            ->join('skills', 'skills.id', '=', 'user_skills.skill_id')
            ->whereIn('user_skills.user_id', $userIds)
            ->get(['user_skills.user_id', 'skills.name', 'user_skills.proficiency_level'])
            ->groupBy('user_id');

        return $members->map(static function (object $member) use ($skillsByUser): array {
            $uid = (int) $member->user_id;
            $skills = ($skillsByUser->get($uid) ?? collect())
                ->map(static fn (object $s): array => [
                    'name' => (string) $s->name,
                    'level' => (int) $s->proficiency_level,
                ])
                ->values()
                ->all();

            return [
                'user_id' => $uid,
                'name' => (string) $member->name,
                'username' => $member->username,
                'email' => (string) $member->email,
                'project_role' => (string) $member->project_role,
                'allocation_percent' => (int) $member->allocation_percent,
                'skills' => $skills,
            ];
        })->all();
    }

    /**
     * Mengganti milestone, 30 task, acceptance criteria, dan dependencies proyek secara transaksional.
     *
     * @param  array<int, array<string, mixed>>  $milestones
     * @param  array<int, array<string, mixed>>  $tasks
     * @return array<int, array<string, mixed>>
     */
    public function replaceProjectWbs(int $projectId, array $milestones, array $tasks): array
    {
        return DB::transaction(function () use ($projectId, $milestones, $tasks): array {
            $now = now();

            DB::table('tasks')->where('project_id', $projectId)->delete();
            DB::table('project_milestones')->where('project_id', $projectId)->delete();

            $milestoneIdByWeek = [];
            foreach ($milestones as $ms) {
                $weekNumber = (int) $ms['week_number'];
                $milestoneIdByWeek[$weekNumber] = (int) DB::table('project_milestones')->insertGetId([
                    'project_id' => $projectId,
                    'week_number' => $weekNumber,
                    'title' => (string) $ms['title'],
                    'description' => $ms['description'] ?? null,
                    'due_date' => (string) $ms['due_date'],
                    'status' => 'planned',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $taskIdByDay = [];
            foreach ($tasks as $task) {
                $daySeq = (int) $task['day_sequence'];
                $weekNum = (int) ($task['week_number'] ?? ($daySeq <= 7 ? 1 : ($daySeq <= 15 ? 2 : ($daySeq <= 23 ? 3 : 4))));
                $scheduledDate = (string) $task['scheduled_date'];

                $taskId = (int) DB::table('tasks')->insertGetId([
                    'project_id' => $projectId,
                    'milestone_id' => $milestoneIdByWeek[$weekNum] ?? null,
                    'assigned_to' => (int) $task['assigned_to'],
                    'created_by' => isset($task['created_by']) ? (int) $task['created_by'] : null,
                    'day_sequence' => $daySeq,
                    'scheduled_date' => $scheduledDate,
                    'original_scheduled_date' => $scheduledDate,
                    'title' => (string) $task['title'],
                    'description' => $task['description'] ?? null,
                    'priority' => (string) ($task['priority'] ?? 'medium'),
                    'status' => 'scheduled',
                    'is_pull_ahead' => false,
                    'pull_ahead_penalty_exempt' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $taskIdByDay[$daySeq] = $taskId;

                /** @var array<int, array<string, mixed>> $criteria */
                $criteria = $task['criteria'] ?? [];
                foreach ($criteria as $index => $criterion) {
                    DB::table('task_acceptance_criteria')->insert([
                        'task_id' => $taskId,
                        'sort_order' => $index + 1,
                        'criterion_text' => mb_substr((string) $criterion['criterion_text'], 0, 250),
                        'weight_percent' => (int) $criterion['weight_percent'],
                        'is_mandatory' => (bool) ($criterion['is_mandatory'] ?? true),
                        'employee_checked' => false,
                        'ai_status' => 'pending',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            foreach ($tasks as $task) {
                $daySeq = (int) $task['day_sequence'];
                $dependsOnDay = isset($task['depends_on_day']) ? (int) $task['depends_on_day'] : ($daySeq > 1 ? $daySeq - 1 : 0);

                if ($dependsOnDay > 0 && isset($taskIdByDay[$daySeq], $taskIdByDay[$dependsOnDay]) && $dependsOnDay !== $daySeq) {
                    DB::table('task_dependencies')->insert([
                        'task_id' => $taskIdByDay[$daySeq],
                        'depends_on_task_id' => $taskIdByDay[$dependsOnDay],
                        'dependency_type' => 'finish_to_start',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            return $this->listProjectTasksWithDetails($projectId);
        });
    }

    /**
     * Menandai proyek berstatus active dan mengisi published_at.
     *
     * @return array<string, mixed>
     */
    public function markProjectPublished(int $projectId): array
    {
        $now = now();
        DB::table('projects')->where('id', $projectId)->update([
            'status' => 'active',
            'published_at' => $now,
            'updated_at' => $now,
        ]);

        return $this->findProjectOrFail($projectId);
    }

    /**
     * Mengambil daftar task proyek beserta acceptance criteria dan link Git eksternal.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listProjectTasksWithDetails(int $projectId): array
    {
        $tasks = DB::table('tasks')
            ->join('users', 'users.id', '=', 'tasks.assigned_to')
            ->where('tasks.project_id', $projectId)
            ->orderBy('tasks.day_sequence')
            ->get([
                'tasks.*',
                'users.name as assignee_name',
                'users.email as assignee_email',
            ]);

        if ($tasks->isEmpty()) {
            return [];
        }

        $taskIds = $tasks->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $criteriaByTask = DB::table('task_acceptance_criteria')
            ->whereIn('task_id', $taskIds)
            ->orderBy('sort_order')
            ->get()
            ->groupBy('task_id');

        $linksByTask = DB::table('external_task_links')
            ->whereIn('task_id', $taskIds)
            ->get()
            ->keyBy('task_id');

        return $tasks->map(static function (object $task) use ($criteriaByTask, $linksByTask): array {
            $tid = (int) $task->id;
            $row = (array) $task;
            $row['criteria'] = ($criteriaByTask->get($tid) ?? collect())
                ->map(static fn (object $c): array => (array) $c)
                ->values()
                ->all();
            $link = $linksByTask->get($tid);
            $row['external_link'] = $link !== null ? (array) $link : null;

            return $row;
        })->all();
    }

    /**
     * Memeriksa apakah tanggal tertentu merupakan hari libur aktif yang menjeda dispatch AI.
     */
    public function isDispatchPausedHoliday(int $companyId, ?int $branchId, string $date): bool
    {
        return DB::table('company_holidays')
            ->where('company_id', $companyId)
            ->where('holiday_date', $date)
            ->where('pause_ai_dispatch', true)
            ->where(static function ($query) use ($branchId): void {
                $query->whereNull('branch_id');
                if ($branchId !== null) {
                    $query->orWhere('branch_id', $branchId);
                }
            })
            ->exists();
    }

    /**
     * Mengambil seluruh karyawan berstatus active pada perusahaan.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listActiveEmployees(?int $companyId = null): array
    {
        $query = DB::table('users')
            ->where('employment_status', 'active')
            ->orderBy('id');

        if ($companyId !== null) {
            $query->where('company_id', $companyId);
        }

        return $query->get()->map(static fn (object $u): array => (array) $u)->all();
    }

    /**
     * Mencari pengajuan cuti/izin yang sudah disetujui HRD pada tanggal tertentu.
     *
     * @return array<string, mixed>|null
     */
    public function findApprovedLeaveForUserOnDate(int $userId, string $date): ?array
    {
        $leave = DB::table('leave_requests')
            ->join('leave_types', 'leave_types.id', '=', 'leave_requests.leave_type_id')
            ->where('leave_requests.user_id', $userId)
            ->where('leave_requests.status', 'approved')
            ->whereDate('leave_requests.start_date', '<=', $date)
            ->whereDate('leave_requests.end_date', '>=', $date)
            ->select([
                'leave_requests.*',
                'leave_types.code as leave_type_code',
                'leave_types.name as leave_type_name',
                'leave_types.auto_shift_tasks',
            ])
            ->first();

        return $leave !== null ? (array) $leave : null;
    }

    /**
     * Menggeser seluruh jadwal task berstatus scheduled milik karyawan mulai tanggal tertentu sebesar +N hari kerja.
     */
    public function shiftScheduledTasksForward(
        int $userId,
        int $companyId,
        ?int $branchId,
        string $fromDate,
        int $workdaysToShift = 1,
    ): int {
        $tasks = DB::table('tasks')
            ->join('projects', 'projects.id', '=', 'tasks.project_id')
            ->where('tasks.assigned_to', $userId)
            ->where('tasks.status', 'scheduled')
            ->whereDate('tasks.scheduled_date', '>=', $fromDate)
            ->orderBy('tasks.scheduled_date')
            ->get(['tasks.id', 'tasks.scheduled_date', 'projects.skip_weekends']);

        $shifted = 0;
        foreach ($tasks as $task) {
            $cursor = CarbonImmutable::parse((string) $task->scheduled_date);
            $remaining = max(1, $workdaysToShift);
            $skipWeekends = (bool) $task->skip_weekends;

            while ($remaining > 0) {
                $cursor = $cursor->addDay();
                if ($skipWeekends && $cursor->isWeekend()) {
                    continue;
                }
                if ($this->isDispatchPausedHoliday($companyId, $branchId, $cursor->toDateString())) {
                    continue;
                }
                $remaining--;
            }

            DB::table('tasks')->where('id', $task->id)->update([
                'scheduled_date' => $cursor->toDateString(),
                'updated_at' => now(),
            ]);
            $shifted++;
        }

        return $shifted;
    }

    /**
     * Menandai bahwa pengajuan cuti sudah memicu penggeseran jadwal task otomatis.
     */
    public function markLeaveScheduleShifted(int $leaveRequestId): void
    {
        DB::table('leave_requests')->where('id', $leaveRequestId)->update([
            'ai_schedule_shifted' => true,
            'updated_at' => now(),
        ]);
    }

    /**
     * Memeriksa apakah karyawan sudah menerima atau menjalankan task utama pada tanggal tersebut.
     */
    public function hasPrimaryDispatchedTaskOnDate(int $userId, string $date): bool
    {
        return DB::table('tasks')
            ->where('assigned_to', $userId)
            ->whereDate('scheduled_date', $date)
            ->where('is_pull_ahead', false)
            ->whereNotNull('dispatched_at')
            ->exists();
    }

    /**
     * Mencari task pull_ahead_active milik karyawan yang belum selesai dari hari sebelumnya.
     *
     * @return array<string, mixed>|null
     */
    public function findUnfinishedPullAheadTask(int $userId): ?array
    {
        $row = DB::table('tasks')
            ->where('assigned_to', $userId)
            ->where(static function ($q): void {
                $q->where('status', 'pull_ahead_active')
                    ->orWhere(static function ($sub): void {
                        $sub->where('is_pull_ahead', true)
                            ->whereNotIn('status', ['completed', 'cancelled']);
                    });
            })
            ->orderBy('day_sequence')
            ->first();

        return $row !== null ? (array) $row : null;
    }

    /**
     * Mempromosikan task pull_ahead_active menjadi task wajib utama hari ini.
     *
     * @return array<string, mixed>
     */
    public function promotePullAheadToPrimary(int $taskId, string $todayDate): array
    {
        $now = now();
        DB::table('tasks')->where('id', $taskId)->update([
            'scheduled_date' => $todayDate,
            'status' => 'in_progress',
            'is_pull_ahead' => false,
            'dispatched_at' => $now,
            'updated_at' => $now,
        ]);

        return $this->findTaskWithCriteriaOrFail($taskId);
    }

    /**
     * Mencari task terjadwal paling awal milik karyawan pada tanggal target.
     *
     * @return array<string, mixed>|null
     */
    public function findScheduledTaskForDate(int $userId, string $date): ?array
    {
        $row = DB::table('tasks')
            ->where('assigned_to', $userId)
            ->whereDate('scheduled_date', $date)
            ->where('status', 'scheduled')
            ->orderBy('day_sequence')
            ->first();

        return $row !== null ? (array) $row : null;
    }

    /**
     * Mengaktifkan task terjadwal menjadi in_progress pada jam dispatch 04:00.
     *
     * @return array<string, mixed>
     */
    public function markTaskDispatched(int $taskId): array
    {
        $now = now();
        DB::table('tasks')->where('id', $taskId)->update([
            'status' => 'in_progress',
            'is_pull_ahead' => false,
            'dispatched_at' => $now,
            'updated_at' => $now,
        ]);

        return $this->findTaskWithCriteriaOrFail($taskId);
    }

    /**
     * Menyimpan teks AI Morning Briefing pada baris task.
     */
    public function saveTaskMorningBriefing(int $taskId, string $briefing): void
    {
        DB::table('tasks')->where('id', $taskId)->update([
            'ai_morning_briefing' => $briefing,
            'updated_at' => now(),
        ]);
    }

    /**
     * Mengambil detail satu task beserta proyek, kebijakan perusahaan, dan acceptance criteria.
     *
     * @return array<string, mixed>
     */
    public function findTaskWithCriteriaOrFail(int $taskId): array
    {
        $task = DB::table('tasks')
            ->join('projects', 'projects.id', '=', 'tasks.project_id')
            ->join('companies', 'companies.id', '=', 'projects.company_id')
            ->where('tasks.id', $taskId)
            ->select([
                'tasks.*',
                'projects.name as project_name',
                'projects.code as project_code',
                'projects.company_id',
                'projects.pm_user_id',
                'projects.sync_to_git_provider',
                'projects.git_repo_slug',
                'companies.pull_ahead_cutoff_time',
                'companies.report_deadline_time',
                'companies.timezone as company_timezone',
            ])
            ->first();

        if ($task === null) {
            throw new ModelNotFoundException('Tugas tidak ditemukan.');
        }

        $data = (array) $task;
        $data['criteria'] = DB::table('task_acceptance_criteria')
            ->where('task_id', $taskId)
            ->orderBy('sort_order')
            ->get()
            ->map(static fn (object $c): array => (array) $c)
            ->all();

        $link = DB::table('external_task_links')->where('task_id', $taskId)->first();
        $data['external_link'] = $link !== null ? (array) $link : null;

        return $data;
    }

    /**
     * Mencari task terjadwal berikutnya milik karyawan untuk kandidat Pull-Ahead yang dependensinya sudah tuntas.
     *
     * @return array<string, mixed>|null
     */
    public function findNextEligiblePullAheadTask(int $projectId, int $userId, int $afterDaySequence): ?array
    {
        $candidates = DB::table('tasks')
            ->where('project_id', $projectId)
            ->where('assigned_to', $userId)
            ->where('status', 'scheduled')
            ->where('day_sequence', '>', $afterDaySequence)
            ->orderBy('day_sequence')
            ->get();

        foreach ($candidates as $candidate) {
            $blockingDependencyExists = DB::table('task_dependencies')
                ->join('tasks as upstream', 'upstream.id', '=', 'task_dependencies.depends_on_task_id')
                ->where('task_dependencies.task_id', $candidate->id)
                ->where('upstream.status', '!=', 'completed')
                ->exists();

            if (! $blockingDependencyExists) {
                return (array) $candidate;
            }
        }

        return null;
    }

    /**
     * Membuka task hari berikutnya sebagai pull_ahead_active bebas risiko penalti.
     *
     * @return array<string, mixed>
     */
    public function unlockTaskAsPullAhead(int $taskId): array
    {
        $now = now();
        DB::table('tasks')->where('id', $taskId)->update([
            'status' => 'pull_ahead_active',
            'is_pull_ahead' => true,
            'pull_ahead_penalty_exempt' => true,
            'dispatched_at' => $now,
            'updated_at' => $now,
        ]);

        return $this->findTaskWithCriteriaOrFail($taskId);
    }

    /**
     * Menyimpan laporan harian beserta bukti lampiran dan daftar centang kriteria karyawan.
     *
     * @param  array<int, int>  $checkedCriterionIds
     * @param  array<int, array{evidence_type: string, title?: string|null, url_or_path: string, metadata_json?: array<string, mixed>|null, is_auto_verified?: bool}>  $evidences
     * @return array<string, mixed>
     */
    public function createDailyReportWithEvidences(
        int $taskId,
        int $userId,
        string $reportDate,
        string $summary,
        int $durationMinutes,
        array $checkedCriterionIds,
        array $evidences,
        CarbonImmutable $submittedAt,
    ): array {
        return DB::transaction(function () use (
            $taskId,
            $userId,
            $reportDate,
            $summary,
            $durationMinutes,
            $checkedCriterionIds,
            $evidences,
            $submittedAt,
        ): array {
            $now = now();

            if ($checkedCriterionIds !== []) {
                DB::table('task_acceptance_criteria')
                    ->where('task_id', $taskId)
                    ->whereIn('id', $checkedCriterionIds)
                    ->update(['employee_checked' => true, 'updated_at' => $now]);
            }

            $reportId = (int) DB::table('daily_reports')->insertGetId([
                'task_id' => $taskId,
                'user_id' => $userId,
                'report_date' => $reportDate,
                'summary' => $summary,
                'work_duration_minutes' => $durationMinutes,
                'hrd_status' => 'pending',
                'submitted_at' => $submittedAt->toDateTimeString(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($evidences as $ev) {
                DB::table('report_evidences')->insert([
                    'daily_report_id' => $reportId,
                    'evidence_type' => (string) $ev['evidence_type'],
                    'title' => $ev['title'] ?? null,
                    'url_or_path' => (string) $ev['url_or_path'],
                    'metadata_json' => isset($ev['metadata_json'])
                        ? json_encode($ev['metadata_json'], JSON_THROW_ON_ERROR)
                        : null,
                    'is_auto_verified' => (bool) ($ev['is_auto_verified'] ?? false),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $report = (array) DB::table('daily_reports')->where('id', $reportId)->first();
            $report['evidences'] = DB::table('report_evidences')
                ->where('daily_report_id', $reportId)
                ->get()
                ->map(static fn (object $e): array => (array) $e)
                ->all();

            return $report;
        });
    }

    /**
     * Memperbarui hasil verifikasi AI pada satu baris acceptance criterion.
     */
    public function updateCriterionAudit(int $criterionId, string $aiStatus, string $aiNote): void
    {
        DB::table('task_acceptance_criteria')->where('id', $criterionId)->update([
            'ai_status' => $aiStatus,
            'ai_note' => $aiNote,
            'updated_at' => now(),
        ]);
    }

    /**
     * Memperbarui skor keyakinan, rekomendasi aksi, dan ringkasan audit AI pada laporan harian.
     *
     * @return array<string, mixed>
     */
    public function updateDailyReportAudit(
        int $reportId,
        float $confidenceScore,
        string $recommendedAction,
        string $auditSummary,
    ): array {
        DB::table('daily_reports')->where('id', $reportId)->update([
            'ai_confidence_score' => round($confidenceScore, 2),
            'ai_recommended_action' => $recommendedAction,
            'ai_audit_summary' => $auditSummary,
            'updated_at' => now(),
        ]);

        $report = (array) DB::table('daily_reports')->where('id', $reportId)->first();
        $report['evidences'] = DB::table('report_evidences')
            ->where('daily_report_id', $reportId)
            ->get()
            ->map(static fn (object $e): array => (array) $e)
            ->all();

        return $report;
    }

    /**
     * Menandai task selesai dan menambah streak harian karyawan.
     */
    public function markTaskCompletedAndIncrementStreak(int $taskId, int $userId): void
    {
        DB::transaction(static function () use ($taskId, $userId): void {
            DB::table('tasks')->where('id', $taskId)->update([
                'status' => 'completed',
                'updated_at' => now(),
            ]);

            DB::table('users')->where('id', $userId)->increment('current_streak');
        });
    }

    /**
     * Mengambil seluruh task pada tanggal target untuk evaluasi pukul 17:00 WIB.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listTasksForEveningEvaluation(string $date): array
    {
        return DB::table('tasks')
            ->join('projects', 'projects.id', '=', 'tasks.project_id')
            ->join('users', 'users.id', '=', 'tasks.assigned_to')
            ->where(static function ($q) use ($date): void {
                $q->whereDate('tasks.scheduled_date', $date)
                    ->orWhere('tasks.status', 'pull_ahead_active');
            })
            ->whereNotIn('tasks.status', ['completed', 'cancelled'])
            ->select([
                'tasks.*',
                'projects.company_id',
                'users.branch_id as user_branch_id',
            ])
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all();
    }

    /**
     * Memeriksa apakah task memiliki blocker aktif yang melindungi dari penalti otomatis.
     */
    public function hasActivePenaltyProtectingBlocker(int $taskId): bool
    {
        return DB::table('task_blockers')
            ->where('task_id', $taskId)
            ->where('status', 'active')
            ->where('protects_from_penalty', true)
            ->exists();
    }

    /**
     * Memeriksa apakah task sudah memiliki laporan harian yang dikirim.
     */
    public function hasDailyReportForTask(int $taskId): bool
    {
        return DB::table('daily_reports')->where('task_id', $taskId)->exists();
    }

    /**
     * Membuat laporan eskalasi otomatis 17:00 WIB untuk antrean tinjauan HRD tanpa memotong poin langsung.
     */
    public function createEveningEscalationReport(int $taskId, int $userId, string $date): int
    {
        $now = now();

        DB::table('tasks')->where('id', $taskId)->update([
            'status' => 'overdue_review',
            'updated_at' => $now,
        ]);

        return (int) DB::table('daily_reports')->insertGetId([
            'task_id' => $taskId,
            'user_id' => $userId,
            'report_date' => $date,
            'summary' => '[Eskalasi Otomatis 17:00 WIB] Tugas wajib belum memiliki laporan harian hingga tenggat 17:00 WIB.',
            'work_duration_minutes' => 0,
            'ai_confidence_score' => 100.00,
            'ai_recommended_action' => 'issue_violation',
            'ai_audit_summary' => 'Tidak ada laporan maupun bukti kerja yang masuk hingga batas waktu 17:00 WIB tanpa cuti atau blocker aktif. Direkomendasikan masuk antrean konfirmasi HRD.',
            'hrd_status' => 'pending',
            'submitted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Menyimpan keputusan HRD, mutasi point_ledgers, dan menghitung total poin pelanggaran berjalan.
     *
     * @return array{approval_id: int, report: array<string, mixed>, total_violation_points: int}
     */
    public function recordHrdDecisionAndPoints(
        int $reportId,
        int $reviewerId,
        string $decision,
        int $pointsDelta,
        ?string $reviewerNote,
        string $officialMessage,
    ): array {
        return DB::transaction(function () use (
            $reportId,
            $reviewerId,
            $decision,
            $pointsDelta,
            $reviewerNote,
            $officialMessage,
        ): array {
            $report = DB::table('daily_reports')->where('id', $reportId)->first();
            if ($report === null) {
                throw new ModelNotFoundException('Laporan harian tidak ditemukan.');
            }

            $now = now();
            DB::table('daily_reports')->where('id', $reportId)->update([
                'hrd_status' => $decision,
                'updated_at' => $now,
            ]);

            $approvalId = (int) DB::table('hrd_approvals')->insertGetId([
                'daily_report_id' => $reportId,
                'reviewer_user_id' => $reviewerId,
                'decision' => $decision,
                'final_point_delta' => $pointsDelta,
                'reviewer_note' => $reviewerNote,
                'messenger_official_message' => $officialMessage,
                'decided_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $userId = (int) $report->user_id;
            $previousBalance = (int) (DB::table('point_ledgers')
                ->where('user_id', $userId)
                ->orderByDesc('id')
                ->value('running_balance') ?? 0);

            if ($pointsDelta !== 0) {
                $entryType = $pointsDelta > 0 ? 'violation' : 'achievement';
                DB::table('point_ledgers')->insert([
                    'user_id' => $userId,
                    'hrd_approval_id' => $approvalId,
                    'entry_type' => $entryType,
                    'points_delta' => $pointsDelta,
                    'running_balance' => $previousBalance + $pointsDelta,
                    'description' => "Keputusan HRD ({$decision}) pada laporan #{$reportId}",
                    'is_revoked' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $totalViolationPoints = (int) DB::table('point_ledgers')
                ->where('user_id', $userId)
                ->where('entry_type', 'violation')
                ->where('is_revoked', false)
                ->sum('points_delta');

            return [
                'approval_id' => $approvalId,
                'report' => (array) DB::table('daily_reports')->where('id', $reportId)->first(),
                'total_violation_points' => max(0, $totalViolationPoints),
            ];
        });
    }

    /**
     * Menyimpan draf surat peringatan (Notice / SP1-SP3) hasil SP Drafter Agent.
     *
     * @return array<string, mixed>
     */
    public function createWarningLetterDraft(
        int $userId,
        string $level,
        int $triggerPoints,
        string $draftContent,
    ): array {
        $now = now();
        $id = (int) DB::table('warning_letters')->insertGetId([
            'user_id' => $userId,
            'level' => $level,
            'trigger_points_total' => $triggerPoints,
            'ai_draft_content' => $draftContent,
            'status' => 'draft',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (array) DB::table('warning_letters')->where('id', $id)->first();
    }

    /**
     * Mengambil konteks lengkap kasus banding untuk Dispute Mediator Agent.
     *
     * @return array<string, mixed>
     */
    public function findDisputeContextOrFail(int $disputeId): array
    {
        $dispute = DB::table('violation_disputes')
            ->join('hrd_approvals', 'hrd_approvals.id', '=', 'violation_disputes.hrd_approval_id')
            ->join('daily_reports', 'daily_reports.id', '=', 'hrd_approvals.daily_report_id')
            ->join('tasks', 'tasks.id', '=', 'daily_reports.task_id')
            ->join('users', 'users.id', '=', 'violation_disputes.user_id')
            ->where('violation_disputes.id', $disputeId)
            ->select([
                'violation_disputes.*',
                'users.name as employee_name',
                'tasks.title as task_title',
                'daily_reports.id as daily_report_id',
                'daily_reports.report_date',
                'daily_reports.summary as report_summary',
                'hrd_approvals.decision as hrd_decision',
                'hrd_approvals.final_point_delta',
            ])
            ->first();

        if ($dispute === null) {
            throw new ModelNotFoundException('Data banding tidak ditemukan.');
        }

        $context = (array) $dispute;
        $context['attendance'] = DB::table('attendances')
            ->where('user_id', $dispute->user_id)
            ->whereDate('attendance_date', $dispute->report_date)
            ->first();

        $context['evidences'] = DB::table('report_evidences')
            ->where('daily_report_id', $dispute->daily_report_id)
            ->get()
            ->map(static fn (object $e): array => (array) $e)
            ->all();

        $context['blockers'] = DB::table('task_blockers')
            ->where('reported_by', $dispute->user_id)
            ->get()
            ->map(static fn (object $b): array => (array) $b)
            ->all();

        return $context;
    }

    /**
     * Menyimpan ringkasan objektif Dispute Mediator Agent ke baris violation_disputes.
     */
    public function saveDisputeMediatorSummary(int $disputeId, string $summary): void
    {
        DB::table('violation_disputes')->where('id', $disputeId)->update([
            'ai_mediator_summary' => $summary,
            'updated_at' => now(),
        ]);
    }

    /**
     * Mengumpulkan metrik lembur, jumlah task aktif, dan matriks skill karyawan untuk Analyst Agent.
     *
     * @return array<int, array<string, mixed>>
     */
    public function collectWorkforceBurnoutMetrics(int $companyId): array
    {
        $employees = DB::table('users')
            ->where('company_id', $companyId)
            ->where('employment_status', 'active')
            ->where('role', 'employee')
            ->orderBy('id')
            ->get(['id', 'name', 'department_id', 'current_streak']);

        $overtimeByUser = DB::table('overtime_requests')
            ->whereIn('status', ['pending', 'approved'])
            ->selectRaw('user_id, SUM(duration_minutes) as total_minutes')
            ->groupBy('user_id')
            ->pluck('total_minutes', 'user_id');

        $tasksByUser = DB::table('tasks')
            ->whereIn('status', ['scheduled', 'in_progress', 'overdue_review'])
            ->orderBy('day_sequence')
            ->get(['id', 'assigned_to', 'title', 'status', 'scheduled_date'])
            ->groupBy('assigned_to');

        $skillsByUser = DB::table('user_skills')
            ->join('skills', 'skills.id', '=', 'user_skills.skill_id')
            ->get(['user_skills.user_id', 'skills.name', 'user_skills.proficiency_level'])
            ->groupBy('user_id');

        return $employees->map(static function (object $emp) use ($overtimeByUser, $tasksByUser, $skillsByUser): array {
            $uid = (int) $emp->id;
            $openTasks = ($tasksByUser->get($uid) ?? collect())
                ->map(static fn (object $t): array => (array) $t)
                ->values()
                ->all();

            return [
                'user_id' => $uid,
                'name' => (string) $emp->name,
                'department_id' => $emp->department_id !== null ? (int) $emp->department_id : null,
                'current_streak' => (int) $emp->current_streak,
                'overtime_minutes' => (int) ($overtimeByUser[$uid] ?? 0),
                'open_task_count' => count($openTasks),
                'open_tasks' => $openTasks,
                'skills' => ($skillsByUser->get($uid) ?? collect())
                    ->map(static fn (object $s): array => [
                        'name' => (string) $s->name,
                        'level' => (int) $s->proficiency_level,
                    ])
                    ->values()
                    ->all(),
            ];
        })->all();
    }

    /**
     * Menyimpan rekomendasi pemindahan task dari Analyst Agent dan menandai flag burnout pada lembur.
     *
     * @return array<string, mixed>
     */
    public function createWorkloadRecommendation(
        int $taskId,
        int $fromUserId,
        int $toUserId,
        float $burnoutRiskScore,
        string $reason,
    ): array {
        $now = now();

        DB::table('overtime_requests')
            ->where('user_id', $fromUserId)
            ->update(['burnout_flagged_by_ai' => true, 'updated_at' => $now]);

        $id = (int) DB::table('workload_recommendations')->insertGetId([
            'task_id' => $taskId,
            'from_user_id' => $fromUserId,
            'to_user_id' => $toUserId,
            'burnout_risk_score' => round($burnoutRiskScore, 2),
            'reason' => $reason,
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (array) DB::table('workload_recommendations')->where('id', $id)->first();
    }

    /**
     * Memperbarui status rekomendasi rebalancing (approved / rejected) dan memindahkan task bila disetujui.
     *
     * @return array<string, mixed>
     */
    public function applyWorkloadRecommendationDecision(int $recommendationId, int $reviewerId, string $decision): array
    {
        return DB::transaction(static function () use ($recommendationId, $reviewerId, $decision): array {
            $rec = DB::table('workload_recommendations')->where('id', $recommendationId)->first();
            if ($rec === null) {
                throw new ModelNotFoundException('Rekomendasi beban kerja tidak ditemukan.');
            }

            $now = now();
            DB::table('workload_recommendations')->where('id', $recommendationId)->update([
                'status' => $decision,
                'reviewed_by' => $reviewerId,
                'applied_at' => $decision === 'approved' ? $now : null,
                'updated_at' => $now,
            ]);

            if ($decision === 'approved') {
                DB::table('tasks')->where('id', $rec->task_id)->update([
                    'assigned_to' => $rec->to_user_id,
                    'updated_at' => $now,
                ]);
            }

            return (array) DB::table('workload_recommendations')->where('id', $recommendationId)->first();
        });
    }

    /**
     * Membuat notifikasi In-App Inbox resmi untuk pengguna.
     */
    public function createInAppNotification(
        int $userId,
        string $category,
        string $title,
        string $body,
        ?string $actionUrl = null,
    ): int {
        $now = now();

        return (int) DB::table('notifications')->insertGetId([
            'user_id' => $userId,
            'category' => $category,
            'title' => mb_substr($title, 0, 180),
            'body' => $body,
            'action_url' => $actionUrl,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
