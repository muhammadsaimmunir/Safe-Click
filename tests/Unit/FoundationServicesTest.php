<?php

namespace Tests\Unit;

use App\Models\User;
use App\Modules\Auth\Domain\AccountStatus;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\Governance\Contracts\SystemSettingsInterface;
use App\Modules\Shared\Contracts\ServerClockInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_server_clock_returns_utc_timezone(): void
    {
        $clock = app(ServerClockInterface::class);
        $now = $clock->nowUtc();

        $this->assertSame('UTC', $now->getTimezone()->getName());
    }

    public function test_audit_logger_persists_structured_event(): void
    {
        $actor = User::factory()->admin()->create();
        $logger = app(AuditLoggerInterface::class);

        $logger->log(
            actorId: $actor->id,
            action: 'system_initialized',
            entityType: 'system',
            entityId: null,
            metadata: ['phase' => 4],
            ipAddress: '127.0.0.1'
        );

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $actor->id,
            'action' => 'system_initialized',
            'entity_type' => 'system',
            'ip_address' => '127.0.0.1',
        ]);
    }

    public function test_system_settings_service_casts_typed_values(): void
    {
        $settings = app(SystemSettingsInterface::class);

        $settings->set('default_pass_threshold_percent', 60, 'int');
        $settings->set('secure_mode_default', true, 'bool');
        $settings->set('allowed_types', ['single_mcq', 'short_answer'], 'json');

        $this->assertSame(60, $settings->get('default_pass_threshold_percent'));
        $this->assertTrue($settings->get('secure_mode_default'));
        $this->assertSame(['single_mcq', 'short_answer'], $settings->get('allowed_types'));
        $this->assertSame('fallback', $settings->get('non_existent_key', 'fallback'));
    }

    public function test_user_role_and_status_helpers(): void
    {
        $teacher = User::factory()->teacher()->create();
        $inactive = User::factory()->inactive()->create();

        $this->assertTrue($teacher->hasRole(UserRole::Teacher));
        $this->assertFalse($teacher->hasRole(UserRole::Admin));
        $this->assertTrue($teacher->isActive());
        $this->assertFalse($inactive->isActive());
        $this->assertSame(AccountStatus::Inactive, $inactive->status);
    }
}
