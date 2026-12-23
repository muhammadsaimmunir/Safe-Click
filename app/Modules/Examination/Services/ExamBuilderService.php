<?php

namespace App\Modules\Examination\Services;

use App\Models\User;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Examination\Domain\ExamReleaseMode;
use App\Modules\Examination\Domain\ExamSelectionMode;
use App\Modules\Examination\Domain\ExamStatus;
use App\Modules\Examination\Domain\SelectedQuestionItem;
use App\Modules\Examination\Exceptions\InsufficientQuestionPoolException;
use App\Modules\Examination\Exceptions\InvalidExamStateException;
use App\Modules\Examination\Models\Exam;
use App\Modules\Examination\Models\ExamQuestion;
use App\Modules\Examination\Models\ExamSelectionRule;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\Governance\Contracts\SystemSettingsInterface;
use App\Modules\QuestionBank\Models\Question;
use App\Modules\Shared\Contracts\ServerClockInterface;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Orchestrates multi-step Examination Builder persistence, pool generation, preview, and lifecycle transitions (FR-07, FR-08).
 */
final class ExamBuilderService
{
    public function __construct(
        private readonly ExamQuestionSelectionService $selectionService,
        private readonly ExamAssignmentService $assignmentService,
        private readonly SystemSettingsInterface $settings,
        private readonly AuditLoggerInterface $auditLogger,
        private readonly ServerClockInterface $clock,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listForUser(User $actor, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return Exam::query()
            ->with(['subject', 'creator'])
            ->withCount(['examQuestions', 'selectionRules', 'assignments'])
            ->when(! $actor->hasRole(UserRole::Admin), fn ($q) => $q->where('created_by', $actor->id))
            ->when(filled($filters['search'] ?? null), function ($q) use ($filters): void {
                $term = '%'.trim((string) $filters['search']).'%';
                $q->where(function ($inner) use ($term): void {
                    $inner->where('title', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->when(filled($filters['status'] ?? null), fn ($q) => $q->where('status', $filters['status']))
            ->when(filled($filters['subject_id'] ?? null), fn ($q) => $q->where('subject_id', $filters['subject_id']))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return array<string, mixed>
     */
    public function institutionalDefaults(): array
    {
        $nowUtc = $this->clock->nowUtc();
        $displayTz = (string) $this->settings->get('display_timezone', 'UTC');
        $tz = new DateTimeZone($displayTz);
        $localStart = $nowUtc->setTimezone($tz)->modify('+1 hour');
        $localEnd = $localStart->modify('+24 hours');

        return [
            'display_timezone' => $displayTz,
            'duration_minutes' => 60,
            'start_at_local' => $localStart->format('Y-m-d\TH:i'),
            'end_at_local' => $localEnd->format('Y-m-d\TH:i'),
            'attempt_limit' => (int) $this->settings->get('default_attempt_limit', 1),
            'pass_threshold_percent' => (float) $this->settings->get('default_pass_threshold_percent', 50),
            'negative_marking_enabled' => (bool) $this->settings->get('default_negative_marking_enabled', false),
            'negative_marking_ratio' => 0.25,
            'release_mode' => (string) $this->settings->get('default_release_mode', ExamReleaseMode::Manual->value),
            'secure_mode_enabled' => (bool) $this->settings->get('secure_mode_default', true),
            'interruption_countdown_seconds' => (int) $this->settings->get('interruption_countdown_seconds', 10),
            'interruption_flag_threshold' => (int) $this->settings->get('interruption_flag_threshold', 3),
            'timer_continues_during_interruption' => true,
            'restrict_copy_paste' => true,
            'restrict_context_menu' => true,
            'show_answer_review_on_release' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createDraft(User $actor, array $data, ?string $ip = null): Exam
    {
        $defaults = $this->institutionalDefaults();
        $durationSeconds = max(1, (int) ($data['duration_minutes'] ?? $defaults['duration_minutes'])) * 60;
        [$startUtc, $endUtc] = $this->resolveWindowUtc($data, $durationSeconds, $defaults);

        $negativeEnabled = array_key_exists('negative_marking_enabled', $data)
            ? (bool) $data['negative_marking_enabled']
            : (float) ($data['negative_marking_ratio'] ?? 0) > 0;
        $negativeRatio = $negativeEnabled ? round((float) ($data['negative_marking_ratio'] ?? 0.25), 4) : 0.0000;

        return DB::transaction(function () use ($actor, $data, $defaults, $durationSeconds, $startUtc, $endUtc, $negativeRatio, $ip): Exam {
            $exam = Exam::create([
                'created_by' => $actor->id,
                'subject_id' => filled($data['subject_id'] ?? null) ? (int) $data['subject_id'] : null,
                'title' => trim((string) $data['title']),
                'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
                'instructions' => filled($data['instructions'] ?? null) ? trim((string) $data['instructions']) : null,
                'duration_seconds' => $durationSeconds,
                'start_at' => $startUtc->format('Y-m-d H:i:s'),
                'end_at' => $endUtc->format('Y-m-d H:i:s'),
                'attempt_limit' => (int) ($data['attempt_limit'] ?? $defaults['attempt_limit']),
                'pass_threshold_percent' => round((float) ($data['pass_threshold_percent'] ?? $defaults['pass_threshold_percent']), 2),
                'total_marks' => 0.00,
                'negative_marking_ratio' => $negativeRatio,
                'shuffle_questions' => array_key_exists('shuffle_questions', $data) ? (bool) $data['shuffle_questions'] : true,
                'shuffle_options' => array_key_exists('shuffle_options', $data) ? (bool) $data['shuffle_options'] : true,
                'secure_mode_enabled' => array_key_exists('secure_mode_enabled', $data) ? (bool) $data['secure_mode_enabled'] : $defaults['secure_mode_enabled'],
                'release_mode' => $data['release_mode'] ?? $defaults['release_mode'],
                'selection_mode' => $data['selection_mode'] ?? ExamSelectionMode::Manual->value,
                'settings_json' => $this->mergeSettingsJson($defaults, $data),
                'status' => ExamStatus::Draft->value,
            ]);

            if (array_key_exists('manual_questions', $data) || array_key_exists('selection_rules', $data)) {
                $this->syncQuestionsAndRules($actor, $exam, $data);
            }

            if (
                ! empty($data['class_ids']) ||
                ! empty($data['group_ids']) ||
                ! empty($data['student_ids'])
            ) {
                $this->assignmentService->assignTargets(
                    $actor,
                    $exam,
                    (array) ($data['class_ids'] ?? []),
                    (array) ($data['group_ids'] ?? []),
                    (array) ($data['student_ids'] ?? []),
                    sync: true,
                    ip: $ip,
                );
            }

            $this->auditLogger->log($actor->id, 'exam_created', 'exam', $exam->id, ['status' => ExamStatus::Draft->value], $ip);

            return $exam->fresh(['subject', 'examQuestions.questionVersion', 'selectionRules', 'assignments']);
        });
    }

    /**
     * Updates a draft exam for any builder step; permanently rejects non-draft or attempted exams.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateDraftStep(User $actor, Exam $exam, int $step, array $data, ?string $ip = null): Exam
    {
        return DB::transaction(function () use ($actor, $exam, $step, $data, $ip): Exam {
            /** @var Exam $locked */
            $locked = Exam::query()->whereKey($exam->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isEditableDraft()) {
                throw new InvalidExamStateException('Published, closed, archived, or attempted examinations cannot be structurally modified.');
            }

            $defaults = $this->institutionalDefaults();

            if ($step === 1 || array_key_exists('title', $data)) {
                $locked->title = trim((string) ($data['title'] ?? $locked->title));
                $locked->subject_id = array_key_exists('subject_id', $data)
                    ? (filled($data['subject_id']) ? (int) $data['subject_id'] : null)
                    : $locked->subject_id;
                $locked->description = array_key_exists('description', $data)
                    ? (filled($data['description']) ? trim((string) $data['description']) : null)
                    : $locked->description;
                $locked->instructions = array_key_exists('instructions', $data)
                    ? (filled($data['instructions']) ? trim((string) $data['instructions']) : null)
                    : $locked->instructions;
            }

            if ($step === 2 || array_key_exists('manual_questions', $data) || array_key_exists('selection_rules', $data)) {
                if (filled($data['selection_mode'] ?? null)) {
                    $locked->selection_mode = ExamSelectionMode::from((string) $data['selection_mode']);
                }
                $locked->save();
                $this->syncQuestionsAndRules($actor, $locked, $data);
                $locked->refresh();
            }

            if ($step === 3 || array_key_exists('duration_minutes', $data) || array_key_exists('pass_threshold_percent', $data)) {
                $durationMinutes = (int) ($data['duration_minutes'] ?? max(1, (int) round($locked->duration_seconds / 60)));
                $newDurationSeconds = $durationMinutes * 60;
                $this->assertWindowCoversDuration($locked->start_at?->toDateTimeImmutable(), $locked->end_at?->toDateTimeImmutable(), $newDurationSeconds);

                $locked->duration_seconds = $newDurationSeconds;
                $locked->pass_threshold_percent = round((float) ($data['pass_threshold_percent'] ?? $locked->pass_threshold_percent), 2);

                $negativeEnabled = (bool) ($data['negative_marking_enabled'] ?? false);
                $locked->negative_marking_ratio = $negativeEnabled
                    ? round((float) ($data['negative_marking_ratio'] ?? 0.25), 4)
                    : 0.0000;
            }

            if ($step === 4 || array_key_exists('start_at', $data) || array_key_exists('end_at', $data)) {
                [$startUtc, $endUtc] = $this->resolveWindowUtc($data, (int) $locked->duration_seconds, $defaults, $locked);
                $locked->start_at = $startUtc->format('Y-m-d H:i:s');
                $locked->end_at = $endUtc->format('Y-m-d H:i:s');
                $locked->attempt_limit = (int) ($data['attempt_limit'] ?? $locked->attempt_limit);
                $locked->shuffle_questions = (bool) ($data['shuffle_questions'] ?? false);
                $locked->shuffle_options = (bool) ($data['shuffle_options'] ?? false);
                $locked->release_mode = ExamReleaseMode::from((string) ($data['release_mode'] ?? $locked->release_mode->value));
            }

            if ($step === 5 || array_key_exists('secure_mode_enabled', $data)) {
                $locked->secure_mode_enabled = (bool) ($data['secure_mode_enabled'] ?? false);
                $locked->settings_json = $this->mergeSettingsJson($locked->settings_json ?? $defaults, $data);
            }

            if ($step === 6 || array_key_exists('class_ids', $data) || array_key_exists('group_ids', $data) || array_key_exists('student_ids', $data)) {
                $this->assignmentService->assignTargets(
                    $actor,
                    $locked,
                    (array) ($data['class_ids'] ?? []),
                    (array) ($data['group_ids'] ?? []),
                    (array) ($data['student_ids'] ?? []),
                    sync: true,
                    ip: $ip,
                );
            }

            $locked->save();

            $this->auditLogger->log($actor->id, 'exam_updated', 'exam', $locked->id, ['step' => $step], $ip);

            return $locked->fresh(['subject', 'examQuestions.questionVersion.options', 'selectionRules', 'assignments']);
        });
    }

    public function regeneratePool(User $actor, Exam $exam, ?string $ip = null): Exam
    {
        return DB::transaction(function () use ($actor, $exam, $ip): Exam {
            /** @var Exam $locked */
            $locked = Exam::query()->whereKey($exam->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isEditableDraft()) {
                throw new InvalidExamStateException('Only draft examinations without started attempts can regenerate random pools.');
            }

            $owner = $locked->creator ?? $actor;
            $manualRows = $locked->examQuestions()
                ->with('questionVersion')
                ->where('selection_source', 'manual')
                ->get()
                ->map(fn (ExamQuestion $eq) => [
                    'question_id' => $eq->questionVersion->question_id,
                    'marks' => (float) $eq->marks,
                ])
                ->all();

            $ruleRows = $locked->selectionRules()
                ->get()
                ->map(fn (ExamSelectionRule $r) => [
                    'rule_id' => $r->id,
                    'subject_id' => $r->subject_id,
                    'domain_id' => $r->domain_id,
                    'topic_id' => $r->topic_id,
                    'difficulty' => $r->difficulty,
                    'question_type' => $r->question_type,
                    'question_count' => $r->question_count,
                    'marks_per_question' => $r->marks_per_question,
                ])
                ->all();

            $selectedItems = $this->selectionService->buildExamQuestionSet($owner, $manualRows, $ruleRows);
            $this->persistMaterializedQuestions($locked, $selectedItems);

            $this->auditLogger->log($actor->id, 'exam_pool_regenerated', 'exam', $locked->id, [
                'question_count' => $selectedItems->count(),
                'total_marks' => $locked->total_marks,
            ], $ip);

            return $locked->fresh(['examQuestions.questionVersion', 'selectionRules']);
        });
    }

    public function publish(User $actor, Exam $exam, ?string $ip = null): Exam
    {
        return DB::transaction(function () use ($actor, $exam, $ip): Exam {
            /** @var Exam $locked */
            $locked = Exam::query()->whereKey($exam->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ExamStatus::Draft) {
                throw new InvalidExamStateException('Only draft examinations can be published.');
            }

            $nowUtc = $this->clock->nowUtc();
            $startAt = $locked->start_at?->toDateTimeImmutable();
            $endAt = $locked->end_at?->toDateTimeImmutable();

            if ($startAt === null || $endAt === null || $endAt <= $startAt) {
                throw new InvalidExamStateException('Examination end time must be strictly after start time.');
            }

            if ($endAt <= $nowUtc) {
                throw new InvalidExamStateException('Cannot publish an examination whose end window has already passed.');
            }

            $this->assertWindowCoversDuration($startAt, $endAt, (int) $locked->duration_seconds);

            $pinned = $locked->examQuestions()->with('questionVersion.question')->orderBy('order_no')->get();

            if ($pinned->isEmpty()) {
                throw new InsufficientQuestionPoolException('At least one question is required before publishing this examination.');
            }

            // Re-verify all pinned questions remain active in Question Bank at publish time.
            $inactiveCount = $pinned->filter(fn (ExamQuestion $eq) => $eq->questionVersion?->question?->status !== 'active')->count();
            if ($inactiveCount > 0) {
                throw new InsufficientQuestionPoolException("{$inactiveCount} selected question(s) were archived before publishing. Please update question selection.");
            }

            $totalMarks = round((float) $pinned->sum('marks'), 2);
            if ($totalMarks <= 0) {
                throw new InvalidExamStateException('Examination total marks must be greater than zero.');
            }

            $locked->update([
                'total_marks' => $totalMarks,
                'status' => ExamStatus::Published->value,
                'published_at' => $nowUtc->format('Y-m-d H:i:s'),
            ]);

            $this->auditLogger->log($actor->id, 'exam_published', 'exam', $locked->id, [
                'question_count' => $pinned->count(),
                'total_marks' => $totalMarks,
                'assigned_students' => $this->assignmentService->countEligibleStudents($locked),
            ], $ip);

            return $locked->fresh(['subject', 'examQuestions.questionVersion', 'selectionRules', 'assignments']);
        });
    }

    public function close(User $actor, Exam $exam, ?string $ip = null): Exam
    {
        return DB::transaction(function () use ($actor, $exam, $ip): Exam {
            /** @var Exam $locked */
            $locked = Exam::query()->whereKey($exam->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ExamStatus::Published) {
                throw new InvalidExamStateException('Only published examinations can be closed.');
            }

            $nowUtc = $this->clock->nowUtc()->format('Y-m-d H:i:s');
            $locked->update([
                'status' => ExamStatus::Closed->value,
                'closed_at' => $nowUtc,
            ]);

            $this->auditLogger->log($actor->id, 'exam_closed', 'exam', $locked->id, [], $ip);

            return $locked->fresh();
        });
    }

    public function archive(User $actor, Exam $exam, ?string $ip = null): Exam
    {
        return DB::transaction(function () use ($actor, $exam, $ip): Exam {
            /** @var Exam $locked */
            $locked = Exam::query()->whereKey($exam->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [ExamStatus::Draft, ExamStatus::Closed], true)) {
                throw new InvalidExamStateException('Published examinations must be closed before archiving.');
            }

            $nowUtc = $this->clock->nowUtc()->format('Y-m-d H:i:s');
            $locked->update([
                'status' => ExamStatus::Archived->value,
                'archived_at' => $nowUtc,
            ]);

            $this->auditLogger->log($actor->id, 'exam_archived', 'exam', $locked->id, [], $ip);

            return $locked->fresh();
        });
    }

    /**
     * Read-only teacher preview simulation that never touches student attempt tables.
     *
     * @return array<string, mixed>
     */
    public function buildTeacherPreview(Exam $exam, bool $simulateShuffle = false): array
    {
        $questions = $exam->examQuestions()
            ->with(['questionVersion.options', 'questionVersion.question.topic.domain.subject'])
            ->orderBy('order_no')
            ->get();

        $rendered = $questions->map(function (ExamQuestion $eq, int $index) use ($exam, $simulateShuffle): array {
            $version = $eq->questionVersion;
            $options = $version->options->values();

            if ($simulateShuffle && $exam->shuffle_options && $options->isNotEmpty()) {
                $options = $options->shuffle()->values();
            }

            return [
                'display_no' => $index + 1,
                'marks' => (float) $eq->marks,
                'selection_source' => $eq->selection_source,
                'version' => $version,
                'options' => $options,
            ];
        });

        if ($simulateShuffle && $exam->shuffle_questions && $rendered->isNotEmpty()) {
            $rendered = $rendered->shuffle()->values()->map(function (array $item, int $idx): array {
                $item['display_no'] = $idx + 1;

                return $item;
            });
        }

        $totalMarks = round((float) $questions->sum('marks'), 2);
        $passMarks = round($totalMarks * ((float) $exam->pass_threshold_percent / 100), 2);

        return [
            'exam' => $exam,
            'questions' => $rendered,
            'questionCount' => $rendered->count(),
            'totalMarks' => $totalMarks,
            'passMarks' => $passMarks,
            'eligibleStudentsCount' => $this->assignmentService->countEligibleStudents($exam),
            'simulatedShuffle' => $simulateShuffle,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncQuestionsAndRules(User $actor, Exam $exam, array $data): void
    {
        $owner = $exam->creator ?? $actor;
        $manualItems = (array) ($data['manual_questions'] ?? []);
        $rawRules = (array) ($data['selection_rules'] ?? []);

        $exam->selectionRules()->delete();

        $persistedRules = [];
        foreach ($rawRules as $ruleData) {
            $count = (int) ($ruleData['question_count'] ?? 0);
            if ($count <= 0) {
                continue;
            }

            $rule = ExamSelectionRule::create([
                'exam_id' => $exam->id,
                'subject_id' => filled($ruleData['subject_id'] ?? null) ? (int) $ruleData['subject_id'] : null,
                'domain_id' => filled($ruleData['domain_id'] ?? null) ? (int) $ruleData['domain_id'] : null,
                'topic_id' => filled($ruleData['topic_id'] ?? null) ? (int) $ruleData['topic_id'] : null,
                'difficulty' => filled($ruleData['difficulty'] ?? null) ? (string) $ruleData['difficulty'] : null,
                'question_type' => filled($ruleData['question_type'] ?? null) ? (string) $ruleData['question_type'] : null,
                'question_count' => $count,
                'marks_per_question' => filled($ruleData['marks_per_question'] ?? null)
                    ? round((float) $ruleData['marks_per_question'], 2)
                    : null,
            ]);

            $persistedRules[] = [
                'rule_id' => $rule->id,
                'subject_id' => $rule->subject_id,
                'domain_id' => $rule->domain_id,
                'topic_id' => $rule->topic_id,
                'difficulty' => $rule->difficulty,
                'question_type' => $rule->question_type,
                'question_count' => $rule->question_count,
                'marks_per_question' => $rule->marks_per_question,
            ];
        }

        if ($manualItems === [] && $persistedRules === []) {
            throw ValidationException::withMessages([
                'questions' => 'Select at least one manual question or configure a random pool rule.',
            ]);
        }

        $selectedItems = $this->selectionService->buildExamQuestionSet($owner, $manualItems, $persistedRules);

        if ($manualItems !== [] && $persistedRules !== []) {
            $exam->selection_mode = ExamSelectionMode::Mixed;
        } elseif ($persistedRules !== []) {
            $exam->selection_mode = ExamSelectionMode::Random;
        } else {
            $exam->selection_mode = ExamSelectionMode::Manual;
        }

        $this->persistMaterializedQuestions($exam, $selectedItems);
    }

    /**
     * @param  Collection<int, SelectedQuestionItem>  $items
     */
    private function persistMaterializedQuestions(Exam $exam, Collection $items): void
    {
        $exam->examQuestions()->delete();

        $order = 1;
        foreach ($items as $item) {
            ExamQuestion::create([
                'exam_id' => $exam->id,
                'question_version_id' => $item->questionVersionId,
                'marks' => $item->marks,
                'order_no' => $order++,
                'selection_source' => $item->source,
                'selection_rule_id' => $item->selectionRuleId,
            ]);
        }

        $exam->total_marks = $this->selectionService->computeTotalMarks($items);
        $exam->save();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $defaults
     * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}
     */
    private function resolveWindowUtc(array $data, int $durationSeconds, array $defaults, ?Exam $existing = null): array
    {
        $timezone = (string) ($data['window_timezone'] ?? $defaults['display_timezone'] ?? 'UTC');
        $tz = new DateTimeZone($timezone);
        $utc = new DateTimeZone('UTC');

        $startUtc = filled($data['start_at'] ?? null)
            ? (new DateTimeImmutable((string) $data['start_at'], $tz))->setTimezone($utc)
            : ($existing?->start_at?->toDateTimeImmutable() ?? (new DateTimeImmutable((string) $defaults['start_at_local'], $tz))->setTimezone($utc));

        $endUtc = filled($data['end_at'] ?? null)
            ? (new DateTimeImmutable((string) $data['end_at'], $tz))->setTimezone($utc)
            : ($existing?->end_at?->toDateTimeImmutable() ?? (new DateTimeImmutable((string) $defaults['end_at_local'], $tz))->setTimezone($utc));

        $this->assertWindowCoversDuration($startUtc, $endUtc, $durationSeconds);

        return [$startUtc, $endUtc];
    }

    private function assertWindowCoversDuration(?DateTimeImmutable $startAt, ?DateTimeImmutable $endAt, int $durationSeconds): void
    {
        if ($startAt === null || $endAt === null || $endAt <= $startAt) {
            throw ValidationException::withMessages([
                'end_at' => 'Availability end time must be strictly after start time.',
            ]);
        }

        $windowSeconds = $endAt->getTimestamp() - $startAt->getTimestamp();

        if ($windowSeconds < $durationSeconds) {
            throw ValidationException::withMessages([
                'duration_minutes' => 'Exam availability window must be at least as long as the configured exam duration.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function mergeSettingsJson(array $base, array $data): array
    {
        $countdown = (int) ($base['interruption_countdown_seconds'] ?? 10);

        return [
            'restrict_copy_paste' => array_key_exists('restrict_copy_paste', $data)
                ? (bool) $data['restrict_copy_paste']
                : (bool) ($base['restrict_copy_paste'] ?? true),
            'restrict_context_menu' => array_key_exists('restrict_context_menu', $data)
                ? (bool) $data['restrict_context_menu']
                : (bool) ($base['restrict_context_menu'] ?? true),
            'interruption_countdown_seconds' => $countdown > 0 ? $countdown : 10,
            'timer_continues_during_interruption' => array_key_exists('timer_continues_during_interruption', $data)
                ? (bool) $data['timer_continues_during_interruption']
                : (bool) ($base['timer_continues_during_interruption'] ?? true),
            'interruption_flag_threshold' => max(1, (int) ($data['interruption_flag_threshold'] ?? $base['interruption_flag_threshold'] ?? 3)),
            'show_answer_review_on_release' => array_key_exists('show_answer_review_on_release', $data)
                ? (bool) $data['show_answer_review_on_release']
                : (bool) ($base['show_answer_review_on_release'] ?? false),
        ];
    }
}
