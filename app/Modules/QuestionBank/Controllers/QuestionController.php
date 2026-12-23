<?php

namespace App\Modules\QuestionBank\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\Domain;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\Topic;
use App\Modules\QuestionBank\Domain\QuestionDifficulty;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\QuestionBank\Models\Question;
use App\Modules\QuestionBank\Requests\SaveQuestionRequest;
use App\Modules\QuestionBank\Services\QuestionBankService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Thin Teacher controller for Question Bank CRUD, filtering, preview, and archiving (FR-05).
 */
final class QuestionController extends Controller
{
    public function __construct(
        private readonly QuestionBankService $questionService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Question::class);

        $filters = $request->only(['search', 'subject_id', 'domain_id', 'topic_id', 'difficulty', 'type', 'status']);
        $questions = $this->questionService->listForUser($request->user(), $filters);

        return view('teacher.questions.index', [
            'questions' => $questions,
            'subjects' => Subject::query()->where('status', 'active')->orderBy('name')->get(),
            'domains' => Domain::query()->where('status', 'active')->orderBy('name')->get(),
            'topics' => Topic::query()->with('domain.subject')->where('status', 'active')->orderBy('name')->get(),
            'types' => QuestionType::cases(),
            'difficulties' => QuestionDifficulty::cases(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Question::class);

        return view('teacher.questions.form', [
            'question' => null,
            'topics' => Topic::query()->with('domain.subject')->where('status', 'active')->orderBy('name')->get(),
            'types' => QuestionType::cases(),
            'difficulties' => QuestionDifficulty::cases(),
        ]);
    }

    public function store(SaveQuestionRequest $request): RedirectResponse
    {
        Gate::authorize('create', Question::class);

        $this->questionService->createQuestion($request->user(), $request->validated(), $request->ip());

        return redirect()->route('teacher.questions.index')->with('status', 'Question created successfully.');
    }

    public function edit(Question $question): View
    {
        Gate::authorize('update', $question);
        $question->load(['currentVersion.options', 'topic.domain.subject']);

        return view('teacher.questions.form', [
            'question' => $question,
            'topics' => Topic::query()->with('domain.subject')->where('status', 'active')->orderBy('name')->get(),
            'types' => QuestionType::cases(),
            'difficulties' => QuestionDifficulty::cases(),
        ]);
    }

    public function update(SaveQuestionRequest $request, Question $question): RedirectResponse
    {
        Gate::authorize('update', $question);

        $this->questionService->updateQuestion($request->user(), $question, $request->validated(), $request->ip());

        return redirect()->route('teacher.questions.index')->with('status', 'New question version saved safely.');
    }

    public function toggleArchive(Request $request, Question $question): RedirectResponse
    {
        Gate::authorize('archive', $question);

        $updated = $this->questionService->toggleArchive($request->user(), $question, $request->ip());
        $label = $updated->status === 'active' ? 'restored' : 'archived';

        return redirect()->route('teacher.questions.index')->with('status', "Question {$label}.");
    }
}
