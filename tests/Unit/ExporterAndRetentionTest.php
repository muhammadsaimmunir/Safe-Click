<?php

namespace Tests\Unit;

use App\Models\User;
use App\Modules\Academic\Models\Topic;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\Examination\Models\Exam;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\Governance\Contracts\SystemSettingsInterface;
use App\Modules\Governance\Models\AuditLog;
use App\Modules\Governance\Services\LogRetentionService;
use App\Modules\Monitoring\Models\ActivityLog;
use App\Modules\Shared\Contracts\ServerClockInterface;
use App\Modules\Transfer\Exporters\CsvReportExporter;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExporterAndRetentionTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_exporter_neutralizes_formula_injection_vectors(): void
    {
        $this->assertSame("'=SUM(A1:A5)", CsvReportExporter::sanitizeCell('=SUM(A1:A5)'));
        $this->assertSame("'+cmd|' /C calc'!A0", CsvReportExporter::sanitizeCell("+cmd|' /C calc'!A0"));
        $this->assertSame("'-2+3", CsvReportExporter::sanitizeCell('-2+3'));
        $this->assertSame("'@SUM(1,2)", CsvReportExporter::sanitizeCell('@SUM(1,2)'));
        $this->assertSame("'\t1+1", CsvReportExporter::sanitizeCell("\t1+1"));
        $this->assertSame("' =TRIM(A1)", CsvReportExporter::sanitizeCell(' =TRIM(A1)'));
        $this->assertSame('Dr. Elena Rostova', CsvReportExporter::sanitizeCell('Dr. Elena Rostova'));
        $this->assertSame('85.50%', CsvReportExporter::sanitizeCell('85.50%'));
    }

    public function test_audit_logger_redacts_sensitive_keys_and_retention_prunes_only_expired_records(): void
    {
        $clock = new class implements ServerClockInterface
        {
            public string $iso = '2026-12-12 12:00:00';

            public function nowUtc(): DateTimeImmutable
            {
                return new DateTimeImmutable($this->iso, new DateTimeZone('UTC'));
            }
        };
        $this->app->instance(ServerClockInterface::class, $clock);

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        Topic::factory()->create();

        // Redaction guard strips passwords, tokens, and answer text
        $logger = app(AuditLoggerInterface::class);
        $logger->log($admin->id, 'test_redaction', 'user', $student->id, [
            'password' => 'SuperSecret123!',
            'answer_text' => 'Confidential student essay',
            'nested' => ['token' => 'abc-123', 'safe_note' => 'kept'],
        ]);

        $latestAudit = AuditLog::query()->latest('id')->firstOrFail();
        $this->assertSame('[REDACTED]', $latestAudit->metadata_json['password']);
        $this->assertSame('[REDACTED]', $latestAudit->metadata_json['answer_text']);
        $this->assertSame('[REDACTED]', $latestAudit->metadata_json['nested']['token']);
        $this->assertSame('kept', $latestAudit->metadata_json['nested']['safe_note']);

        // Retention settings: activity = 30 days, audit = 90 days
        $settings = app(SystemSettingsInterface::class);
        $settings->set('activity_log_retention_days', 30, 'int', $admin->id);
        $settings->set('audit_log_retention_days', 90, 'int', $admin->id);

        $exam = Exam::factory()->create(['created_by' => $teacher->id]);
        $attempt = Attempt::create([
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'attempt_number' => 1,
            'started_at' => '2026-10-01 09:00:00',
            'effective_end_at' => '2026-10-01 10:00:00',
            'status' => AttemptStatus::Graded->value,
            'active_lock_flag' => null,
        ]);

        // Old vs recent activity logs
        ActivityLog::create([
            'attempt_id' => $attempt->id,
            'event_type' => 'fullscreen_exited',
            'event_time' => '2026-10-01 09:05:00', // > 30 days old -> should prune
        ]);
        ActivityLog::create([
            'attempt_id' => $attempt->id,
            'event_type' => 'fullscreen_restored',
            'event_time' => '2026-12-10 09:05:00', // 2 days old -> should remain
        ]);

        // Old audit log (> 90 days old)
        AuditLog::create([
            'actor_id' => $admin->id,
            'action' => 'legacy_event',
            'entity_type' => 'system',
            'created_at' => '2026-06-01 00:00:00',
        ]);

        $summary = app(LogRetentionService::class)->pruneExpired($admin->id, '127.0.0.1');

        $this->assertSame(1, $summary['activity_pruned']);
        $this->assertSame(1, $summary['audit_pruned']);
        $this->assertSame(1, ActivityLog::query()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'retention_cleanup_executed']);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'legacy_event']);
    }
}
