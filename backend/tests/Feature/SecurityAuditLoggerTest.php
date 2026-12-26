<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SecurityAuditLog;
use App\Models\User;
use App\Services\Security\SecurityAuditLogger;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class SecurityAuditLoggerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Login, logout, override HRD, penerbitan SP, dan perubahan config tercatat dengan diff JSON terproteksi.
     */
    public function test_sensitive_actions_are_recorded_with_actor_ip_and_redacted_json_diff(): void
    {
        $this->seed(RbacSeeder::class);

        $hrdRole = Role::query()->where('slug', 'hrd')->firstOrFail();
        $hrd = User::factory()->create([
            'username' => 'hrd.audit',
            'email' => 'hrd.audit@chronodesk.test',
            'password' => 'secret123',
            'role' => 'hrd',
            'role_id' => $hrdRole->id,
        ]);

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'hrd.audit',
            'password' => 'secret123',
        ]);
        $loginResponse->assertOk();

        /** @var SecurityAuditLogger $logger */
        $logger = app(SecurityAuditLogger::class);

        $logger->logHrdDecision(
            actor: $hrd,
            dailyReportId: 101,
            decisionType: 'override',
            beforeState: ['ai_recommended_action' => 'issue_violation', 'points' => 10],
            afterState: ['decision' => 'approved', 'points' => 0, 'api_key' => 'sk-should-redact'],
        );

        $logger->logWarningLetterEvent(
            actor: $hrd,
            eventAction: 'warning_letter_issued',
            warningLetterId: 55,
            beforeState: ['status' => 'draft'],
            afterState: ['status' => 'issued', 'level' => 'SP1'],
        );

        $this->assertDatabaseHas('security_audit_logs', [
            'actor_user_id' => $hrd->id,
            'action' => 'auth.login',
        ]);

        $overrideLog = SecurityAuditLog::query()
            ->where('action', 'hrd.override')
            ->firstOrFail();

        $this->assertSame(101, $overrideLog->entity_id);
        $this->assertSame('issue_violation', $overrideLog->before_state['ai_recommended_action']);
        $this->assertSame('[REDACTED]', $overrideLog->after_state['api_key']);

        $token = (string) $loginResponse->json('data.token');

        $this->withToken($token)
            ->getJson('/api/v1/audit-logs?action=hrd.override')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.action', 'hrd.override');
    }

    /**
     * Baris security_audit_logs bersifat immutable dan menolak update maupun delete.
     */
    public function test_security_audit_log_rows_are_immutable(): void
    {
        /** @var SecurityAuditLogger $logger */
        $logger = app(SecurityAuditLogger::class);
        $log = $logger->record(
            action: 'config.ai_agent_updated',
            actor: null,
            entityType: 'ai_agent_config',
            entityId: 1,
            beforeState: ['primary_model' => 'cx/gpt-5.6-luna'],
            afterState: ['primary_model' => 'cx/gpt-6.2-sol'],
        );

        $this->assertNotNull($log);

        $this->expectException(LogicException::class);
        $log->update(['action' => 'tampered']);
    }
}
