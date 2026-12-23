<?php

namespace App\Modules\Monitoring\Services;

use App\Models\User;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Services\AttemptSubmissionService;
use App\Modules\Monitoring\Domain\ActivityEventType;
use App\Modules\Monitoring\Models\ActivityLog;
use App\Modules\Shared\Contracts\ServerClockInterface;
use DateTimeImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Validates, deduplicates, timestamps, and stores untrusted browser telemetry (FR-12, FR-13, BR-08).
 */
final class ActivityLogService
{
    /**
     * @var list<string>
     */
    private const ALLOWED_DETAIL_KEYS = [
        'shortcut',
        'surface',
        'reason',
        'browser_supported',
        'fullscreen_supported',
        'countdown_seconds',
        'visibility_state',
    ];

    public function __construct(
        private readonly AttemptSubmissionService $submissionService,
        private readonly ServerClockInterface $clock,
    ) {}

    /**
     * @param  array<string, mixed>  $rawDetails
     * @return array<string, mixed>
     */
    public function recordEvent(
        User $student,
        Attempt $attempt,
        ActivityEventType $type,
        ?string $clientEventId = null,
        array $rawDetails = [],
        ?string $ip = null,
    ): array {
        $outcome = DB::transaction(function () use ($student, $attempt, $type, $clientEventId, $rawDetails): array {
            /** @var Attempt $locked */
            $locked = Attempt::query()
                ->with('exam')
                ->whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->student_id !== $student->id) {
                throw new AuthorizationException('You do not own this examination attempt.');
            }

            if ($locked->status->isFinalized()) {
                return [
                    'statusCode' => 409,
                    'needsAutoSubmit' => false,
                    'logged' => false,
                    'error' => 'attempt_already_finalized',
                    'redirect_url' => route('attempts.confirmation', $locked),
                ];
            }

            $nowUtc = $this->clock->nowUtc();
            $exam = $locked->exam;
            $timerContinues = (bool) $exam->policySetting('timer_continues_during_interruption', true);
            $effectiveEnd = $locked->effective_end_at?->toDateTimeImmutable();
            $examEnd = $exam->end_at?->toDateTimeImmutable();

            // Hard window close or expired active timer (outside explicit pause exception) forces finalization.
            $hardWindowPassed = $examEnd !== null && $nowUtc >= $examEnd;
            $isPausedOnAlternativePolicy = ! $timerContinues && $locked->interruption_started_at !== null;
            $deadlinePassed = $effectiveEnd !== null && $nowUtc >= $effectiveEnd && ! $isPausedOnAlternativePolicy;

            if ($hardWindowPassed || $deadlinePassed) {
                return [
                    'statusCode' => 409,
                    'needsAutoSubmit' => true,
                    'logged' => false,
                    'error' => 'deadline_expired',
                ];
            }

            // Dedup Layer 1: explicit client_event_id retry deduplication.
            if ($clientEventId !== null && ActivityLog::query()
                ->where('attempt_id', $locked->id)
                ->where('client_event_id', $clientEventId)
                ->exists()) {
                return $this->buildSuccessResponse($locked, $nowUtc, deduplicated: true);
            }

            // Dedup Layer 2: burst deduplication for identical event types within 2 server seconds.
            $burstWindowStart = $nowUtc->modify('-2 seconds')->format('Y-m-d H:i:s');
            if (ActivityLog::query()
                ->where('attempt_id', $locked->id)
                ->where('event_type', $type->value)
                ->where('event_time', '>=', $burstWindowStart)
                ->exists()) {
                return $this->buildSuccessResponse($locked, $nowUtc, deduplicated: true);
            }

            $details = $this->sanitizeDetails($rawDetails);

            ActivityLog::create([
                'attempt_id' => $locked->id,
                'event_type' => $type->value,
                'event_time' => $nowUtc->format('Y-m-d H:i:s'),
                'client_event_id' => $clientEventId,
                'details_json' => $details === [] ? null : $details,
            ]);

            if ($type->countsAsInterruption()) {
                $locked->interruption_count = (int) $locked->interruption_count + 1;
                $threshold = max(1, (int) $exam->policySetting('interruption_flag_threshold', 3));
                if ($locked->interruption_count >= $threshold) {
                    $locked->flagged_for_review = true;
                }

                if (! $timerContinues && $locked->interruption_started_at === null) {
                    $locked->interruption_started_at = $nowUtc->format('Y-m-d H:i:s');
                }
            } elseif ($type === ActivityEventType::FullscreenRestored && ! $timerContinues && $locked->interruption_started_at !== null) {
                $pausedStart = $locked->interruption_started_at->toDateTimeImmutable();
                $elapsedPause = max(0, $nowUtc->getTimestamp() - $pausedStart->getTimestamp());

                if ($elapsedPause > 0 && $effectiveEnd !== null) {
                    $shiftedEnd = $effectiveEnd->modify("+{$elapsedPause} seconds");
                    $cappedEnd = ($examEnd !== null && $shiftedEnd > $examEnd) ? $examEnd : $shiftedEnd;
                    $locked->effective_end_at = $cappedEnd->format('Y-m-d H:i:s');
                    $locked->paused_seconds = (int) $locked->paused_seconds + $elapsedPause;
                }

                $locked->interruption_started_at = null;
            }

            $locked->save();

            return $this->buildSuccessResponse($locked->fresh(), $nowUtc, deduplicated: false);
        });

        if ($outcome['needsAutoSubmit']) {
            $finalized = $this->submissionService->submit($attempt, 'timer_expired', $ip);

            return [
                'statusCode' => 409,
                'logged' => false,
                'error' => 'deadline_expired',
                'redirect_url' => route('attempts.confirmation', $finalized),
            ];
        }

        unset($outcome['needsAutoSubmit']);

        return $outcome;
    }

    /**
     * @param  array<string, mixed>  $rawDetails
     * @return array<string, string|int|bool>
     */
    private function sanitizeDetails(array $rawDetails): array
    {
        $clean = [];

        foreach (self::ALLOWED_DETAIL_KEYS as $key) {
            if (! array_key_exists($key, $rawDetails)) {
                continue;
            }

            $val = $rawDetails[$key];
            if (is_bool($val) || is_int($val)) {
                $clean[$key] = $val;
            } elseif (is_string($val)) {
                $clean[$key] = mb_substr(trim($val), 0, 120);
            }
        }

        return $clean;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSuccessResponse(Attempt $attempt, DateTimeImmutable $nowUtc, bool $deduplicated): array
    {
        $effectiveEnd = $attempt->effective_end_at?->toDateTimeImmutable();
        $remaining = $effectiveEnd !== null
            ? max(0, $effectiveEnd->getTimestamp() - $nowUtc->getTimestamp())
            : 0;

        return [
            'statusCode' => $deduplicated ? 200 : 201,
            'needsAutoSubmit' => false,
            'logged' => true,
            'deduplicated' => $deduplicated,
            'event_time_utc' => $nowUtc->format(DATE_ATOM),
            'interruption_count' => (int) $attempt->interruption_count,
            'flagged_for_review' => (bool) $attempt->flagged_for_review,
            'remaining_seconds' => $remaining,
            'effective_end_at_utc' => $attempt->effective_end_at?->toIso8601String(),
        ];
    }
}
