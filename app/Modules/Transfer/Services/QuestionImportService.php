<?php

namespace App\Modules\Transfer\Services;

use App\Models\User;
use App\Modules\Academic\Models\Domain;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\Topic;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\QuestionBank\Domain\QuestionDifficulty;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\QuestionBank\Models\QuestionVersion;
use App\Modules\QuestionBank\Services\QuestionBankService;
use App\Modules\Shared\Contracts\ServerClockInterface;
use App\Modules\Transfer\Contracts\QuestionImportParserInterface;
use App\Modules\Transfer\Models\QuestionImport;
use App\Modules\Transfer\Parsers\XlsxQuestionImportParser;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Validates, previews, detects duplicates, and atomically commits bulk question imports (FR-06).
 */
final class QuestionImportService
{
    private const MAX_BYTES = 5_242_880; // 5 MB

    public function __construct(
        private readonly QuestionImportParserInterface $csvParser,
        private readonly XlsxQuestionImportParser $xlsxParser,
        private readonly QuestionBankService $questionBankService,
        private readonly AuditLoggerInterface $auditLogger,
        private readonly ServerClockInterface $clock,
    ) {}

    public function streamTemplateCsv(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'subject',
                'domain',
                'topic',
                'difficulty',
                'question_text',
                'option_a',
                'option_b',
                'option_c',
                'option_d',
                'correct_option',
                'marks',
                'explanation',
                'question_type',
                'rubric_text',
                'tags',
                'source',
            ]);
            fputcsv($handle, [
                'Computer Science',
                'Programming',
                'PHP Basics',
                'Medium',
                'Which symbol starts a PHP variable?',
                '$',
                '#',
                '@',
                '&',
                'A',
                '1',
                'PHP variables begin with a dollar sign.',
                'single_mcq',
                '',
                'php,variables',
                'Teacher-authored',
            ]);
            fclose($handle);
        }, 'safeclick-question-import-template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function previewUpload(User $teacher, UploadedFile $file, ?string $ip = null): QuestionImport
    {
        $ext = Str::lower((string) $file->getClientOriginalExtension());
        if (! in_array($ext, ['csv', 'txt', 'xlsx'], true)) {
            throw ValidationException::withMessages([
                'file' => ['Only UTF-8 CSV (or XLSX when enabled) files are permitted.'],
            ]);
        }

        if ($file->getSize() > self::MAX_BYTES || $file->getSize() === 0) {
            throw ValidationException::withMessages([
                'file' => ['File must be non-empty and at most 5 MB.'],
            ]);
        }

        if ($ext === 'xlsx' && ! XlsxQuestionImportParser::isSupported()) {
            throw ValidationException::withMessages([
                'file' => ['XLSX support is not installed on this server. Please use the CSV template.'],
            ]);
        }

        $mime = (string) $file->getMimeType();
        $allowedMimes = [
            'text/csv',
            'text/plain',
            'application/csv',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ];
        if ($mime !== '' && ! in_array($mime, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                'file' => ['Invalid file content type detected.'],
            ]);
        }

        // Store uploaded file strictly outside executable public paths
        $safeName = Str::uuid()->toString().'.'.$ext;
        $storedPath = $file->storeAs('imports', $safeName, 'local');
        $absolutePath = Storage::disk('local')->path($storedPath);
        $fileHash = hash_file('sha256', $absolutePath) ?: '';

        try {
            $parser = $ext === 'xlsx' ? $this->xlsxParser : $this->csvParser;
            $rawRows = $parser->parse($absolutePath);
        } catch (Throwable $e) {
            Storage::disk('local')->delete($storedPath);
            throw ValidationException::withMessages(['file' => [$e->getMessage()]]);
        }

        [$validRows, $errors] = $this->validateRows($teacher, $rawRows);

        return QuestionImport::create([
            'uploaded_by' => $teacher->id,
            'file_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'stored_path' => $storedPath,
            'file_hash' => $fileHash,
            'preview_token' => Str::random(40),
            'total_rows' => count($rawRows),
            'imported_rows' => 0,
            'failed_rows' => count($errors),
            'status' => 'previewed',
            'preview_payload_json' => $validRows,
            'error_summary_json' => $errors,
            'created_at' => $this->clock->nowUtc()->format('Y-m-d H:i:s'),
        ]);
    }

    public function commitPreview(User $teacher, string $previewToken, ?string $ip = null): QuestionImport
    {
        return DB::transaction(function () use ($teacher, $previewToken, $ip): QuestionImport {
            /** @var QuestionImport|null $import */
            $import = QuestionImport::query()
                ->where('preview_token', $previewToken)
                ->where('uploaded_by', $teacher->id)
                ->lockForUpdate()
                ->first();

            if ($import === null) {
                throw ValidationException::withMessages(['preview_token' => ['Import preview session was not found.']]);
            }

            // Prevent duplicate processing on double-submit
            if ($import->status === 'committed') {
                return $import;
            }

            $validRows = (array) ($import->preview_payload_json ?? []);
            if ($validRows === []) {
                throw ValidationException::withMessages(['preview_token' => ['There are no valid rows to import.']]);
            }

            $importedCount = 0;

            foreach ($validRows as $row) {
                $topic = $this->resolveOrCreateTaxonomy($row['subject'], $row['domain'], $row['topic']);
                $type = QuestionType::from($row['type']);
                $hash = $this->questionBankService->computeContentHash($type, $row['body'], $topic->id);

                $alreadyExists = QuestionVersion::query()
                    ->where('content_hash', $hash)
                    ->whereHas('question', fn ($q) => $q->where('created_by', $teacher->id)->where('status', 'active'))
                    ->exists();

                if ($alreadyExists) {
                    continue;
                }

                $this->questionBankService->createQuestion($teacher, [
                    'topic_id' => $topic->id,
                    'type' => $type->value,
                    'difficulty' => $row['difficulty'],
                    'body' => $row['body'],
                    'marks' => $row['marks'],
                    'rubric_text' => $row['rubric_text'] ?? null,
                    'explanation' => $row['explanation'] ?? null,
                    'tags' => $row['tags'] ?? '',
                    'source_attribution' => $row['source_attribution'] ?? 'CSV Import',
                    'options' => $row['options'] ?? [],
                    'correct_option' => $row['correct_option'] ?? null,
                    'correct_options' => $row['correct_options'] ?? [],
                ], $ip);

                $importedCount++;
            }

            $import->forceFill([
                'imported_rows' => $importedCount,
                'status' => 'committed',
                'committed_at' => $this->clock->nowUtc()->format('Y-m-d H:i:s'),
            ])->save();

            $this->auditLogger->log(
                $teacher->id,
                'import_committed',
                'import',
                $import->id,
                ['imported_rows' => $importedCount, 'failed_rows' => $import->failed_rows],
                $ip
            );

            return $import;
        });
    }

    /**
     * @param  list<array{row_no: int, data: array<string, string>}>  $rawRows
     * @return array{0: list<array<string, mixed>>, 1: list<array{row_no: int, message: string}>}
     */
    private function validateRows(User $teacher, array $rawRows): array
    {
        $validRows = [];
        $errors = [];
        $seenInFile = [];

        $existingHashes = QuestionVersion::query()
            ->whereHas('question', fn ($q) => $q->where('created_by', $teacher->id)->where('status', 'active'))
            ->pluck('content_hash')
            ->flip()
            ->all();

        foreach ($rawRows as $entry) {
            $rowNo = $entry['row_no'];
            $d = $entry['data'];

            $subject = trim($d['subject'] ?? '');
            $domain = trim($d['domain'] ?? '');
            $topic = trim($d['topic'] ?? '');
            $body = trim($d['question_text'] ?? '');
            $difficultyRaw = Str::lower(trim($d['difficulty'] ?? ''));
            $typeRaw = Str::lower(trim($d['question_type'] ?? 'single_mcq'));
            if ($typeRaw === '') {
                $typeRaw = 'single_mcq';
            }

            if ($subject === '' || $domain === '' || $topic === '') {
                $errors[] = ['row_no' => $rowNo, 'message' => 'Subject, domain, and topic are required.'];

                continue;
            }

            if ($body === '') {
                $errors[] = ['row_no' => $rowNo, 'message' => 'question_text is required.'];

                continue;
            }

            $difficulty = QuestionDifficulty::tryFrom($difficultyRaw);
            if ($difficulty === null) {
                $errors[] = ['row_no' => $rowNo, 'message' => 'difficulty must be Easy, Medium, or Hard.'];

                continue;
            }

            $type = QuestionType::tryFrom($typeRaw);
            if ($type === null) {
                $errors[] = ['row_no' => $rowNo, 'message' => 'question_type must be single_mcq, multi_mcq, short_answer, or long_answer.'];

                continue;
            }

            $marksRaw = $d['marks'] ?? '';
            if (! is_numeric($marksRaw) || (float) $marksRaw <= 0 || (float) $marksRaw > 1000) {
                $errors[] = ['row_no' => $rowNo, 'message' => 'marks must be a numeric value greater than 0.'];

                continue;
            }

            // Duplicate check (in-file + existing active questions in same topic/type/body)
            $normalizedKey = hash('sha256', Str::lower("{$subject}|{$domain}|{$topic}|{$type->value}|".preg_replace('/\s+/', ' ', $body)));
            if (isset($seenInFile[$normalizedKey])) {
                $errors[] = ['row_no' => $rowNo, 'message' => "Duplicate question within file (matches row {$seenInFile[$normalizedKey]})."];

                continue;
            }
            $seenInFile[$normalizedKey] = $rowNo;

            $existingTopic = $this->findExistingTopic($subject, $domain, $topic);
            if ($existingTopic !== null) {
                $dbHash = $this->questionBankService->computeContentHash($type, $body, $existingTopic->id);
                if (isset($existingHashes[$dbHash])) {
                    $errors[] = ['row_no' => $rowNo, 'message' => 'Duplicate question already exists in your active Question Bank.'];

                    continue;
                }
            }

            $options = [];
            $correctOptionIndex = null;
            $correctOptionIndices = [];

            if ($type->isObjective()) {
                $letters = ['a', 'b', 'c', 'd', 'e', 'f'];
                $letterToIndex = [];
                foreach ($letters as $l) {
                    $val = trim($d['option_'.$l] ?? '');
                    if ($val !== '') {
                        $letterToIndex[strtoupper($l)] = count($options);
                        $options[] = $val;
                    }
                }

                if (count($options) < 2) {
                    $errors[] = ['row_no' => $rowNo, 'message' => 'MCQ rows require at least two options (e.g. option_a, option_b).'];

                    continue;
                }

                $correctRaw = strtoupper(trim($d['correct_option'] ?? ''));
                if ($correctRaw === '') {
                    $errors[] = ['row_no' => $rowNo, 'message' => 'missing correct_option.'];

                    continue;
                }

                if ($type === QuestionType::SingleMcq) {
                    if (! isset($letterToIndex[$correctRaw])) {
                        $errors[] = ['row_no' => $rowNo, 'message' => "correct_option '{$correctRaw}' does not match a non-empty option."];

                        continue;
                    }
                    $correctOptionIndex = $letterToIndex[$correctRaw];
                } else {
                    $parts = array_filter(array_map('trim', explode(',', $correctRaw)));
                    $invalid = false;
                    foreach ($parts as $p) {
                        if (! isset($letterToIndex[$p])) {
                            $invalid = true;
                            break;
                        }
                        $correctOptionIndices[] = $letterToIndex[$p];
                    }
                    if ($invalid || $correctOptionIndices === []) {
                        $errors[] = ['row_no' => $rowNo, 'message' => 'correct_option for multi_mcq must list valid option letters (e.g. A,C).'];

                        continue;
                    }
                }
            }

            $validRows[] = [
                'row_no' => $rowNo,
                'subject' => $subject,
                'domain' => $domain,
                'topic' => $topic,
                'difficulty' => $difficulty->value,
                'type' => $type->value,
                'body' => $body,
                'marks' => round((float) $marksRaw, 2),
                'options' => $options,
                'correct_option' => $correctOptionIndex,
                'correct_options' => $correctOptionIndices,
                'explanation' => trim($d['explanation'] ?? ''),
                'rubric_text' => trim($d['rubric_text'] ?? ''),
                'tags' => trim($d['tags'] ?? ''),
                'source_attribution' => trim($d['source'] ?? 'CSV Import'),
            ];
        }

        return [$validRows, $errors];
    }

    private function findExistingTopic(string $subjectName, string $domainName, string $topicName): ?Topic
    {
        $subject = Subject::query()->whereRaw('LOWER(name) = ?', [Str::lower($subjectName)])->first();
        if ($subject === null) {
            return null;
        }

        $domain = Domain::query()
            ->where('subject_id', $subject->id)
            ->whereRaw('LOWER(name) = ?', [Str::lower($domainName)])
            ->first();
        if ($domain === null) {
            return null;
        }

        return Topic::query()
            ->where('domain_id', $domain->id)
            ->whereRaw('LOWER(name) = ?', [Str::lower($topicName)])
            ->first();
    }

    private function resolveOrCreateTaxonomy(string $subjectName, string $domainName, string $topicName): Topic
    {
        $subject = Subject::query()->whereRaw('LOWER(name) = ?', [Str::lower($subjectName)])->first()
            ?? Subject::create(['name' => $subjectName, 'status' => 'active']);

        $domain = Domain::query()
            ->where('subject_id', $subject->id)
            ->whereRaw('LOWER(name) = ?', [Str::lower($domainName)])
            ->first()
            ?? Domain::create(['subject_id' => $subject->id, 'name' => $domainName, 'status' => 'active']);

        return Topic::query()
            ->where('domain_id', $domain->id)
            ->whereRaw('LOWER(name) = ?', [Str::lower($topicName)])
            ->first()
            ?? Topic::create(['domain_id' => $domain->id, 'name' => $topicName, 'status' => 'active']);
    }
}
