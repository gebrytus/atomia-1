<?php

declare(strict_types=1);

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SampleProjectAndRulesSeeder extends Seeder
{
    /**
     * Menyiapkan aturan pelanggaran, lencana prestasi, baseline 6 agen AI, dan 1 proyek 30 hari 'Modul Admin Role' (G-42).
     */
    public function run(): void
    {
        $companyId = (int) DB::table('companies')->where('code', 'ATOMIA-ID')->value('id');
        if ($companyId === 0) {
            $this->call([
                OrganizationSeeder::class,
                EmployeeAndSkillSeeder::class,
                HrisShiftHolidayLeaveSeeder::class,
            ]);
            $companyId = (int) DB::table('companies')->where('code', 'ATOMIA-ID')->value('id');
        }

        $now = now();
        $this->seedViolationRulesAndBadges($companyId);
        $this->seedAiAndIntegrationBaseline($companyId);
        $this->seedThirtyDayProject($companyId);
    }

    /**
     * Mengisi master aturan pelanggaran dan lencana apresiasi positif.
     */
    private function seedViolationRulesAndBadges(int $companyId): void
    {
        $now = now();

        $rules = [
            ['code' => 'MISSED_DEADLINE_1700', 'name' => 'Melewati Tenggat Laporan Tugas Wajib 17:00 WIB', 'points' => 10, 'severity' => 'moderate'],
            ['code' => 'MISSING_MANDATORY_CRITERIA', 'name' => 'Kriteria Wajib Belum Terpenuhi Tanpa Alasan Valid', 'points' => 7, 'severity' => 'minor'],
            ['code' => 'INVALID_EVIDENCE', 'name' => 'Bukti Kerja Kosong atau Tidak Sesuai Deliverable', 'points' => 12, 'severity' => 'moderate'],
            ['code' => 'UNEXCUSED_ABSENCE', 'name' => 'Tidak Hadir Tanpa Cuti atau Izin Disetujui HRD', 'points' => 15, 'severity' => 'major'],
        ];

        foreach ($rules as $rule) {
            DB::table('violation_rules')->updateOrInsert(
                ['company_id' => $companyId, 'code' => $rule['code']],
                [
                    'name' => $rule['name'],
                    'default_points' => $rule['points'],
                    'severity' => $rule['severity'],
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );
        }

        $badges = [
            ['code' => 'PULL_AHEAD_PIONEER', 'name' => 'Pelopor Tugas Lebih Awal', 'desc' => 'Menyelesaikan tugas wajib sebelum 15:00 dan membuka tugas besok.', 'icon' => 'zap'],
            ['code' => 'STREAK_14_DAYS', 'name' => 'Konsisten 14 Hari Tepat Waktu', 'desc' => 'Mengirim laporan terverifikasi 14 hari kerja berturut-turut.', 'icon' => 'flame'],
            ['code' => 'CLEAN_AUDIT_SPRINT', 'name' => 'Audit Bersih Tanpa Revisi', 'desc' => 'Seluruh kriteria wajib lulus verifikasi pada percobaan pertama.', 'icon' => 'shield-check'],
            ['code' => 'TEAM_UNBLOCKER', 'name' => 'Penyelesai Hambatan Tim', 'desc' => 'Membantu rekan tim menyelesaikan blocker aktif di hari yang sama.', 'icon' => 'life-buoy'],
        ];

        foreach ($badges as $badge) {
            DB::table('badges')->updateOrInsert(
                ['company_id' => $companyId, 'code' => $badge['code']],
                [
                    'name' => $badge['name'],
                    'description' => $badge['desc'],
                    'icon_name' => $badge['icon'],
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );
        }
    }

    /**
     * Mengisi konfigurasi awal server 9Router, 6 agen spesialis, template prompt v1, dan kanal integrasi.
     */
    private function seedAiAndIntegrationBaseline(int $companyId): void
    {
        $now = now();
        $baseUrl = (string) config('ai.base_url', 'https://router.gentha.my.id/v1');

        DB::table('ai_providers')->updateOrInsert(
            ['slug' => '9router'],
            [
                'company_id' => $companyId,
                'name' => '9Router Multi-LLM Server',
                'base_url' => $baseUrl,
                'api_key_env_var' => 'NINEROUTER_API_KEY',
                'is_active' => true,
                'updated_at' => $now,
                'created_at' => $now,
            ],
        );

        $providerId = (int) DB::table('ai_providers')->where('slug', '9router')->value('id');

        /** @var array<string, array<string, mixed>> $agents */
        $agents = config('ai.agents', []);
        foreach ($agents as $agentKey => $meta) {
            $primary = (string) $meta['primary_model'];
            DB::table('ai_agent_configs')->updateOrInsert(
                ['agent_key' => $agentKey],
                [
                    'ai_provider_id' => $providerId,
                    'display_name' => (string) $meta['display_name'],
                    'primary_model' => $primary,
                    'fallback_model' => $meta['fallback_model'] ?? null,
                    'temperature' => (float) ($meta['temperature'] ?? 0.2),
                    'max_tokens' => (int) ($meta['max_tokens'] ?? 2048),
                    'supports_json_mode' => str_starts_with($primary, 'cx/'),
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );

            DB::table('ai_prompt_templates')->updateOrInsert(
                ['agent_key' => $agentKey, 'version' => 1],
                [
                    'system_prompt' => "Kamu adalah {$meta['display_name']} untuk sistem operasional kerja perusahaan. Gunakan bahasa Indonesia lugas, objektif, dan keluarkan JSON terstruktur.",
                    'user_prompt_template' => '{{context_json}}',
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );
        }

        $channels = [
            ['type' => 'telegram_bot', 'name' => 'Telegram Bot Operasional', 'secret' => 'TELEGRAM_WEBHOOK_SECRET', 'endpoint' => '/api/v1/webhooks/telegram'],
            ['type' => 'whatsapp_bot', 'name' => 'WhatsApp Gateway Operasional', 'secret' => 'WHATSAPP_WEBHOOK_SECRET', 'endpoint' => '/api/v1/webhooks/whatsapp'],
            ['type' => 'github', 'name' => 'GitHub Repository Connector', 'secret' => 'GITHUB_WEBHOOK_SECRET', 'endpoint' => '/api/v1/webhooks/github'],
            ['type' => 'gitlab', 'name' => 'GitLab Repository Connector', 'secret' => 'GITLAB_WEBHOOK_SECRET', 'endpoint' => '/api/v1/webhooks/gitlab'],
        ];

        foreach ($channels as $channel) {
            DB::table('integration_channels')->updateOrInsert(
                ['company_id' => $companyId, 'channel_type' => $channel['type']],
                [
                    'name' => $channel['name'],
                    'webhook_endpoint' => $channel['endpoint'],
                    'secret_env_var' => $channel['secret'],
                    'config_json' => json_encode(['retry_attempts' => 2, 'timeout_seconds' => 10], JSON_THROW_ON_ERROR),
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );
        }
    }

    /**
     * Membuat proyek 30 hari 'Modul Admin Role' lengkap dengan 4 milestone, 30 task unik, criteria, dan dependencies.
     */
    private function seedThirtyDayProject(int $companyId): void
    {
        $now = now();
        $engDeptId = (int) DB::table('departments')
            ->where('company_id', $companyId)
            ->where('code', 'ENG')
            ->value('id');

        $usersByCode = DB::table('users')
            ->where('company_id', $companyId)
            ->pluck('id', 'employee_code')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $pmId = $usersByCode['ATM-004'] ?? array_values($usersByCode)[0];

        $workdays = $this->generateThirtyWorkdays(CarbonImmutable::parse('2026-12-15'));
        $startDate = $workdays[0]->toDateString();
        $endDate = $workdays[29]->toDateString();

        DB::table('projects')->updateOrInsert(
            ['company_id' => $companyId, 'code' => 'PRJ-ADMIN-ROLE'],
            [
                'department_id' => $engDeptId ?: null,
                'pm_user_id' => $pmId,
                'name' => 'Modul Admin Role',
                'goal_brief' => 'Membangun modul manajemen peran granular (RBAC), matriks izin, log audit keamanan immutable, dan antarmuka pengelolaan akses multi-cabang dalam 30 hari kerja.',
                'start_date' => $startDate,
                'end_date' => $endDate,
                'skip_weekends' => true,
                'sync_to_git_provider' => 'github',
                'git_repo_slug' => 'genthaandikaa/atomia',
                'status' => 'active',
                'published_at' => $now,
                'updated_at' => $now,
                'created_at' => $now,
            ],
        );

        $projectId = (int) DB::table('projects')
            ->where('company_id', $companyId)
            ->where('code', 'PRJ-ADMIN-ROLE')
            ->value('id');

        $memberSpecs = [
            'ATM-004' => ['lead_pm', 100],
            'ATM-005' => ['backend_engineer', 100],
            'ATM-006' => ['frontend_engineer', 100],
            'ATM-007' => ['ai_engineer', 80],
            'ATM-008' => ['ui_designer', 80],
            'ATM-009' => ['qa_analyst', 100],
            'ATM-010' => ['frontend_engineer', 100],
            'ATM-011' => ['backend_engineer', 100],
        ];

        foreach ($memberSpecs as $empCode => [$projectRole, $allocation]) {
            if (! isset($usersByCode[$empCode])) {
                continue;
            }

            DB::table('project_members')->updateOrInsert(
                ['project_id' => $projectId, 'user_id' => $usersByCode[$empCode]],
                [
                    'project_role' => $projectRole,
                    'allocation_percent' => $allocation,
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );
        }

        $milestoneSpecs = [
            1 => ['Fondasi Skema RBAC & Kontrak API', $workdays[6]->toDateString()],
            2 => ['Middleware Otorisasi, Policy & Jejak Audit', $workdays[14]->toDateString()],
            3 => ['Antarmuka Matriks Role & Kontrol Akses Cabang', $workdays[22]->toDateString()],
            4 => ['Pengujian Keamanan, Optimasi Query & Rilis Produksi', $workdays[29]->toDateString()],
        ];

        $milestoneIds = [];
        foreach ($milestoneSpecs as $week => [$title, $dueDate]) {
            DB::table('project_milestones')->updateOrInsert(
                ['project_id' => $projectId, 'week_number' => $week],
                [
                    'title' => $title,
                    'description' => "Target pengiriman Minggu {$week} untuk Modul Admin Role.",
                    'due_date' => $dueDate,
                    'status' => 'active',
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );

            $milestoneIds[$week] = (int) DB::table('project_milestones')
                ->where('project_id', $projectId)
                ->where('week_number', $week)
                ->value('id');
        }

        $taskBlueprint = $this->thirtyUniqueTasksBlueprint();
        $taskIdByDay = [];

        foreach ($taskBlueprint as $index => $spec) {
            $daySeq = $index + 1;
            $weekNum = $daySeq <= 7 ? 1 : ($daySeq <= 15 ? 2 : ($daySeq <= 23 ? 3 : 4));
            $assigneeId = $usersByCode[$spec['assignee']] ?? $pmId;
            $scheduledDate = $workdays[$index]->toDateString();

            DB::table('tasks')->updateOrInsert(
                ['project_id' => $projectId, 'day_sequence' => $daySeq],
                [
                    'milestone_id' => $milestoneIds[$weekNum],
                    'assigned_to' => $assigneeId,
                    'created_by' => $pmId,
                    'scheduled_date' => $scheduledDate,
                    'original_scheduled_date' => $scheduledDate,
                    'title' => $spec['title'],
                    'description' => $spec['description'],
                    'priority' => $spec['priority'],
                    'status' => 'scheduled',
                    'is_pull_ahead' => false,
                    'pull_ahead_penalty_exempt' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );

            $taskId = (int) DB::table('tasks')
                ->where('project_id', $projectId)
                ->where('day_sequence', $daySeq)
                ->value('id');

            $taskIdByDay[$daySeq] = $taskId;

            DB::table('task_acceptance_criteria')->where('task_id', $taskId)->delete();
            foreach ($spec['criteria'] as $sortIdx => [$text, $weight, $mandatory]) {
                DB::table('task_acceptance_criteria')->insert([
                    'task_id' => $taskId,
                    'sort_order' => $sortIdx + 1,
                    'criterion_text' => $text,
                    'weight_percent' => $weight,
                    'is_mandatory' => $mandatory,
                    'employee_checked' => false,
                    'ai_status' => 'pending',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        for ($day = 2; $day <= 30; $day++) {
            DB::table('task_dependencies')->updateOrInsert(
                [
                    'task_id' => $taskIdByDay[$day],
                    'depends_on_task_id' => $taskIdByDay[$day - 1],
                ],
                [
                    'dependency_type' => 'finish_to_start',
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );
        }
    }

    /**
     * Menghasilkan 30 hari kerja berurutan dengan melewati Sabtu dan Minggu.
     *
     * @return array<int, CarbonImmutable>
     */
    private function generateThirtyWorkdays(CarbonImmutable $start): array
    {
        $days = [];
        $cursor = $start;

        while (count($days) < 30) {
            if (! $cursor->isWeekend()) {
                $days[] = $cursor;
            }
            $cursor = $cursor->addDay();
        }

        return $days;
    }

    /**
     * Daftar 30 micro-task unik beserta kriteria kelulusan berbobot 100% untuk proyek Modul Admin Role.
     *
     * @return array<int, array{assignee: string, priority: string, title: string, description: string, criteria: array<int, array{0: string, 1: int, 2: bool}>}>
     */
    private function thirtyUniqueTasksBlueprint(): array
    {
        $items = [
            ['ATM-005', 'high', 'Finalisasi Skema Tabel Roles, Permissions & Pivot', 'Merancang struktur 3NF tabel roles, permissions, dan role_permissions di MySQL InnoDB.', 'Migrasi tabel roles & permissions berjalan tanpa error', 'Unique index pada role_id dan permission_id terpasang'],
            ['ATM-008', 'high', 'Wireframe Halaman Matriks Izin & Panel Detail Role', 'Menyusun tata letak tabel matriks izin per modul sesuai standar WCAG 2.2 AA.', 'Layout matriks role tampil rapi di lebar 1440px dan 390px', 'Kontras teks dan badge status minimal 4.5:1'],
            ['ATM-011', 'high', 'Seeder Katalog 13 Izin Modular & 5 Role Sistem', 'Membuat seeder idempoten untuk 5 peran utama dan pemetaan izin dasar per modul.', 'Seeder dapat dijalankan ulang tanpa duplikasi baris', 'Seluruh akun eksisting otomatis tertaut ke role_id valid'],
            ['ATM-005', 'high', 'Implementasi Repository & Service Pembacaan Matriks RBAC', 'Membangun RbacRepository dengan eager-loading permissions bebas query N+1.', 'Query daftar role memuat permissions dalam maksimal 2 query', 'Seluruh method memiliki kontrak interface dan PHPDoc'],
            ['ATM-006', 'medium', 'Komponen Tabel Matriks Checkbox Izin per Modul', 'Membuat komponen tabel interaktif untuk menampilkan grup modul dan status centang izin.', 'Grup izin dikelompokkan rapi berdasarkan nama modul', 'Perubahan checkbox memiliki indikator belum disimpan'],
            ['ATM-005', 'high', 'Middleware EnsurePermission & EnsureRole pada Route API', 'Menegakkan pengecekan izin granular dengan respons 403 standar ResponseHelper.', 'Endpoint terproteksi menolak role tanpa izin dengan HTTP 403', 'Cache permission per request mencegah query berulang'],
            ['ATM-009', 'medium', 'Kontrak Pengujian Otomatis Endpoint GET Roles & Permissions', 'Menulis feature test PHPUnit untuk memverifikasi struktur respons daftar role dan izin.', 'Seluruh skenario allow, deny 403, dan guest 401 hijau', 'Struktur JSON sesuai envelope standar SOP'],
            ['ATM-011', 'high', 'Endpoint PUT Pembaruan Matriks Izin Role secara Transaksional', 'Menyimpan pembaruan role_permissions di dalam DB::transaction() beserta FormRequest.', 'Validasi menolak slug permission yang tidak terdaftar (422)', 'Perubahan tersimpan atomik di tabel role_permissions'],
            ['ATM-005', 'high', 'Proteksi Anti Self-Lockout pada Role Super Admin', 'Mencegah pencabutan izin manage_rbac dari peran super_admin agar sistem tidak terkunci.', 'Request pencabutan manage_rbac pada super_admin ditolak 422', 'Pesan error menjelaskan alasan keamanan secara lugas'],
            ['ATM-011', 'high', 'Model & Service SecurityAuditLogger Append-Only', 'Membangun pencatat security_audit_logs yang menolak operasi update maupun delete.', 'Percobaan update atau delete baris audit melempar LogicException', 'Field sensitif seperti password dan api_key otomatis disamarkan'],
            ['ATM-005', 'medium', 'Integrasi Pencatatan Audit pada Login, Logout & Gagal Masuk', 'Menghubungkan AuthService dengan SecurityAuditLogger untuk melacak sesi pengguna.', 'Login berhasil dan gagal tercatat lengkap dengan IP address', 'Logout mencatat aktor dan peran akun secara akurat'],
            ['ATM-006', 'high', 'Integrasi TanStack Query Daftar Role & Mutasi Simpan Izin', 'Menghubungkan UI matriks role ke API PUT /api/v1/roles/{id} dengan invalidasi cache.', 'Tombol Simpan Perubahan memperbarui cache query secara instan', 'Pesan error 422 dan 403 ditangani melalui error-handler global'],
            ['ATM-008', 'medium', 'Desain Drawer Detail Jejak Audit & Diff JSON Sebelum-Sesudah', 'Merancang tampilan perbandingan state JSON sebelum dan sesudah perubahan konfigurasi.', 'Perbedaan nilai lama dan baru terbaca jelas dengan font monospace', 'Tidak memakai warna neon atau nesting lebih dari 2 kartu'],
            ['ATM-010', 'high', 'Halaman Penjelajah Security Audit Logs dengan Filter & Paginasi', 'Membangun tabel daftar jejak audit keamanan lengkap dengan filter aksi dan aktor.', 'Tabel menampilkan spinner saat memuat dan empty state saat kosong', 'Paginasi bekerja sinkron dengan parameter query backend'],
            ['ATM-009', 'high', 'Uji Penetrasi Hak Akses Lintas 5 Role pada Endpoint Sensitif', 'Menguji akses silang Employee, PM, Dept Head, HRD, dan Super Admin pada route keamanan.', 'Akun non-admin tidak dapat mengubah matriks RBAC', 'HRD dapat membaca audit log tetapi tidak dapat mengubah RBAC'],
            ['ATM-011', 'medium', 'Endpoint Penugasan Role & Cabang pada Direktori Karyawan', 'Menyediakan API pembaruan role_id dan branch_id karyawan oleh Super Admin/HRD.', 'Perubahan role karyawan memperbarui users.role dan users.role_id', 'Perubahan role karyawan tercatat di security_audit_logs'],
            ['ATM-006', 'medium', 'Modal Ubah Peran Karyawan dengan Konfirmasi Dampak Izin', 'Membuat form React Hook Form + Zod untuk mengubah peran akun karyawan secara aman.', 'Pratinjau daftar izin baru tampil sebelum perubahan dikirim', 'Validasi wajib memilih peran aktif yang terdaftar'],
            ['ATM-007', 'medium', 'Konteks Memori Agen AI Berdasarkan Peran & Wewenang Pengguna', 'Menyesuaikan ringkasan briefing Messenger Agent dengan tanggung jawab role penerima.', 'Briefing pagi menyertakan konteks peran dan target tugas hari ini', 'Log eksekusi tercatat rapi di tabel ai_agent_logs'],
            ['ATM-010', 'medium', 'Sinkronisasi Daftar Permission Aktif pada Endpoint Auth Me', 'Memastikan frontend menerima array permissions terbaru saat sesi di-hydrate.', 'Response GET /api/v1/auth/me memuat array permissions akurat', 'Menu sidebar menyembunyikan modul yang tidak diizinkan'],
            ['ATM-005', 'high', 'Pembatasan Scope Data Multi-Cabang & Departemen pada Policy', 'Menambahkan aturan cakupan cabang/divisi untuk Dept Head pada pembacaan beban tim.', 'Dept Head hanya melihat rekomendasi beban kerja di divisinya', 'Super Admin dan HRD memiliki visibilitas lintas cabang'],
            ['ATM-008', 'medium', 'Audit Microcopy & Pesan Error Halaman Keamanan Tanpa Jargon', 'Menyelaraskan seluruh label tombol, judul, dan empty state dengan pedoman copywriting.', 'Semua tombol mengikuti pola kata kerja + objek berbahasa Indonesia', 'Nol istilah terlarang dari daftar anti-slop'],
            ['ATM-006', 'medium', 'Filter Pencarian Cepat Nama Izin & Modul pada Matriks RBAC', 'Menambahkan input filter instan untuk mencari izin spesifik di halaman pengaturan keamanan.', 'Filter membatasi baris modul secara instan tanpa lag', 'Tersedia tombol Hapus Filter saat pencarian tidak menemukan hasil'],
            ['ATM-011', 'medium', 'Ekspor Ringkasan Audit Keamanan Bulanan Format CSV Terstruktur', 'Menyediakan pengunduhan daftar security_audit_logs terfilter untuk kebutuhan kepatuhan.', 'File CSV memuat kolom waktu, aktor, aksi, entitas, dan IP', 'Hanya pengguna berizin view_audit_logs yang dapat mengunduh'],
            ['ATM-009', 'high', 'Pengujian Beban & Pencegahan Lazy-Loading pada Endpoint RBAC', 'Memverifikasi tidak ada LazyLoadingViolationException saat mode non-production aktif.', 'Seluruh endpoint RBAC dan Audit bebas N+1 query', 'Waktu respons lokal di bawah 100ms pada data seeder penuh'],
            ['ATM-010', 'medium', 'Navigasi Keyboard & Atribut ARIA pada Tabel Matriks Izin', 'Memastikan seluruh kontrol checkbox dan drawer audit dapat diakses penuh dengan keyboard.', 'Setiap kontrol memiliki label terhubung dan fokus ring jelas', 'Tombol Escape menutup drawer detail audit dengan mulus'],
            ['ATM-007', 'medium', 'Deteksi Anomali Percobaan Login Gagal Berulang di Panel Admin', 'Menampilkan ringkasan jumlah auth.login_failed 24 jam terakhir pada kartu ringkasan keamanan.', 'Angka percobaan gagal dihitung akurat dari security_audit_logs', 'Angka memakai kelas tabular-nums agar sejajar rapi'],
            ['ATM-005', 'high', 'Rate Limiting Ketat pada Endpoint Mutasi Role & Login', 'Memastikan throttle aktif pada endpoint autentikasi dan perubahan konfigurasi keamanan.', 'Percobaan melebihi batas per menit mengembalikan HTTP 429', 'Konfigurasi rate limiter tidak menghambat pengujian otomatis'],
            ['ATM-006', 'medium', 'Penanganan Status Offline, Retry & Skeleton pada Modul Admin Role', 'Melengkapi keempat state wajib (Loading, Empty, Error, Success) pada halaman keamanan.', 'Tombol Muat Ulang Data memicu refetch query saat gagal', 'Toast sukses muncul ringkas setelah matriks izin tersimpan'],
            ['ATM-009', 'high', 'Regresi End-to-End Siklus Login, Ubah Izin, hingga Verifikasi Menu', 'Menjalankan skenario penuh perubahan izin role hingga pembaruan visibilitas halaman.', 'Perubahan izin langsung berdampak pada akses API berikutnya', 'Seluruh test suite backend dan build frontend lulus 100%'],
            ['ATM-004', 'high', 'Dokumentasi Operasional Modul Admin Role & Serah Terima Rilis', 'Menyusun dokumentasi 12 bagian SOP untuk halaman pengaturan RBAC dan jejak audit.', 'Dokumen memuat daftar komponen, endpoint API, dan strategi error', 'Checklist pra-rilis disetujui PM dan Super Admin'],
        ];

        $formatted = [];
        foreach ($items as [$assignee, $priority, $title, $description, $crit1, $crit2]) {
            $formatted[] = [
                'assignee' => $assignee,
                'priority' => $priority,
                'title' => $title,
                'description' => $description,
                'criteria' => [
                    [$crit1, 60, true],
                    [$crit2, 40, true],
                ],
            ];
        }

        return $formatted;
    }
}
