<?php

namespace App\Modules\Governance\Infrastructure;

use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\Governance\Models\AuditLog;
use App\Modules\Shared\Contracts\ServerClockInterface;

/**
 * Append-only database adapter for audit logging with automatic redaction of sensitive credentials/payloads (FR-20, NFR-07).
 */
final class DatabaseAuditLogger implements AuditLoggerInterface
{
    /**
     * @var list<string>
     */
    private const FORBIDDEN_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'remember_token',
        'session_id',
        'answer_text',
        'selected_option_id',
        'selected_option_ids',
    ];

    public function __construct(
        private readonly ServerClockInterface $clock,
    ) {}

    public function log(
        ?int $actorId,
        string $action,
        string $entityType,
        ?int $entityId = null,
        array $metadata = [],
        ?string $ipAddress = null
    ): void {
        $cleanMeta = $this->scrubMetadata($metadata);

        AuditLog::create([
            'actor_id' => $actorId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'metadata_json' => $cleanMeta === [] ? null : $cleanMeta,
            'ip_address' => $ipAddress,
            'created_at' => $this->clock->nowUtc()->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function scrubMetadata(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            $lower = strtolower((string) $key);
            if (in_array($lower, self::FORBIDDEN_KEYS, true)) {
                $clean[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $clean[$key] = $this->scrubMetadata($value);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
