<?php

namespace App\Modules\AttemptEngine\Services;

use App\Models\User;
use App\Modules\AttemptEngine\Models\Answer;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Models\AttemptOptionOrder;
use App\Modules\AttemptEngine\Models\AttemptQuestion;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\Shared\Contracts\ServerClockInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Handles debounced & periodic autosaves with ownership, deadline, option-scope, and client_seq concurrency guards (FR-10, BR-05).
 */
final class AutosaveService
{
    public function __construct(
        private readonly AttemptSubmissionService $submissionService,
        private readonly ServerClockInterface $clock,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function saveAnswer(User $student, Attempt $attempt, array $payload, ?string $ip = null): array
    {
        $outcome = DB::transaction(function () use ($student, $attempt, $payload): array {
            /** @var Attempt $locked */
            $locked = Attempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if ($locked->student_id !== $student->id) {
                throw new AuthorizationException('You do not own this examination attempt.');
            }

            if ($locked->status->isFinalized()) {
                return [
                    'finalized' => true,
                    'needsAutoSubmit' => false,
                    'statusCode' => 409,
                    'error' => 'attempt_already_finalized',
                    'message' => 'This attempt has already been submitted and can no longer be modified.',
                ];
            }

            $nowUtc = $this->clock->nowUtc();
            $effectiveEnd = $locked->effective_end_at?->toDateTimeImmutable();

            if ($effectiveEnd !== null && $nowUtc >= $effectiveEnd) {
                return [
                    'finalized' => false,
                    'needsAutoSubmit' => true,
                    'statusCode' => 409,
                    'error' => 'deadline_expired',
                    'message' => 'Authoritative server deadline elapsed. Submitting your saved responses.',
                ];
            }

            $attemptQuestionId = (int) ($payload['attempt_question_id'] ?? 0);
            /** @var AttemptQuestion|null $aq */
            $aq = AttemptQuestion::query()
                ->with('questionVersion')
                ->where('id', $attemptQuestionId)
                ->where('attempt_id', $locked->id)
                ->first();

            if ($aq === null) {
                throw ValidationException::withMessages([
                    'attempt_question_id' => 'Question does not belong to this attempt.',
                ]);
            }

            $incomingSeq = (int) ($payload['client_seq'] ?? 0);
            if ($incomingSeq < 1) {
                throw ValidationException::withMessages([
                    'client_seq' => 'A positive answer revision sequence is required.',
                ]);
            }

            /** @var Answer|null $existing */
            $existing = Answer::query()
                ->where('attempt_id', $locked->id)
                ->where('attempt_question_id', $aq->id)
                ->first();

            $remainingSeconds = $effectiveEnd !== null
                ? max(0, $effectiveEnd->getTimestamp() - $nowUtc->getTimestamp())
                : 0;

            if ($existing !== null && $incomingSeq <= (int) $existing->client_seq) {
                return [
                    'finalized' => false,
                    'needsAutoSubmit' => false,
                    'statusCode' => 200,
                    'saved' => false,
                    'stale_ignored' => true,
                    'server_client_seq' => (int) $existing->client_seq,
                    'saved_at_utc' => $existing->saved_at?->toIso8601String(),
                    'server_now_utc' => $nowUtc->format(DATE_ATOM),
                    'remaining_seconds' => $remainingSeconds,
                    'is_marked_for_review' => (bool) $aq->is_marked_for_review,
                ];
            }

            [$selectedOptionId, $selectedOptionIdsJson, $answerText] = $this->validateAndNormalizeResponse($aq, $payload);

            $nowSql = $nowUtc->format('Y-m-d H:i:s');

            if ($existing !== null) {
                $existing->update([
                    'selected_option_id' => $selectedOptionId,
                    'selected_option_ids_json' => $selectedOptionIdsJson,
                    'answer_text' => $answerText,
                    'client_seq' => $incomingSeq,
                    'saved_at' => $nowSql,
                ]);
            } else {
                Answer::create([
                    'attempt_id' => $locked->id,
                    'attempt_question_id' => $aq->id,
                    'selected_option_id' => $selectedOptionId,
                    'selected_option_ids_json' => $selectedOptionIdsJson,
                    'answer_text' => $answerText,
                    'client_seq' => $incomingSeq,
                    'saved_at' => $nowSql,
                ]);
            }

            if (array_key_exists('is_marked_for_review', $payload)) {
                $aq->update(['is_marked_for_review' => (bool) $payload['is_marked_for_review']]);
            }

            return [
                'finalized' => false,
                'needsAutoSubmit' => false,
                'statusCode' => 200,
                'saved' => true,
                'stale_ignored' => false,
                'client_seq' => $incomingSeq,
                'saved_at_utc' => $nowUtc->format(DATE_ATOM),
                'server_now_utc' => $nowUtc->format(DATE_ATOM),
                'remaining_seconds' => $remainingSeconds,
                'is_marked_for_review' => (bool) $aq->fresh()->is_marked_for_review,
            ];
        });

        // Commit auto-finalization outside the aborted edit branch so expiry state persists durably.
        if ($outcome['needsAutoSubmit']) {
            $submitted = $this->submissionService->submit($attempt, 'timer_expired', $ip);

            return [
                'statusCode' => 409,
                'error' => 'deadline_expired',
                'status' => $submitted->status->value,
                'message' => $outcome['message'],
                'redirect_url' => route('attempts.confirmation', $submitted),
            ];
        }

        unset($outcome['finalized'], $outcome['needsAutoSubmit']);

        return $outcome;
    }

    /**
     * @return array<string, mixed>
     */
    public function toggleReview(User $student, Attempt $attempt, AttemptQuestion $attemptQuestion, bool $marked, ?string $ip = null): array
    {
        $needsSubmit = false;

        $result = DB::transaction(function () use ($student, $attempt, $attemptQuestion, $marked, &$needsSubmit): array {
            /** @var Attempt $locked */
            $locked = Attempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if ($locked->student_id !== $student->id || $attemptQuestion->attempt_id !== $locked->id) {
                throw new AuthorizationException('Unauthorized question review update.');
            }

            if ($locked->status->isFinalized()) {
                return ['statusCode' => 409, 'error' => 'attempt_already_finalized'];
            }

            $nowUtc = $this->clock->nowUtc();
            $effectiveEnd = $locked->effective_end_at?->toDateTimeImmutable();

            if ($effectiveEnd !== null && $nowUtc >= $effectiveEnd) {
                $needsSubmit = true;

                return ['statusCode' => 409, 'error' => 'deadline_expired'];
            }

            $attemptQuestion->update(['is_marked_for_review' => $marked]);

            return [
                'statusCode' => 200,
                'attempt_question_id' => $attemptQuestion->id,
                'is_marked_for_review' => $marked,
                'remaining_seconds' => $effectiveEnd !== null
                    ? max(0, $effectiveEnd->getTimestamp() - $nowUtc->getTimestamp())
                    : 0,
            ];
        });

        if ($needsSubmit) {
            $submitted = $this->submissionService->submit($attempt, 'timer_expired', $ip);
            $result['redirect_url'] = route('attempts.confirmation', $submitted);
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{0: ?int, 1: ?array<int, int>, 2: ?string}
     */
    private function validateAndNormalizeResponse(AttemptQuestion $aq, array $payload): array
    {
        $type = $aq->questionVersion->type;

        if ($type->isWritten()) {
            $rawText = $payload['answer_text'] ?? null;
            $text = $rawText !== null && trim((string) $rawText) !== '' ? (string) $rawText : null;

            return [null, null, $text];
        }

        $allowedOptionIds = AttemptOptionOrder::query()
            ->where('attempt_question_id', $aq->id)
            ->pluck('question_option_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($type === QuestionType::SingleMcq) {
            $optionId = filled($payload['selected_option_id'] ?? null) ? (int) $payload['selected_option_id'] : null;

            if ($optionId !== null && ! in_array($optionId, $allowedOptionIds, true)) {
                throw ValidationException::withMessages([
                    'selected_option_id' => 'Selected option does not belong to this question.',
                ]);
            }

            return [$optionId, null, null];
        }

        // Multi-select MCQ
        $rawList = array_values(array_unique(array_filter(array_map('intval', (array) ($payload['selected_option_ids'] ?? [])), fn (int $id) => $id > 0)));
        foreach ($rawList as $id) {
            if (! in_array($id, $allowedOptionIds, true)) {
                throw ValidationException::withMessages([
                    'selected_option_ids' => 'One or more selected options do not belong to this question.',
                ]);
            }
        }
        sort($rawList);

        return [null, $rawList === [] ? null : $rawList, null];
    }
}
