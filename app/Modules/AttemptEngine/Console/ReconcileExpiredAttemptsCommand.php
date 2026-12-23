<?php

namespace App\Modules\AttemptEngine\Console;

use App\Modules\AttemptEngine\Services\AttemptQueryService;
use Illuminate\Console\Command;

/**
 * Sweeps overdue in_progress attempts and finalizes them safely when hosting cron runs (FR-14).
 */
final class ReconcileExpiredAttemptsCommand extends Command
{
    protected $signature = 'attempts:reconcile-expired';

    protected $description = 'Finalize any in-progress exam attempts whose authoritative UTC deadline has elapsed';

    public function handle(AttemptQueryService $queryService): int
    {
        $count = $queryService->reconcileAllExpiredAttempts();
        $this->info("Reconciled {$count} expired attempt(s).");

        return self::SUCCESS;
    }
}
