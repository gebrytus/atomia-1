<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

use App\Models\User;
use App\Repositories\Interfaces\AutonomousWorkforceRepositoryInterface;
use App\Services\AI\AiOrchestratorService;
use App\Services\Security\SecurityAuditLogger;

class GovernanceAgentsService
{
    /**
     * Inisialisasi GovernanceAgentsService untuk Analyst, Dispute Mediator, SP Drafter, dan HRD Approval (G-26).
     */
    public function __construct(
        private readonly AiOrchestratorService $orchestrator,
        private readonly AutonomousWorkforceRepositoryInterface $workforceRepository,
        private readonly MessengerAgentService $messengerAgent,
        private readonly SecurityAuditLogger $auditLogger,
    ) {}

    /**
     * Memindai risiko burnout berbasis lembur + beban task aktif dan merekomendasikan pemindahan task sesuai skill (G-26).
     *
     * @return array{scanned_employees: int, recommendations_created: int, recommendations: array<int, array<string, mixed>>}
     */
    public function scanBurnoutAndRecommendRebalance(int $companyId): array
    {
        $metrics = $this->workforceRepository->collectWorkforceBurnoutMetrics($companyId);
        if (count($metrics) < 2) {
            return [
                'scanned_employees' => count($metrics),
                'recommendations_created' => 0,
                'recommendations' => [],
            ];
        }

        $sortedByLoad = $metrics;
        usort($sortedByLoad, static function (array $a, array $b): int {
            $scoreA = ($a['overtime_minutes'] * 2) + ($a['open_task_count'] * 60);
            $scoreB = ($b['overtime_minutes'] * 2) + ($b['open_task_count'] * 60);

            return $scoreB <=> $scoreA;
        });

        $overloaded = $sortedByLoad[0];
        $lightest = $sortedByLoad[count($sortedByLoad) - 1];

        $aiResult = $this->orchestrator->runJsonAgentGracefully(
            agentKey: 'analyst',
            systemPrompt: 'Kamu adalah Analyst Agent (Burnout & Skill Rebalancing). Analisis data lembur, jumlah task aktif, dan skill tim. '
                .'Kembalikan JSON {"recommendations": [{"task_id": int, "from_user_id": int, "to_user_id": int, "burnout_risk_score": 0-100, "reason": "..."}]}.',
            userPrompt: json_encode(['workforce_metrics' => $metrics], JSON_THROW_ON_ERROR),
            requiredKeys: ['recommendations'],
            fallbackFactory: static function () use ($overloaded, $lightest): array {
                $candidateTasks = $overloaded['open_tasks'] ?? [];
                if ($candidateTasks === [] || $overloaded['user_id'] === $lightest['user_id']) {
                    return ['recommendations' => []];
                }

                $targetTask = end($candidateTasks);
                $riskScore = min(98.0, 55.0 + ($overloaded['overtime_minutes'] / 10) + ($overloaded['open_task_count'] * 4));

                return [
                    'recommendations' => [
                        [
                            'task_id' => (int) $targetTask['id'],
                            'from_user_id' => (int) $overloaded['user_id'],
                            'to_user_id' => (int) $lightest['user_id'],
                            'burnout_risk_score' => round($riskScore, 2),
                            'reason' => "Beban lembur ({$overloaded['overtime_minutes']} menit) dan antrean tugas {$overloaded['name']} tinggi; dipindahkan ke {$lightest['name']} yang memiliki kapasitas longgar.",
                        ],
                    ],
                ];
            },
        );

        $saved = [];
        $validUserIds = array_column($metrics, 'user_id');

        if (is_array($aiResult['data']['recommendations'] ?? null)) {
            foreach ($aiResult['data']['recommendations'] as $rec) {
                if (! is_array($rec) || empty($rec['task_id']) || empty($rec['from_user_id']) || empty($rec['to_user_id'])) {
                    continue;
                }

                $fromId = (int) $rec['from_user_id'];
                $toId = (int) $rec['to_user_id'];
                if ($fromId === $toId || ! in_array($fromId, $validUserIds, true) || ! in_array($toId, $validUserIds, true)) {
                    continue;
                }

                $created = $this->workforceRepository->createWorkloadRecommendation(
                    taskId: (int) $rec['task_id'],
                    fromUserId: $fromId,
                    toUserId: $toId,
                    burnoutRiskScore: (float) ($rec['burnout_risk_score'] ?? 75.0),
                    reason: (string) ($rec['reason'] ?? 'Penyeimbangan beban kerja berbasis analisis kapasitas tim.'),
                );

                $this->orchestrator->rememberContext(
                    scopeType: 'user',
                    scopeId: $fromId,
                    agentKey: 'analyst',
                    summary: "Terdeteksi skor risiko beban kerja {$created['burnout_risk_score']}; disarankan redistribusi tugas #{$created['task_id']}.",
                    importanceScore: 1.4,
                );

                $saved[] = $created;
            }
        }

        return [
            'scanned_employees' => count($metrics),
            'recommendations_created' => count($saved),
            'recommendations' => $saved,
        ];
    }

    /**
     * Menerapkan atau menolak rekomendasi rebalancing beban kerja oleh PM atau Kepala Departemen.
     *
     * @return array<string, mixed>
     */
    public function reviewWorkloadRecommendation(int $recommendationId, User $reviewer, string $decision): array
    {
        $updated = $this->workforceRepository->applyWorkloadRecommendationDecision(
            recommendationId: $recommendationId,
            reviewerId: (int) $reviewer->getKey(),
            decision: $decision,
        );

        $this->auditLogger->logConfigChange(
            actor: $reviewer,
            configDomain: 'workload_rebalance_decision',
            entityId: $recommendationId,
            beforeState: ['status' => 'pending'],
            afterState: ['status' => $decision, 'task_id' => $updated['task_id']],
        );

        return $updated;
    }

    /**
     * Menyusun ringkasan kronologi objektif kasus banding dengan Dispute Mediator Agent (G-26).
     *
     * @return array{dispute_id: int, summary: string}
     */
    public function summarizeDisputeCase(int $disputeId): array
    {
        $context = $this->workforceRepository->findDisputeContextOrFail($disputeId);

        $fallbackSummary = sprintf(
            'Kronologi Objektif Banding #%d (%s — Tugas: %s): Karyawan mengajukan alasan "%s". Tercatat %d bukti laporan dan %d catatan blocker terkait pada tanggal %s. Keputusan akhir berada pada peninjau HRD.',
            $disputeId,
            $context['employee_name'],
            $context['task_title'],
            $context['reason'],
            count($context['evidences'] ?? []),
            count($context['blockers'] ?? []),
            $context['report_date'],
        );

        $aiResult = $this->orchestrator->runJsonAgentGracefully(
            agentKey: 'mediator',
            systemPrompt: 'Kamu adalah Dispute Mediator Agent yang netral. Susun ringkasan kronologi objektif berdasarkan absensi, bukti kerja, blocker, dan alasan karyawan dalam bahasa Indonesia (3-4 kalimat). Kembalikan JSON {"summary": "..."}.',
            userPrompt: json_encode($context, JSON_THROW_ON_ERROR),
            requiredKeys: ['summary'],
            fallbackFactory: static fn (): array => ['summary' => $fallbackSummary],
        );

        $summary = trim((string) ($aiResult['data']['summary'] ?? $fallbackSummary));
        $this->workforceRepository->saveDisputeMediatorSummary($disputeId, $summary);

        return [
            'dispute_id' => $disputeId,
            'summary' => $summary,
        ];
    }

    /**
     * Menyusun draf formal surat pembinaan / SP1-SP3 berdasarkan ambang poin pelanggaran (G-26).
     *
     * @return array<string, mixed>
     */
    public function draftWarningLetter(User $targetEmployee, string $level, int $totalPoints): array
    {
        $fallbackDraft = "SURAT PEMBINAAN & PERINGATAN ({$level})\n\n"
            ."Nama Karyawan : {$targetEmployee->name}\n"
            .'Kode Karyawan : '.($targetEmployee->employee_code ?? '-')."\n"
            ."Akumulasi Poin: {$totalPoints} Poin Pelanggaran Terkonfirmasi\n\n"
            ."Berdasarkan evaluasi Human-in-the-Loop HRD, akumulasi poin ketidakpatuhan pelaporan telah melampaui ambang {$level}. "
            .'Diharapkan melakukan perbaikan konsistensi pelaporan harian serta berkoordinasi dengan atasan langsung apabila mengalami hambatan kerja.';

        $aiResult = $this->orchestrator->runJsonAgentGracefully(
            agentKey: 'sp_drafter',
            systemPrompt: 'Kamu adalah SP Drafter Agent HRD perusahaan Indonesia. Susun draf resmi surat pembinaan atau Surat Peringatan (Notice/SP1/SP2/SP3) berbahasa Indonesia formal dan konstruktif. Kembalikan JSON {"draft_content": "..."}.',
            userPrompt: json_encode([
                'employee_name' => $targetEmployee->name,
                'employee_code' => $targetEmployee->employee_code,
                'level' => $level,
                'total_points' => $totalPoints,
            ], JSON_THROW_ON_ERROR),
            requiredKeys: ['draft_content'],
            fallbackFactory: static fn (): array => ['draft_content' => $fallbackDraft],
        );

        $content = trim((string) ($aiResult['data']['draft_content'] ?? $fallbackDraft));

        return $this->workforceRepository->createWarningLetterDraft(
            userId: (int) $targetEmployee->getKey(),
            level: $level,
            triggerPoints: $totalPoints,
            draftContent: $content,
        );
    }

    /**
     * Memproses keputusan Human-in-the-Loop HRD pada laporan harian, mencatat ledger, audit, pesan resmi, dan trigger draf SP.
     *
     * @return array{approval_id: int, official_message: string, total_violation_points: int, drafted_warning_letter: array<string, mixed>|null}
     */
    public function decideHrdApproval(
        int $reportId,
        User $reviewer,
        string $decision,
        int $pointsDelta,
        ?string $reviewerNote = null,
    ): array {
        $previewRecord = $this->workforceRepository->recordHrdDecisionAndPoints(
            reportId: $reportId,
            reviewerId: (int) $reviewer->getKey(),
            decision: $decision,
            pointsDelta: $pointsDelta,
            reviewerNote: $reviewerNote,
            officialMessage: 'Menyiapkan pesan resmi HRD...',
        );

        $report = $previewRecord['report'];
        $task = $this->workforceRepository->findTaskWithCriteriaOrFail((int) $report['task_id']);
        $employee = User::query()->findOrFail((int) $report['user_id']);

        $officialMessage = $this->messengerAgent->deliverOfficialHrdDecision(
            dailyReportId: $reportId,
            taskTitle: (string) $task['title'],
            decision: $decision,
            pointsDelta: $pointsDelta,
            reviewerNote: $reviewerNote,
            employee: $employee->toArray(),
        );

        $this->auditLogger->logHrdDecision(
            actor: $reviewer,
            dailyReportId: $reportId,
            decisionType: $decision,
            beforeState: [
                'ai_recommended_action' => $report['ai_recommended_action'] ?? null,
            ],
            afterState: [
                'decision' => $decision,
                'points_delta' => $pointsDelta,
                'reviewer_note' => $reviewerNote,
            ],
        );

        $totalPoints = $previewRecord['total_violation_points'];
        $draftedLetter = null;
        $spLevel = $this->resolveWarningLevel($totalPoints);

        if ($spLevel !== null && $pointsDelta > 0) {
            $draftedLetter = $this->draftWarningLetter($employee, $spLevel, $totalPoints);
        }

        return [
            'approval_id' => $previewRecord['approval_id'],
            'official_message' => $officialMessage,
            'total_violation_points' => $totalPoints,
            'drafted_warning_letter' => $draftedLetter,
        ];
    }

    /**
     * Menentukan level pembinaan atau Surat Peringatan sesuai ambang PRD §5 Pilar 5.
     */
    private function resolveWarningLevel(int $totalPoints): ?string
    {
        if ($totalPoints > 75) {
            return 'SP3';
        }
        if ($totalPoints >= 51) {
            return 'SP2';
        }
        if ($totalPoints >= 31) {
            return 'SP1';
        }
        if ($totalPoints >= 16) {
            return 'NOTICE';
        }

        return null;
    }
}
