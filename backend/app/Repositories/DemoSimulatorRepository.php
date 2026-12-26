<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Repositories\Interfaces\DemoSimulatorRepositoryInterface;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class DemoSimulatorRepository implements DemoSimulatorRepositoryInterface
{
    /**
     * Mengambil ringkasan status proyek demo aktif, tugas aktif, Pull-Ahead, bukti Git, dan antrean HRD.
     *
     * @return array<string, mixed>
     */
    public function getDemoSnapshot(): array
    {
        $project = DB::table('projects')->orderBy('id')->first();
        if ($project === null) {
            return [
                'ready' => false,
                'project_name' => null,
                'active_date' => now('Asia/Jakarta')->toDateString(),
                'in_progress_tasks' => 0,
                'pull_ahead_tasks' => 0,
                'completed_tasks' => 0,
                'auto_git_evidences' => 0,
                'pending_hrd_reviews' => 0,
                'webhook_logs_count' => 0,
                'workload_recommendations_count' => 0,
            ];
        }

        $earliestOpenDate = DB::table('tasks')
            ->where('project_id', $project->id)
            ->whereIn('status', ['in_progress', 'scheduled'])
            ->orderBy('day_sequence')
            ->value('scheduled_date');

        return [
            'ready' => true,
            'project_id' => (int) $project->id,
            'project_name' => (string) $project->name,
            'active_date' => (string) ($earliestOpenDate ?? $project->start_date),
            'in_progress_tasks' => DB::table('tasks')->where('project_id', $project->id)->where('status', 'in_progress')->count(),
            'pull_ahead_tasks' => DB::table('tasks')->where('project_id', $project->id)->where('status', 'pull_ahead_active')->count(),
            'completed_tasks' => DB::table('tasks')->where('project_id', $project->id)->where('status', 'completed')->count(),
            'auto_git_evidences' => DB::table('report_evidences')->where('is_auto_verified', true)->count(),
            'pending_hrd_reviews' => DB::table('daily_reports')->where('hrd_status', 'pending')->count(),
            'webhook_logs_count' => DB::table('integration_webhook_logs')->count(),
            'workload_recommendations_count' => DB::table('workload_recommendations')->count(),
        ];
    }

    /**
     * Mengambil satu tugas demo siap eksekusi beserta karyawan dan daftar ID kriterianya.
     *
     * @return array{project_id: int, company_id: int, date: string, task_id: int, day_sequence: int, repo_slug: string, assignee_id: int, criterion_ids: array<int, int>}|null
     */
    public function resolveDemoTargetTask(): ?array
    {
        $project = DB::table('projects')->orderBy('id')->first();
        if ($project === null) {
            return null;
        }

        $task = DB::table('tasks')
            ->where('project_id', $project->id)
            ->where('is_pull_ahead', false)
            ->whereIn('status', ['in_progress', 'scheduled'])
            ->orderByRaw("CASE WHEN status = 'in_progress' THEN 0 ELSE 1 END")
            ->orderBy('day_sequence')
            ->first();

        if ($task === null) {
            return null;
        }

        $criterionIds = DB::table('task_acceptance_criteria')
            ->where('task_id', $task->id)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        return [
            'project_id' => (int) $project->id,
            'company_id' => (int) $project->company_id,
            'date' => (string) $task->scheduled_date,
            'task_id' => (int) $task->id,
            'day_sequence' => (int) $task->day_sequence,
            'repo_slug' => (string) ($project->git_repo_slug ?: 'genthaandikaa/atomia'),
            'assignee_id' => (int) $task->assigned_to,
            'criterion_ids' => $criterionIds,
        ];
    }

    /**
     * Menambahkan sampel lembur realistis pada karyawan demo agar pemindaian burnout dapat didemokan.
     */
    public function ensureSampleOvertimeSignal(int $userId, string $date): void
    {
        $exists = DB::table('overtime_requests')->where('user_id', $userId)->exists();
        if (! $exists) {
            $now = now();
            DB::table('overtime_requests')->insert([
                'user_id' => $userId,
                'work_date' => $date,
                'start_time' => '18:00:00',
                'end_time' => '21:30:00',
                'duration_minutes' => 210,
                'reason' => 'Menyelesaikan migrasi skema RBAC dan pengujian regresi keamanan modul.',
                'status' => 'approved',
                'burnout_flagged_by_ai' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Membersihkan catatan operasional simulasi dan menjalankan ulang DatabaseSeeder secara bersih.
     */
    public function resetDemoOperationalState(): void
    {
        DB::transaction(static function (): void {
            DB::table('workload_recommendations')->delete();
            DB::table('violation_disputes')->delete();
            DB::table('point_ledgers')->delete();
            DB::table('warning_letters')->delete();
            DB::table('hrd_approvals')->delete();
            DB::table('report_evidences')->delete();
            DB::table('daily_reports')->delete();
            DB::table('task_blockers')->delete();
            DB::table('external_task_links')->delete();
            DB::table('integration_webhook_logs')->delete();
            DB::table('notifications')->delete();
            DB::table('overtime_requests')->delete();
        });

        Artisan::call('db:seed', [
            '--class' => DatabaseSeeder::class,
            '--force' => true,
        ]);
    }
}
