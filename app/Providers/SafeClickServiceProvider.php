<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\AttemptEngine\Console\ReconcileExpiredAttemptsCommand;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Policies\AttemptPolicy;
use App\Modules\Auth\Policies\UserPolicy;
use App\Modules\Evaluation\Contracts\ObjectiveMarkingStrategyInterface;
use App\Modules\Evaluation\Strategies\ExactMatchObjectiveMarkingStrategy;
use App\Modules\Examination\Contracts\QuestionSelectionStrategyInterface;
use App\Modules\Examination\Models\Exam;
use App\Modules\Examination\Policies\ExamPolicy;
use App\Modules\Examination\Strategies\RuleBasedRandomSelectionStrategy;
use App\Modules\Governance\Console\PruneExpiredLogsCommand;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\Governance\Contracts\SystemSettingsInterface;
use App\Modules\Governance\Infrastructure\DatabaseAuditLogger;
use App\Modules\Governance\Services\SystemSettingsService;
use App\Modules\QuestionBank\Models\Question;
use App\Modules\QuestionBank\Policies\QuestionPolicy;
use App\Modules\Shared\Contracts\ServerClockInterface;
use App\Modules\Shared\Infrastructure\UtcServerClock;
use App\Modules\Transfer\Contracts\QuestionImportParserInterface;
use App\Modules\Transfer\Contracts\ReportExporterInterface;
use App\Modules\Transfer\Exporters\CsvReportExporter;
use App\Modules\Transfer\Parsers\CsvQuestionImportParser;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Registers SafeClick modular service contracts and replaceable infrastructure bindings.
 */
final class SafeClickServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ServerClockInterface::class, UtcServerClock::class);
        $this->app->singleton(AuditLoggerInterface::class, DatabaseAuditLogger::class);
        $this->app->singleton(SystemSettingsInterface::class, SystemSettingsService::class);
        $this->app->singleton(QuestionImportParserInterface::class, CsvQuestionImportParser::class);
        $this->app->singleton(ReportExporterInterface::class, CsvReportExporter::class);
        $this->app->singleton(ObjectiveMarkingStrategyInterface::class, ExactMatchObjectiveMarkingStrategy::class);
        $this->app->singleton(QuestionSelectionStrategyInterface::class, RuleBasedRandomSelectionStrategy::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Question::class, QuestionPolicy::class);
        Gate::policy(Exam::class, ExamPolicy::class);
        Gate::policy(Attempt::class, AttemptPolicy::class);

        RateLimiter::for('attempt-events', function (Request $request): Limit {
            $userId = $request->user()?->id ?? $request->ip();
            $attemptParam = $request->route('attempt');
            $attemptKey = is_object($attemptParam) ? $attemptParam->id : (string) $attemptParam;

            return Limit::perMinute(60)->by("attempt-events:{$userId}:{$attemptKey}");
        });

        if ($this->app->runningInConsole()) {
            $this->commands([
                ReconcileExpiredAttemptsCommand::class,
                PruneExpiredLogsCommand::class,
            ]);
        }
    }
}
