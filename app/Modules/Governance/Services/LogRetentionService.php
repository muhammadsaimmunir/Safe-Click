<?php

namespace App\Modules\Governance\Services;

use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\Governance\Contracts\SystemSettingsInterface;
use App\Modules\Governance\Models\AuditLog;
use App\Modules\Monitoring\Models\ActivityLog;
use App\Modules\Shared\Contracts\ServerClockInterface;

/**
 * Enforces documented institutional retention windows for activity_logs and audit_logs (NFR-07, FR-20).
 */
final class LogRetentionService
{
    public function __construct(
        private readonly SystemSettingsInterface $settings,
        private readonly AuditLoggerInterface $auditLogger,
        private readonly ServerClockInterface $clock,
    ) {}

    /**
     * @return array{activity_pruned: int, audit_pruned: int, activity_cutoff_utc: string, audit_cutoff_utc: string}
     */
    public function pruneExpired(?int $actorId = null, ?string $ip = null): array
    {
        $nowUtc = $this->clock->nowUtc();
        $activityDays = max(30, (int) $this->settings->get('activity_log_retention_days', 365));
        $auditDays = max(90, (int) $this->settings->get('audit_log_retention_days', 730));

        $activityCutoff = $nowUtc->modify("-{$activityDays} days")->format('Y-m-d H:i:s');
        $auditCutoff = $nowUtc->modify("-{$auditDays} days")->format('Y-m-d H:i:s');

        $activityPruned = ActivityLog::query()
            ->where('event_time', '<', $activityCutoff)
            ->delete();

        $auditPruned = AuditLog::query()
            ->where('created_at', '<', $auditCutoff)
            ->delete();

        $this->auditLogger->log(
            $actorId,
            'retention_cleanup_executed',
            'governance_logs',
            null,
            [
                'activity_pruned' => $activityPruned,
                'audit_pruned' => $auditPruned,
                'activity_retention_days' => $activityDays,
                'audit_retention_days' => $auditDays,
            ],
            $ip,
        );

        return [
            'activity_pruned' => $activityPruned,
            'audit_pruned' => $auditPruned,
            'activity_cutoff_utc' => $activityCutoff,
            'audit_cutoff_utc' => $auditCutoff,
        ];
    }
}
