<?php

namespace App\Modules\Examination\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\Domain;
use App\Modules\Academic\Models\StudentGroup;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\Topic;
use App\Modules\Auth\Domain\AccountStatus;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Examination\Domain\ExamReleaseMode;
use App\Modules\Examination\Domain\ExamSelectionMode;
use App\Modules\Examination\Domain\ExamStatus;
use App\Modules\Examination\Exceptions\InsufficientQuestionPoolException;
use App\Modules\Examination\Exceptions\InvalidExamStateException;
use App\Modules\Examination\Models\Exam;
use App\Modules\Examination\Models\ExamAssignment;
use App\Modules\Examination\Requests\AssignExamRequest;
use App\Modules\Examination\Requests\SaveExamStepRequest;
use App\Modules\Examination\Services\ExamAssignmentService;
use App\Modules\Examination\Services\ExamBuilderService;
use App\Modules\Examination\Services\ExamQuestionSelectionService;
use App\Modules\QuestionBank\Domain\QuestionDifficulty;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\QuestionBank\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Thin controller for the Teacher 7-step Exam Builder, Pool Checker, Preview, Assignment, and Lifecycle transitions (FR-07, FR-08).
 */
final class ExamController extends Controller
{
    public function __construct(
        private readonly ExamBuilderService $builder,
        private readonly ExamAssignmentService $assignments,
        private readonly ExamQuestionSelectionService $selectionService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Exam::class);

        $exams = $this->builder->listForUser($request->user(), $request->only(['search', 'status', 'subject_id']));

        return view('teacher.exams.index', [
            'exams' => $exams,
            'subjects' => Subject::query()->where('status', 'active')->orderBy('name')->get(),
            'statuses' => ExamStatus::cases(),
            'filters' => $request->only(['search', 'status', 'subject_id']),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Exam::class);

        return view('teacher.exams.builder', array_merge(
            $this->builderResources($request->user()),
            [
                'exam' => null,
                'step' => 1,
                'defaults' => $this->builder->institutionalDefaults(),
                'preview' => null,
                'eligibleStudents' => collect(),
                'poolSummary' => [],
            ]
        ));
    }

    public function store(SaveExamStepRequest $request): RedirectResponse
    {
        Gate::authorize('create', Exam::class);

        try {
            $exam = $this->builder->createDraft($request->user(), $request->validated(), $request->ip());
        } catch (InsufficientQuestionPoolException|InvalidExamStateException $e) {
            throw ValidationException::withMessages(['questions' => $e->getMessage()]);
        }

        $nextStep = (int) $request->input('next_step', 2);

        return redirect()
            ->route('teacher.exams.edit', ['exam' => $exam->id, 'step' => max(1, min(7, $nextStep))])
            ->with('status', 'Draft examination created. Continue configuring your assessment steps.');
    }

    public function edit(Request $request, Exam $exam): View|RedirectResponse
    {
        Gate::authorize('view', $exam);

        if (! $exam->isEditableDraft()) {
            return redirect()
                ->route('teacher.exams.preview', $exam)
                ->with('status', 'This examination is '.$exam->status->label().' and structurally locked to protect attempt integrity.');
        }

        $exam->load([
            'subject',
            'examQuestions.questionVersion.question.topic.domain.subject',
            'examQuestions.questionVersion.options',
            'selectionRules.topic',
            'selectionRules.domain',
            'selectionRules.subject',
            'assignments.academicClass',
            'assignments.group',
            'assignments.student',
        ]);

        $step = max(1, min(7, (int) $request->query('step', 1)));
        $defaults = $this->builder->institutionalDefaults();
        $preview = $this->builder->buildTeacherPreview($exam);
        $eligibleStudents = $this->assignments->resolveEligibleStudents($exam);

        $manualExcludeIds = $exam->examQuestions
            ->where('selection_source', 'manual')
            ->map(fn ($eq) => $eq->questionVersion?->question_id)
            ->filter()
            ->values()
            ->all();

        $rulePayloads = $exam->selectionRules->map(fn ($r) => [
            'subject_id' => $r->subject_id,
            'domain_id' => $r->domain_id,
            'topic_id' => $r->topic_id,
            'difficulty' => $r->difficulty,
            'question_type' => $r->question_type,
            'question_count' => $r->question_count,
        ])->all();

        $poolSummary = $rulePayloads !== []
            ? $this->selectionService->inspectPoolAvailability($exam->creator ?? $request->user(), $rulePayloads, $manualExcludeIds)
            : [];

        return view('teacher.exams.builder', array_merge(
            $this->builderResources($request->user()),
            [
                'exam' => $exam,
                'step' => $step,
                'defaults' => $defaults,
                'preview' => $preview,
                'eligibleStudents' => $eligibleStudents,
                'poolSummary' => $poolSummary,
            ]
        ));
    }

    public function update(SaveExamStepRequest $request, Exam $exam): RedirectResponse
    {
        Gate::authorize('view', $exam);

        $step = max(1, min(7, (int) $request->input('step', 1)));
        $nextStep = max(1, min(7, (int) $request->input('next_step', $step)));

        try {
            $this->builder->updateDraftStep($request->user(), $exam, $step, $request->validated(), $request->ip());
        } catch (InsufficientQuestionPoolException|InvalidExamStateException $e) {
            throw ValidationException::withMessages(['exam' => $e->getMessage()]);
        }

        return redirect()
            ->route('teacher.exams.edit', ['exam' => $exam->id, 'step' => $nextStep])
            ->with('status', "Step {$step} saved to draft.");
    }

    public function regeneratePool(Request $request, Exam $exam): RedirectResponse
    {
        Gate::authorize('view', $exam);

        try {
            $this->builder->regeneratePool($request->user(), $exam, $request->ip());
        } catch (InsufficientQuestionPoolException|InvalidExamStateException $e) {
            throw ValidationException::withMessages(['questions' => $e->getMessage()]);
        }

        return redirect()
            ->route('teacher.exams.edit', ['exam' => $exam->id, 'step' => 2])
            ->with('status', 'Random question pool regenerated cleanly.');
    }

    public function checkPoolAvailability(Request $request): JsonResponse
    {
        Gate::authorize('create', Exam::class);

        $validated = $request->validate([
            'subject_id' => ['nullable', 'integer'],
            'domain_id' => ['nullable', 'integer'],
            'topic_id' => ['nullable', 'integer'],
            'difficulty' => ['nullable', 'string'],
            'question_type' => ['nullable', 'string'],
            'question_count' => ['nullable', 'integer', 'min:1'],
            'exclude_question_ids' => ['nullable', 'array'],
            'exclude_question_ids.*' => ['integer'],
        ]);

        $count = max(1, (int) ($validated['question_count'] ?? 1));
        $exclude = array_map('intval', (array) ($validated['exclude_question_ids'] ?? []));
        $summary = $this->selectionService->inspectPoolAvailability(
            $request->user(),
            [[
                'subject_id' => $validated['subject_id'] ?? null,
                'domain_id' => $validated['domain_id'] ?? null,
                'topic_id' => $validated['topic_id'] ?? null,
                'difficulty' => $validated['difficulty'] ?? null,
                'question_type' => $validated['question_type'] ?? null,
                'question_count' => $count,
            ]],
            $exclude,
        );

        return response()->json($summary[0]);
    }

    public function preview(Request $request, Exam $exam): View
    {
        Gate::authorize('view', $exam);

        $simulateShuffle = $request->boolean('shuffled', false);
        $preview = $this->builder->buildTeacherPreview($exam, $simulateShuffle);

        return view('teacher.exams.preview', array_merge($preview, [
            'defaults' => $this->builder->institutionalDefaults(),
        ]));
    }

    public function assignForm(Request $request, Exam $exam): View
    {
        Gate::authorize('view', $exam);

        $exam->load(['assignments.academicClass', 'assignments.group', 'assignments.student', 'subject']);
        $resources = $this->builderResources($request->user());

        return view('teacher.exams.assign', [
            'exam' => $exam,
            'classes' => $resources['classes'],
            'groups' => $resources['groups'],
            'students' => $resources['students'],
            'eligibleStudents' => $this->assignments->resolveEligibleStudents($exam),
        ]);
    }

    public function assign(AssignExamRequest $request, Exam $exam): RedirectResponse
    {
        Gate::authorize('assign', $exam);

        $sync = $request->input('mode', 'append') === 'sync';

        try {
            $eligibleCount = $this->assignments->assignTargets(
                $request->user(),
                $exam,
                (array) $request->input('class_ids', []),
                (array) $request->input('group_ids', []),
                (array) $request->input('student_ids', []),
                sync: $sync,
                ip: $request->ip(),
            );
        } catch (InvalidExamStateException $e) {
            throw ValidationException::withMessages(['exam' => $e->getMessage()]);
        }

        if ($request->boolean('return_to_builder')) {
            $nextStep = max(1, min(7, (int) $request->input('next_step', 7)));

            return redirect()
                ->route('teacher.exams.edit', ['exam' => $exam->id, 'step' => $nextStep])
                ->with('status', "Assignments updated ({$eligibleCount} unique eligible student(s)).");
        }

        return redirect()
            ->route('teacher.exams.assign', $exam)
            ->with('status', "Assignments saved. {$eligibleCount} unique eligible student(s) currently assigned.");
    }

    public function removeAssignment(Request $request, Exam $exam, ExamAssignment $assignment): RedirectResponse
    {
        Gate::authorize('assign', $exam);

        try {
            $this->assignments->removeAssignment($request->user(), $exam, $assignment, $request->ip());
        } catch (InvalidExamStateException $e) {
            throw ValidationException::withMessages(['exam' => $e->getMessage()]);
        }

        return redirect()
            ->route('teacher.exams.assign', $exam)
            ->with('status', 'Assignment removed.');
    }

    public function publish(Request $request, Exam $exam): RedirectResponse
    {
        Gate::authorize('publish', $exam);

        try {
            $this->builder->publish($request->user(), $exam, $request->ip());
        } catch (InsufficientQuestionPoolException|InvalidExamStateException $e) {
            throw ValidationException::withMessages(['publish' => $e->getMessage()]);
        }

        return redirect()
            ->route('teacher.exams.index')
            ->with('status', "Examination \"{$exam->title}\" is now published.");
    }

    public function close(Request $request, Exam $exam): RedirectResponse
    {
        Gate::authorize('close', $exam);

        try {
            $this->builder->close($request->user(), $exam, $request->ip());
        } catch (InvalidExamStateException $e) {
            throw ValidationException::withMessages(['exam' => $e->getMessage()]);
        }

        return redirect()
            ->route('teacher.exams.index')
            ->with('status', "Examination \"{$exam->title}\" has been closed.");
    }

    public function archive(Request $request, Exam $exam): RedirectResponse
    {
        Gate::authorize('archive', $exam);

        try {
            $this->builder->archive($request->user(), $exam, $request->ip());
        } catch (InvalidExamStateException $e) {
            throw ValidationException::withMessages(['exam' => $e->getMessage()]);
        }

        return redirect()
            ->route('teacher.exams.index')
            ->with('status', "Examination \"{$exam->title}\" has been archived.");
    }

    /**
     * @return array<string, mixed>
     */
    private function builderResources(User $actor): array
    {
        $isAdmin = $actor->hasRole(UserRole::Admin);

        $subjects = Subject::query()->where('status', 'active')->orderBy('name')->get();
        $domains = Domain::query()->where('status', 'active')->orderBy('name')->get();
        $topics = Topic::query()->with('domain.subject')->where('status', 'active')->orderBy('name')->get();

        $bankQuestions = Question::query()
            ->with(['topic.domain.subject', 'currentVersion'])
            ->where('status', 'active')
            ->whereNotNull('current_version_id')
            ->when(! $isAdmin, fn ($q) => $q->where('created_by', $actor->id))
            ->orderByDesc('id')
            ->limit(250)
            ->get();

        $classes = AcademicClass::query()
            ->withCount('students')
            ->where('status', 'active')
            ->when(! $isAdmin, fn ($q) => $q->where('teacher_id', $actor->id))
            ->orderBy('name')
            ->get();

        $groups = StudentGroup::query()
            ->withCount('members')
            ->with('academicClass')
            ->when(! $isAdmin, function ($q) use ($actor): void {
                $q->where('created_by', $actor->id)
                    ->orWhereHas('academicClass', fn ($c) => $c->where('teacher_id', $actor->id));
            })
            ->orderBy('name')
            ->get();

        $students = User::query()
            ->where('role', UserRole::Student->value)
            ->where('status', AccountStatus::Active->value)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return [
            'subjects' => $subjects,
            'domains' => $domains,
            'topics' => $topics,
            'bankQuestions' => $bankQuestions,
            'classes' => $classes,
            'groups' => $groups,
            'students' => $students,
            'difficulties' => QuestionDifficulty::cases(),
            'questionTypes' => QuestionType::cases(),
            'selectionModes' => ExamSelectionMode::cases(),
            'releaseModes' => ExamReleaseMode::cases(),
        ];
    }
}
