<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

use App\Repositories\Interfaces\AutonomousWorkforceRepositoryInterface;
use App\Services\AI\AiOrchestratorService;
use App\Services\Integrations\TelegramBotService;
use App\Services\Integrations\WhatsAppBotService;

class MessengerAgentService
{
    /**
     * Inisialisasi MessengerAgentService dengan orchestrator AI, repository workforce, dan adapter bot.
     */
    public function __construct(
        private readonly AiOrchestratorService $orchestrator,
        private readonly AutonomousWorkforceRepositoryInterface $workforceRepository,
        private readonly TelegramBotService $telegramBot,
        private readonly WhatsAppBotService $whatsAppBot,
    ) {}

    /**
     * Menyusun dan mengirimkan Morning Briefing 04:00 WIB ke Web Inbox, Bot Telegram, dan Bot WhatsApp (G-25).
     *
     * @param  array<string, mixed>  $task
     * @param  array<string, mixed>  $employee
     */
    public function deliverMorningBriefing(
        array $task,
        array $employee,
        bool $promotedFromPullAhead = false,
    ): string {
        $taskId = (int) $task['id'];
        $userId = (int) $employee['id'];
        $employeeName = (string) $employee['name'];
        $taskTitle = (string) $task['title'];
        $daySeq = (int) $task['day_sequence'];
        $issueUrl = $task['external_link']['external_issue_url'] ?? null;

        /** @var array<int, array<string, mixed>> $criteria */
        $criteria = $task['criteria'] ?? [];
        $criteriaTexts = array_map(static fn (array $c): string => (string) $c['criterion_text'], $criteria);

        $fallbackBriefing = $promotedFromPullAhead
            ? "Selamat pagi {$employeeName}. Tugas Hari #{$daySeq} ({$taskTitle}) yang kamu cicil kemarin kini menjadi tugas utama hari ini. Fokus tuntaskan kriteria wajib sebelum 17:00 WIB."
            : "Selamat pagi {$employeeName}. Tugas utamamu hari ini adalah Hari #{$daySeq}: {$taskTitle}. Pastikan seluruh kriteria wajib terpenuhi beserta bukti kerja sebelum 17:00 WIB.";

        if (is_string($issueUrl) && $issueUrl !== '') {
            $fallbackBriefing .= " Issue terkait: {$issueUrl}";
        }

        $aiResult = $this->orchestrator->runJsonAgentGracefully(
            agentKey: 'messenger',
            systemPrompt: 'Kamu adalah Messenger Agent yang menyusun briefing pagi operasional dalam bahasa Indonesia ringkas (maksimal 3 kalimat, lugas, tanpa jargon). Kembalikan JSON {"title": "...", "message": "..."}.',
            userPrompt: json_encode([
                'employee_name' => $employeeName,
                'day_sequence' => $daySeq,
                'task_title' => $taskTitle,
                'promoted_from_pull_ahead' => $promotedFromPullAhead,
                'criteria' => $criteriaTexts,
                'issue_url' => $issueUrl,
            ], JSON_THROW_ON_ERROR),
            requiredKeys: ['message'],
            fallbackFactory: static fn (): array => [
                'title' => "Tugas Hari #{$daySeq}: {$taskTitle}",
                'message' => $fallbackBriefing,
            ],
        );

        $messageBody = trim((string) ($aiResult['data']['message'] ?? $fallbackBriefing));
        $title = trim((string) ($aiResult['data']['title'] ?? "Briefing Pagi — Hari #{$daySeq}: {$taskTitle}"));

        $this->workforceRepository->saveTaskMorningBriefing($taskId, $messageBody);
        $this->workforceRepository->createInAppNotification(
            userId: $userId,
            category: 'morning_briefing',
            title: $title,
            body: $messageBody,
            actionUrl: '/panel/employee',
        );

        $this->telegramBot->sendToUser($userId, 'morning_briefing', "{$title}\n\n{$messageBody}", ['task_id' => $taskId]);
        $this->whatsAppBot->sendToUser($userId, 'morning_briefing', "{$title}\n\n{$messageBody}", ['task_id' => $taskId]);

        return $messageBody;
    }

    /**
     * Mengirimkan apresiasi pembukaan tugas hari berikutnya (Zero-Penalty Pull-Ahead) ke Web & Bot.
     *
     * @param  array<string, mixed>  $unlockedTask
     * @param  array<string, mixed>  $employee
     */
    public function deliverPullAheadUnlocked(array $unlockedTask, array $employee): string
    {
        $userId = (int) $employee['id'];
        $taskId = (int) $unlockedTask['id'];
        $daySeq = (int) $unlockedTask['day_sequence'];
        $taskTitle = (string) $unlockedTask['title'];

        $title = "Tugas Besok Terbuka (0 Risiko Penalti): Hari #{$daySeq}";
        $body = "Kerja bagus, {$employee['name']}. Tugas wajibmu hari ini telah lulus verifikasi sebelum pukul 15:00 WIB. Tugas Hari #{$daySeq} ({$taskTitle}) kini terbuka. Jika belum selesai sore ini, dijamin 0 poin pelanggaran dan progresmu lanjut besok.";

        $this->workforceRepository->createInAppNotification(
            userId: $userId,
            category: 'pull_ahead',
            title: $title,
            body: $body,
            actionUrl: '/panel/employee',
        );

        $this->telegramBot->sendToUser($userId, 'pull_ahead', "{$title}\n\n{$body}", ['task_id' => $taskId]);
        $this->whatsAppBot->sendToUser($userId, 'pull_ahead', "{$title}\n\n{$body}", ['task_id' => $taskId]);

        return $body;
    }

    /**
     * Menyusun dan menyampaikan pesan keputusan resmi HRD ke In-App Inbox dan kanal Bot karyawan (G-25).
     *
     * @param  array<string, mixed>  $employee
     */
    public function deliverOfficialHrdDecision(
        int $dailyReportId,
        string $taskTitle,
        string $decision,
        int $pointsDelta,
        ?string $reviewerNote,
        array $employee,
    ): string {
        $userId = (int) $employee['id'];
        $decisionLabel = match ($decision) {
            'approved' => 'Disetujui',
            'overridden' => 'Disesuaikan oleh HRD',
            'revision' => 'Perlu Revisi Bukti',
            'violation_confirmed' => 'Pelanggaran Dikonfirmasi',
            default => $decision,
        };

        $pointsSentence = $pointsDelta > 0
            ? " Tercatat penambahan {$pointsDelta} poin pelanggaran (dapat diajukan banding dalam 48 jam)."
            : ' Tidak ada penambahan poin pelanggaran.';

        $noteSentence = ($reviewerNote !== null && trim($reviewerNote) !== '')
            ? " Catatan reviewer: {$reviewerNote}"
            : '';

        $fallbackMessage = "Keputusan HRD untuk laporan tugas '{$taskTitle}': {$decisionLabel}.{$pointsSentence}{$noteSentence}";

        $aiResult = $this->orchestrator->runJsonAgentGracefully(
            agentKey: 'messenger',
            systemPrompt: 'Kamu adalah Messenger Agent HRD. Sampaikan keputusan resmi HRD secara sopan, jelas, dan objektif dalam bahasa Indonesia (maksimal 3 kalimat). Kembalikan JSON {"message": "..."}.',
            userPrompt: json_encode([
                'employee_name' => $employee['name'],
                'task_title' => $taskTitle,
                'decision' => $decisionLabel,
                'points_delta' => $pointsDelta,
                'reviewer_note' => $reviewerNote,
            ], JSON_THROW_ON_ERROR),
            requiredKeys: ['message'],
            fallbackFactory: static fn (): array => ['message' => $fallbackMessage],
        );

        $officialMessage = trim((string) ($aiResult['data']['message'] ?? $fallbackMessage));
        $title = "Keputusan Tinjauan Laporan — {$decisionLabel}";

        $this->workforceRepository->createInAppNotification(
            userId: $userId,
            category: 'hrd_decision',
            title: $title,
            body: $officialMessage,
            actionUrl: '/panel/employee',
        );

        $this->telegramBot->sendToUser($userId, 'hrd_decision', "{$title}\n\n{$officialMessage}", ['report_id' => $dailyReportId]);
        $this->whatsAppBot->sendToUser($userId, 'hrd_decision', "{$title}\n\n{$officialMessage}", ['report_id' => $dailyReportId]);

        return $officialMessage;
    }
}
