<?php

declare(strict_types=1);

namespace App\Services\Integrations;

use App\Repositories\Interfaces\AutonomousWorkforceRepositoryInterface;
use App\Repositories\Interfaces\IntegrationRepositoryInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GitSyncService
{
    /**
     * Inisialisasi GitSyncService dengan repository workforce dan integrasi.
     */
    public function __construct(
        private readonly AutonomousWorkforceRepositoryInterface $workforceRepository,
        private readonly IntegrationRepositoryInterface $integrationRepository,
    ) {}

    /**
     * Menyinkronkan seluruh task proyek menjadi Issues pada GitHub atau GitLab beserta assignee (G-30).
     *
     * @return array{provider: string, repo: string, synced_count: int, links: array<int, array<string, mixed>>}
     */
    public function syncProjectTasksToGitIssues(int $projectId): array
    {
        $project = $this->workforceRepository->findProjectOrFail($projectId);
        $provider = (string) ($project['sync_to_git_provider'] ?? 'none');
        $repoSlug = trim((string) ($project['git_repo_slug'] ?? ''));

        if (! in_array($provider, ['github', 'gitlab'], true) || $repoSlug === '') {
            return [
                'provider' => 'none',
                'repo' => $repoSlug,
                'synced_count' => 0,
                'links' => [],
            ];
        }

        $tasks = $this->workforceRepository->listProjectTasksWithDetails($projectId);
        $links = [];

        foreach ($tasks as $task) {
            if (! empty($task['external_link'])) {
                $links[] = $task['external_link'];

                continue;
            }

            $links[] = $this->syncSingleTaskIssue($task, $provider, $repoSlug);
        }

        return [
            'provider' => $provider,
            'repo' => $repoSlug,
            'synced_count' => count($links),
            'links' => $links,
        ];
    }

    /**
     * Membuat satu Issue di GitHub atau GitLab dan menyimpan pemetaannya di external_task_links.
     *
     * @param  array<string, mixed>  $task
     * @return array<string, mixed>
     */
    public function syncSingleTaskIssue(array $task, string $provider, string $repoSlug): array
    {
        $taskId = (int) $task['id'];
        $daySeq = (int) $task['day_sequence'];
        $assigneeId = (int) $task['assigned_to'];
        $gitIdentity = $this->integrationRepository->findVerifiedIdentityForUser($assigneeId, $provider);
        $gitUsername = $gitIdentity !== null ? (string) $gitIdentity['external_identifier'] : null;

        /** @var array<int, array<string, mixed>> $criteria */
        $criteria = $task['criteria'] ?? [];
        $checklist = array_map(
            static fn (array $c): string => "- [ ] {$c['criterion_text']} ({$c['weight_percent']}%)",
            $criteria,
        );

        $issueTitle = "[CD-{$taskId}] Hari #{$daySeq}: {$task['title']}";
        $issueBody = trim(($task['description'] ?? '')."\n\n### Acceptance Criteria\n".implode("\n", $checklist));

        $logId = $this->integrationRepository->createWebhookLog([
            'channel_type' => $provider,
            'direction' => 'outbound',
            'idempotency_key' => "{$provider}-issue-task-{$taskId}-".Str::random(6),
            'payload_json' => [
                'repo' => $repoSlug,
                'title' => $issueTitle,
                'assignee' => $gitUsername,
            ],
            'status' => 'pending',
        ]);

        if ($provider === 'github') {
            $created = $this->createGitHubIssue($repoSlug, $issueTitle, $issueBody, (string) $task['priority'], $gitUsername, $daySeq, $logId);
        } else {
            $created = $this->createGitLabIssue($repoSlug, $issueTitle, $issueBody, (string) $task['priority'], $daySeq, $logId);
        }

        return $this->integrationRepository->upsertExternalTaskLink($taskId, [
            'provider' => $provider,
            'repo_full_name' => $repoSlug,
            'external_issue_number' => $created['number'],
            'external_issue_url' => $created['url'],
            'sync_status' => $created['status'],
        ]);
    }

    /**
     * Memverifikasi tanda tangan HMAC-SHA256 header X-Hub-Signature-256 pada webhook GitHub (G-31).
     */
    public function verifyGitHubSignature(string $rawBody, ?string $signatureHeader): bool
    {
        $secret = trim((string) config('integrations.github.webhook_secret', ''));
        if ($secret === '' || $signatureHeader === null || ! str_starts_with($signatureHeader, 'sha256=')) {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, trim($signatureHeader));
    }

    /**
     * Memverifikasi header X-Gitlab-Token pada webhook GitLab secara timing-safe (G-31).
     */
    public function verifyGitLabToken(?string $tokenHeader): bool
    {
        $secret = trim((string) config('integrations.gitlab.webhook_secret', ''));
        if ($secret === '' || $tokenHeader === null) {
            return false;
        }

        return hash_equals($secret, trim($tokenHeader));
    }

    /**
     * Memproses webhook inbound GitHub (push commit / pull_request) menjadi bukti otomatis report_evidences (G-31).
     *
     * @param  array<string, mixed>  $payload
     * @return array{duplicate: bool, matched_task_id: int|null, evidence_id: int|null}
     */
    public function handleGitHubInbound(string $event, string $deliveryId, array $payload): array
    {
        $idempotencyKey = "gh-in-{$deliveryId}";
        if ($this->integrationRepository->webhookKeyExists($idempotencyKey)) {
            return ['duplicate' => true, 'matched_task_id' => null, 'evidence_id' => null];
        }

        $logId = $this->integrationRepository->createWebhookLog([
            'channel_type' => 'github',
            'direction' => 'inbound',
            'idempotency_key' => $idempotencyKey,
            'http_status' => 200,
            'payload_json' => array_merge(['event' => $event], $payload),
            'status' => 'processing',
        ]);

        $repoName = (string) ($payload['repository']['full_name'] ?? '');

        if ($event === 'pull_request' && is_array($payload['pull_request'] ?? null)) {
            $pr = $payload['pull_request'];
            $prTitle = (string) ($pr['title'] ?? '');
            $prBody = (string) ($pr['body'] ?? '');
            $prUrl = (string) ($pr['html_url'] ?? '');
            $headSha = (string) ($pr['head']['sha'] ?? '');
            $referenceText = "{$prTitle} {$prBody}";

            $task = $this->integrationRepository->resolveTaskFromGitPayload('github', $repoName, null, $referenceText);
            if ($task !== null && $prUrl !== '') {
                $attached = $this->integrationRepository->attachGitAutoEvidenceToTask(
                    taskId: (int) $task['id'],
                    assigneeId: (int) $task['assigned_to'],
                    evidenceType: 'github_pr',
                    title: $prTitle,
                    url: $prUrl,
                    metadata: [
                        'changed_files' => (int) ($pr['changed_files'] ?? 1),
                        'additions' => (int) ($pr['additions'] ?? 0),
                        'deletions' => (int) ($pr['deletions'] ?? 0),
                        'state' => (string) ($pr['state'] ?? 'open'),
                        'head_sha' => $headSha,
                    ],
                    linkedPrUrl: $prUrl,
                    commitSha: $headSha !== '' ? $headSha : null,
                );

                $this->integrationRepository->updateWebhookLog($logId, ['status' => 'processed']);

                return [
                    'duplicate' => false,
                    'matched_task_id' => (int) $task['id'],
                    'evidence_id' => (int) $attached['evidence_id'],
                ];
            }
        }

        if ($event === 'push' && is_array($payload['commits'] ?? null)) {
            foreach ($payload['commits'] as $commit) {
                $message = (string) ($commit['message'] ?? '');
                $commitUrl = (string) ($commit['url'] ?? '');
                $sha = (string) ($commit['id'] ?? '');

                $task = $this->integrationRepository->resolveTaskFromGitPayload('github', $repoName, null, $message);
                if ($task !== null && $commitUrl !== '') {
                    $attached = $this->integrationRepository->attachGitAutoEvidenceToTask(
                        taskId: (int) $task['id'],
                        assigneeId: (int) $task['assigned_to'],
                        evidenceType: 'commit_url',
                        title: strtok($message, "\n") ?: 'Git Commit',
                        url: $commitUrl,
                        metadata: [
                            'sha' => $sha,
                            'added' => $commit['added'] ?? [],
                            'modified' => $commit['modified'] ?? [],
                        ],
                        linkedPrUrl: null,
                        commitSha: $sha !== '' ? $sha : null,
                    );

                    $this->integrationRepository->updateWebhookLog($logId, ['status' => 'processed']);

                    return [
                        'duplicate' => false,
                        'matched_task_id' => (int) $task['id'],
                        'evidence_id' => (int) $attached['evidence_id'],
                    ];
                }
            }
        }

        $this->integrationRepository->updateWebhookLog($logId, ['status' => 'ignored']);

        return ['duplicate' => false, 'matched_task_id' => null, 'evidence_id' => null];
    }

    /**
     * Memproses webhook inbound GitLab (Merge Request Hook / Push Hook) menjadi bukti otomatis report_evidences (G-31).
     *
     * @param  array<string, mixed>  $payload
     * @return array{duplicate: bool, matched_task_id: int|null, evidence_id: int|null}
     */
    public function handleGitLabInbound(string $event, string $deliveryId, array $payload): array
    {
        $idempotencyKey = "gl-in-{$deliveryId}";
        if ($this->integrationRepository->webhookKeyExists($idempotencyKey)) {
            return ['duplicate' => true, 'matched_task_id' => null, 'evidence_id' => null];
        }

        $logId = $this->integrationRepository->createWebhookLog([
            'channel_type' => 'gitlab',
            'direction' => 'inbound',
            'idempotency_key' => $idempotencyKey,
            'http_status' => 200,
            'payload_json' => array_merge(['event' => $event], $payload),
            'status' => 'processing',
        ]);

        $repoName = (string) ($payload['project']['path_with_namespace'] ?? '');
        $attrs = is_array($payload['object_attributes'] ?? null) ? $payload['object_attributes'] : [];

        if ($attrs !== []) {
            $mrTitle = (string) ($attrs['title'] ?? '');
            $mrDesc = (string) ($attrs['description'] ?? '');
            $mrUrl = (string) ($attrs['url'] ?? '');
            $lastSha = (string) ($attrs['last_commit']['id'] ?? '');

            $task = $this->integrationRepository->resolveTaskFromGitPayload('gitlab', $repoName, null, "{$mrTitle} {$mrDesc}");
            if ($task !== null && $mrUrl !== '') {
                $attached = $this->integrationRepository->attachGitAutoEvidenceToTask(
                    taskId: (int) $task['id'],
                    assigneeId: (int) $task['assigned_to'],
                    evidenceType: 'gitlab_mr',
                    title: $mrTitle,
                    url: $mrUrl,
                    metadata: [
                        'state' => (string) ($attrs['state'] ?? 'opened'),
                        'last_commit_sha' => $lastSha,
                    ],
                    linkedPrUrl: $mrUrl,
                    commitSha: $lastSha !== '' ? $lastSha : null,
                );

                $this->integrationRepository->updateWebhookLog($logId, ['status' => 'processed']);

                return [
                    'duplicate' => false,
                    'matched_task_id' => (int) $task['id'],
                    'evidence_id' => (int) $attached['evidence_id'],
                ];
            }
        }

        $this->integrationRepository->updateWebhookLog($logId, ['status' => 'ignored']);

        return ['duplicate' => false, 'matched_task_id' => null, 'evidence_id' => null];
    }

    /**
     * Memanggil REST API GitHub untuk membuat Issue nyata atau fallback simulasi lokal jika token kosong.
     *
     * @return array{number: string, url: string, status: string}
     */
    private function createGitHubIssue(
        string $repoSlug,
        string $title,
        string $body,
        string $priority,
        ?string $gitUsername,
        int $daySeq,
        int $logId,
    ): array {
        $token = trim((string) config('integrations.github.token', ''));
        $apiBase = rtrim((string) config('integrations.github.api_base', 'https://api.github.com'), '/');
        $timeout = max(3, (int) config('integrations.timeout_seconds', 12));

        if ($token === '') {
            $this->integrationRepository->updateWebhookLog($logId, [
                'http_status' => 200,
                'latency_ms' => 1,
                'status' => 'simulated_local',
            ]);

            return [
                'number' => (string) (100 + $daySeq),
                'url' => "https://github.com/{$repoSlug}/issues/".(100 + $daySeq),
                'status' => 'simulated_local',
            ];
        }

        $requestBody = [
            'title' => $title,
            'body' => $body,
            'labels' => ["priority:{$priority}", 'chronodesk-wbs'],
        ];
        if ($gitUsername !== null && $gitUsername !== '') {
            $requestBody['assignees'] = [$gitUsername];
        }

        $startedAt = hrtime(true);
        $response = Http::timeout($timeout)
            ->retry(2, 150, throw: false)
            ->withToken($token)
            ->acceptJson()
            ->post("{$apiBase}/repos/{$repoSlug}/issues", $requestBody);

        $latencyMs = (int) ((hrtime(true) - $startedAt) / 1_000_000);

        if ($response->successful()) {
            $json = $response->json();
            $this->integrationRepository->updateWebhookLog($logId, [
                'http_status' => $response->status(),
                'latency_ms' => $latencyMs,
                'status' => 'synced',
            ]);

            return [
                'number' => (string) ($json['number'] ?? $daySeq),
                'url' => (string) ($json['html_url'] ?? "https://github.com/{$repoSlug}/issues/{$daySeq}"),
                'status' => 'synced',
            ];
        }

        $this->integrationRepository->updateWebhookLog($logId, [
            'http_status' => $response->status(),
            'latency_ms' => $latencyMs,
            'status' => 'failed',
        ]);

        return [
            'number' => (string) (100 + $daySeq),
            'url' => "https://github.com/{$repoSlug}/issues/".(100 + $daySeq),
            'status' => 'pending_retry',
        ];
    }

    /**
     * Memanggil REST API GitLab untuk membuat Issue nyata atau fallback simulasi lokal jika token kosong.
     *
     * @return array{number: string, url: string, status: string}
     */
    private function createGitLabIssue(
        string $repoSlug,
        string $title,
        string $body,
        string $priority,
        int $daySeq,
        int $logId,
    ): array {
        $token = trim((string) config('integrations.gitlab.token', ''));
        $apiBase = rtrim((string) config('integrations.gitlab.api_base', 'https://gitlab.com/api/v4'), '/');
        $timeout = max(3, (int) config('integrations.timeout_seconds', 12));

        if ($token === '') {
            $this->integrationRepository->updateWebhookLog($logId, [
                'http_status' => 200,
                'latency_ms' => 1,
                'status' => 'simulated_local',
            ]);

            return [
                'number' => (string) (200 + $daySeq),
                'url' => "https://gitlab.com/{$repoSlug}/-/issues/".(200 + $daySeq),
                'status' => 'simulated_local',
            ];
        }

        $encodedProject = rawurlencode($repoSlug);
        $startedAt = hrtime(true);
        $response = Http::timeout($timeout)
            ->retry(2, 150, throw: false)
            ->withHeaders(['PRIVATE-TOKEN' => $token])
            ->acceptJson()
            ->post("{$apiBase}/projects/{$encodedProject}/issues", [
                'title' => $title,
                'description' => $body,
                'labels' => "priority:{$priority},chronodesk-wbs",
            ]);

        $latencyMs = (int) ((hrtime(true) - $startedAt) / 1_000_000);

        if ($response->successful()) {
            $json = $response->json();
            $this->integrationRepository->updateWebhookLog($logId, [
                'http_status' => $response->status(),
                'latency_ms' => $latencyMs,
                'status' => 'synced',
            ]);

            return [
                'number' => (string) ($json['iid'] ?? $daySeq),
                'url' => (string) ($json['web_url'] ?? "https://gitlab.com/{$repoSlug}/-/issues/{$daySeq}"),
                'status' => 'synced',
            ];
        }

        $this->integrationRepository->updateWebhookLog($logId, [
            'http_status' => $response->status(),
            'latency_ms' => $latencyMs,
            'status' => 'failed',
        ]);

        return [
            'number' => (string) (200 + $daySeq),
            'url' => "https://gitlab.com/{$repoSlug}/-/issues/".(200 + $daySeq),
            'status' => 'pending_retry',
        ];
    }
}
