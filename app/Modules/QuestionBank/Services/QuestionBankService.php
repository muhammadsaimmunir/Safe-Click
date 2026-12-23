<?php

namespace App\Modules\QuestionBank\Services;

use App\Models\User;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\QuestionBank\Domain\QuestionDifficulty;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\QuestionBank\Models\Question;
use App\Modules\QuestionBank\Models\QuestionOption;
use App\Modules\QuestionBank\Models\QuestionVersion;
use App\Modules\Shared\Contracts\ServerClockInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Manages teacher Question Bank CRUD, multi-facet filtering, and immutable version snapshots (FR-05).
 */
final class QuestionBankService
{
    public function __construct(
        private readonly AuditLoggerInterface $auditLogger,
        private readonly ServerClockInterface $clock,
    ) {}

    public function listForUser(User $actor, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return Question::query()
            ->with(['topic.domain.subject', 'currentVersion.options', 'creator'])
            ->when(! $actor->hasRole(UserRole::Admin), fn ($q) => $q->where('created_by', $actor->id))
            ->when(filled($filters['status'] ?? null), fn ($q) => $q->where('status', $filters['status']))
            ->when(filled($filters['topic_id'] ?? null), fn ($q) => $q->where('topic_id', $filters['topic_id']))
            ->when(filled($filters['domain_id'] ?? null), fn ($q) => $q->whereHas('topic', fn ($t) => $t->where('domain_id', $filters['domain_id'])))
            ->when(filled($filters['subject_id'] ?? null), fn ($q) => $q->whereHas('topic.domain', fn ($d) => $d->where('subject_id', $filters['subject_id'])))
            ->when(filled($filters['type'] ?? null), fn ($q) => $q->whereHas('currentVersion', fn ($v) => $v->where('type', $filters['type'])))
            ->when(filled($filters['difficulty'] ?? null), fn ($q) => $q->whereHas('currentVersion', fn ($v) => $v->where('difficulty', $filters['difficulty'])))
            ->when(filled($filters['search'] ?? null), function ($q) use ($filters): void {
                $term = '%'.trim((string) $filters['search']).'%';
                $q->whereHas('currentVersion', function ($v) use ($term): void {
                    $v->where('body', 'like', $term)
                        ->orWhere('source_attribution', 'like', $term)
                        ->orWhere('tags_json', 'like', $term);
                });
            })
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function createQuestion(User $actor, array $data, ?string $ip = null): Question
    {
        return DB::transaction(function () use ($actor, $data, $ip): Question {
            $question = Question::create([
                'created_by' => $actor->id,
                'topic_id' => (int) $data['topic_id'],
                'status' => $data['status'] ?? 'active',
            ]);

            $version = $this->createImmutableVersion($question, 1, $data);
            $question->forceFill(['current_version_id' => $version->id])->save();

            $this->auditLogger->log($actor->id, 'question_created', 'question', $question->id, ['version' => 1], $ip);

            return $question->fresh(['currentVersion.options', 'topic.domain.subject']);
        });
    }

    /**
     * Always appends a new immutable QuestionVersion when edited so historical exams/attempts remain intact (SRS §5.9).
     */
    public function updateQuestion(User $actor, Question $question, array $data, ?string $ip = null): Question
    {
        return DB::transaction(function () use ($actor, $question, $data, $ip): Question {
            $nextVersionNo = ((int) ($question->versions()->max('version_no') ?? 0)) + 1;

            $question->update([
                'topic_id' => (int) $data['topic_id'],
                'status' => $data['status'] ?? $question->status,
            ]);

            $version = $this->createImmutableVersion($question, $nextVersionNo, $data);
            $question->forceFill(['current_version_id' => $version->id])->save();

            $this->auditLogger->log($actor->id, 'question_version_created', 'question', $question->id, ['version' => $nextVersionNo], $ip);

            return $question->fresh(['currentVersion.options', 'topic.domain.subject']);
        });
    }

    public function toggleArchive(User $actor, Question $question, ?string $ip = null): Question
    {
        $next = $question->status === 'active' ? 'archived' : 'active';
        $question->update(['status' => $next]);

        $this->auditLogger->log($actor->id, 'question_status_changed', 'question', $question->id, ['status' => $next], $ip);

        return $question;
    }

    public function computeContentHash(QuestionType $type, string $body, int $topicId): string
    {
        $normalized = preg_replace('/\s+/', ' ', Str::lower(trim($body))) ?? '';

        return hash('sha256', "{$topicId}|{$type->value}|{$normalized}");
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createImmutableVersion(Question $question, int $versionNo, array $data): QuestionVersion
    {
        $type = $data['type'] instanceof QuestionType ? $data['type'] : QuestionType::from((string) $data['type']);
        $difficulty = $data['difficulty'] instanceof QuestionDifficulty ? $data['difficulty'] : QuestionDifficulty::from(Str::lower((string) $data['difficulty']));
        $tags = $this->parseTags($data['tags'] ?? []);
        $body = trim((string) $data['body']);

        $version = QuestionVersion::create([
            'question_id' => $question->id,
            'version_no' => $versionNo,
            'type' => $type,
            'difficulty' => $difficulty,
            'body' => $body,
            'marks' => round((float) $data['marks'], 2),
            'rubric_text' => filled($data['rubric_text'] ?? null) ? trim((string) $data['rubric_text']) : null,
            'explanation' => filled($data['explanation'] ?? null) ? trim((string) $data['explanation']) : null,
            'tags_json' => $tags === [] ? null : $tags,
            'source_attribution' => filled($data['source_attribution'] ?? null) ? trim((string) $data['source_attribution']) : null,
            'content_hash' => $this->computeContentHash($type, $body, $question->topic_id),
            'created_at' => $this->clock->nowUtc()->format('Y-m-d H:i:s'),
        ]);

        if ($type->isObjective()) {
            $rawOptions = (array) ($data['options'] ?? []);
            $correctSet = $this->resolveCorrectOptionSet($type, $data);
            $order = 1;

            foreach ($rawOptions as $idx => $text) {
                $trimmed = trim((string) $text);
                if ($trimmed === '') {
                    continue;
                }

                QuestionOption::create([
                    'question_version_id' => $version->id,
                    'option_text' => $trimmed,
                    'is_correct' => in_array((int) $idx, $correctSet, true),
                    'display_order' => $order++,
                ]);
            }
        }

        return $version;
    }

    /**
     * @return list<int>
     */
    private function resolveCorrectOptionSet(QuestionType $type, array $data): array
    {
        if ($type === QuestionType::SingleMcq) {
            return isset($data['correct_option']) ? [(int) $data['correct_option']] : [];
        }

        return array_values(array_map('intval', (array) ($data['correct_options'] ?? [])));
    }

    /**
     * @return list<string>
     */
    private function parseTags(mixed $raw): array
    {
        if (is_array($raw)) {
            return array_values(array_unique(array_filter(array_map(fn ($t) => trim((string) $t), $raw))));
        }

        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('trim', explode(',', $raw)))));
    }
}
