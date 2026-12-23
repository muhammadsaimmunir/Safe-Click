<?php

namespace App\Modules\Governance\Contracts;

/**
 * Append-only audit trail logging contract (FR-20).
 */
interface AuditLoggerInterface
{
    /**
     * Record an accountable administrative, security, or assessment event.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        ?int $actorId,
        string $action,
        string $entityType,
        ?int $entityId = null,
        array $metadata = [],
        ?string $ipAddress = null
    ): void;
}
