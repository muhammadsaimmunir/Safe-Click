<?php

namespace App\Modules\Governance\Console;

use App\Modules\Governance\Services\LogRetentionService;
use Illuminate\Console\Command;

/**
 * Scheduled maintenance command enforcing documented audit_logs and activity_logs retention periods (NFR-07).
 */
final class PruneExpiredLogsCommand extends Command
{
    protected $signature = 'logs:prune-expired';

    protected $description = 'Prune activity_logs and audit_logs older than configured institutional retention days';

    public function handle(LogRetentionService $retention): int
    {
        $summary = $retention->pruneExpired();
        $this->info(sprintf(
            'Pruned %d activity log(s) and %d audit log(s).',
            $summary['activity_pruned'],
            $summary['audit_pruned'],
        ));

        return self::SUCCESS;
    }
}
