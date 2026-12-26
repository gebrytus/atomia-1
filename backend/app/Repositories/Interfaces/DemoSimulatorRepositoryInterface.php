<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

interface DemoSimulatorRepositoryInterface
{
    /**
     * Mengambil ringkasan status proyek demo aktif, tugas aktif, Pull-Ahead, bukti Git, dan antrean HRD.
     *
     * @return array<string, mixed>
     */
    public function getDemoSnapshot(): array;

    /**
     * Mengambil atau menyiapkan satu tugas demo siap eksekusi beserta karyawan dan ID kriteria wajibnya.
     *
     * @return array{project_id: int, company_id: int, date: string, task_id: int, day_sequence: int, repo_slug: string, assignee_id: int, criterion_ids: array<int, int>}|null
     */
    public function resolveDemoTargetTask(): ?array;

    /**
     * Menambahkan sampel lembur realistis pada karyawan demo agar pemindaian burnout dapat didemokan.
     */
    public function ensureSampleOvertimeSignal(int $userId, string $date): void;

    /**
     * Membersihkan catatan operasional simulasi dan mengembalikan proyek demo ke kondisi bersih awal.
     */
    public function resetDemoOperationalState(): void;
}
