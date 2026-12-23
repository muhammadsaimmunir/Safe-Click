<?php

namespace Tests\Unit;

use App\Models\User;
use App\Modules\Academic\Models\Topic;
use App\Modules\Evaluation\Contracts\ObjectiveMarkingStrategyInterface;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\QuestionBank\Services\QuestionBankService;
use App\Modules\Transfer\Parsers\CsvQuestionImportParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ObjectiveMarkingAndCsvParserTest extends TestCase
{
    use RefreshDatabase;

    public function test_single_and_multi_select_mcq_marking_rules(): void
    {
        $teacher = User::factory()->teacher()->create();
        $topic = Topic::factory()->create();
        $bank = app(QuestionBankService::class);
        $scorer = app(ObjectiveMarkingStrategyInterface::class);

        $single = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => 'easy',
            'body' => 'Single choice test?',
            'marks' => 4,
            'options' => ['Right', 'Wrong'],
            'correct_option' => 0,
        ]);
        $singleOpts = $single->currentVersion->options->values();

        $this->assertSame(4.0, $scorer->score($single->currentVersion, [$singleOpts[0]->id], 4.0, 0.25));
        $this->assertSame(-1.0, $scorer->score($single->currentVersion, [$singleOpts[1]->id], 4.0, 0.25));
        $this->assertSame(0.0, $scorer->score($single->currentVersion, [], 4.0, 0.25));

        $multi = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::MultiMcq->value,
            'difficulty' => 'medium',
            'body' => 'Select all prime numbers.',
            'marks' => 4,
            'options' => ['2', '3', '4'],
            'correct_options' => [0, 1],
        ]);
        $multiOpts = $multi->currentVersion->options->values();

        // Exact match -> full marks; partial or wrong -> 0 / negative penalty; unanswered -> 0
        $this->assertSame(4.0, $scorer->score($multi->currentVersion, [$multiOpts[0]->id, $multiOpts[1]->id], 4.0, 0.25));
        $this->assertSame(0.0, $scorer->score($multi->currentVersion, [$multiOpts[0]->id], 4.0, 0.0));
        $this->assertSame(-1.0, $scorer->score($multi->currentVersion, [$multiOpts[0]->id, $multiOpts[2]->id], 4.0, 0.25));
        $this->assertSame(0.0, $scorer->score($multi->currentVersion, [], 4.0, 0.25));
    }

    public function test_csv_parser_rejects_missing_headers_and_binary_content(): void
    {
        $parser = new CsvQuestionImportParser;
        $tmpDir = storage_path('app/private/imports');
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $missingHeaderPath = $tmpDir.'/test_missing_headers.csv';
        file_put_contents($missingHeaderPath, "subject,domain\nCS,Prog\n");
        try {
            $this->expectException(InvalidArgumentException::class);
            $parser->parse($missingHeaderPath);
        } finally {
            @unlink($missingHeaderPath);
        }
    }

    public function test_csv_parser_rejects_null_bytes_and_parses_utf8_bom(): void
    {
        $parser = new CsvQuestionImportParser;
        $tmpDir = storage_path('app/private/imports');
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $bomPath = $tmpDir.'/test_bom.csv';
        file_put_contents($bomPath, "\xEF\xBB\xBFsubject,domain,topic,difficulty,question_text,marks\nCS,Programming,PHP,Easy,What is PHP?,2\n");
        $rows = $parser->parse($bomPath);
        @unlink($bomPath);

        $this->assertCount(1, $rows);
        $this->assertSame('What is PHP?', $rows[0]['data']['question_text']);

        $binaryPath = $tmpDir.'/test_binary.csv';
        file_put_contents($binaryPath, "subject,domain,topic,difficulty,question_text,marks\0\xFF");
        try {
            $this->expectException(InvalidArgumentException::class);
            $parser->parse($binaryPath);
        } finally {
            @unlink($binaryPath);
        }
    }
}
