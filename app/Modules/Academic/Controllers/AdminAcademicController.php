<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\Domain;
use App\Modules\Academic\Models\StudentGroup;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\Topic;
use App\Modules\Academic\Services\AcademicStructureService;
use App\Modules\Auth\Domain\AccountStatus;
use App\Modules\Auth\Domain\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Thin Admin controller managing Subjects, Domains, Topics, Classes, and Groups (FR-04).
 */
final class AdminAcademicController extends Controller
{
    public function __construct(
        private readonly AcademicStructureService $academicService,
    ) {}

    public function subjects(Request $request): View
    {
        $subjects = Subject::query()
            ->withCount(['domains', 'topics'])
            ->when(filled($request->query('search')), function ($q) use ($request): void {
                $term = '%'.trim((string) $request->query('search')).'%';
                $q->where('name', 'like', $term)->orWhere('code', 'like', $term);
            })
            ->when(filled($request->query('status')), fn ($q) => $q->where('status', $request->query('status')))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.subjects', [
            'subjects' => $subjects,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function storeSubject(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:32', 'unique:subjects,code'],
            'name' => ['required', 'string', 'min:2', 'max:120', 'unique:subjects,name'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'in:active,archived'],
        ]);

        $this->academicService->createSubject($request->user(), $data, $request->ip());

        return back()->with('status', 'Subject created.');
    }

    public function updateSubject(Request $request, Subject $subject): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:32', Rule::unique('subjects', 'code')->ignore($subject->id)],
            'name' => ['required', 'string', 'min:2', 'max:120', Rule::unique('subjects', 'name')->ignore($subject->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'in:active,archived'],
        ]);

        $this->academicService->updateSubject($request->user(), $subject, $data, $request->ip());

        return back()->with('status', 'Subject updated.');
    }

    public function toggleSubject(Request $request, Subject $subject): RedirectResponse
    {
        $this->academicService->toggleSubjectStatus($request->user(), $subject, $request->ip());

        return back()->with('status', 'Subject status updated.');
    }

    public function domainsAndTopics(Request $request): View
    {
        $subjects = Subject::query()->with('domains')->orderBy('name')->get();
        $topics = Topic::query()
            ->with(['domain.subject'])
            ->when(filled($request->query('subject_id')), function ($q) use ($request): void {
                $q->whereHas('domain', fn ($d) => $d->where('subject_id', $request->query('subject_id')));
            })
            ->when(filled($request->query('domain_id')), fn ($q) => $q->where('domain_id', $request->query('domain_id')))
            ->when(filled($request->query('search')), fn ($q) => $q->where('name', 'like', '%'.trim((string) $request->query('search')).'%'))
            ->when(filled($request->query('status')), fn ($q) => $q->where('status', $request->query('status')))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $allDomains = Domain::query()->with('subject')->orderBy('name')->get();

        return view('admin.academic', [
            'subjects' => $subjects,
            'domains' => $allDomains,
            'topics' => $topics,
            'filters' => $request->only(['subject_id', 'domain_id', 'search', 'status']),
        ]);
    }

    public function storeDomain(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject_id' => ['required', 'exists:subjects,id'],
            'name' => [
                'required', 'string', 'min:2', 'max:120',
                Rule::unique('domains', 'name')->where('subject_id', $request->input('subject_id')),
            ],
        ]);

        $this->academicService->createDomain($request->user(), $data, $request->ip());

        return back()->with('status', 'Domain created.');
    }

    public function storeTopic(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'domain_id' => ['required', 'exists:domains,id'],
            'name' => [
                'required', 'string', 'min:2', 'max:150',
                Rule::unique('topics', 'name')->where('domain_id', $request->input('domain_id')),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->academicService->createTopic($request->user(), $data, $request->ip());

        return back()->with('status', 'Topic created.');
    }

    public function toggleTopic(Request $request, Topic $topic): RedirectResponse
    {
        $this->academicService->toggleTopicStatus($request->user(), $topic, $request->ip());

        return back()->with('status', 'Topic status updated.');
    }

    public function classesAndGroups(Request $request): View
    {
        $classes = AcademicClass::query()
            ->with('teacher')
            ->withCount(['students', 'groups'])
            ->when(filled($request->query('search')), fn ($q) => $q->where('name', 'like', '%'.trim((string) $request->query('search')).'%'))
            ->orderBy('name')
            ->get();

        $selectedClassId = $request->query('class_id', $classes->first()?->id);
        $selectedClass = $selectedClassId
            ? AcademicClass::query()->with(['teacher', 'students', 'groups.members'])->find($selectedClassId)
            : null;

        $teachers = User::query()
            ->where('role', UserRole::Teacher->value)
            ->where('status', AccountStatus::Active->value)
            ->orderBy('name')
            ->get();

        $students = User::query()
            ->where('role', UserRole::Student->value)
            ->where('status', AccountStatus::Active->value)
            ->orderBy('name')
            ->get();

        $groups = StudentGroup::query()->with(['academicClass', 'members'])->orderBy('name')->get();

        return view('admin.classes', [
            'classes' => $classes,
            'selectedClass' => $selectedClass,
            'teachers' => $teachers,
            'students' => $students,
            'groups' => $groups,
            'filters' => $request->only(['search', 'class_id']),
        ]);
    }

    public function storeClass(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120', 'unique:classes,name'],
            'teacher_id' => ['nullable', 'exists:users,id'],
        ]);

        $created = $this->academicService->createClass($request->user(), $data, $request->ip());

        return redirect()->route('admin.classes.index', ['class_id' => $created->id])
            ->with('status', 'Class created.');
    }

    public function assignTeacher(Request $request, AcademicClass $academicClass): RedirectResponse
    {
        $data = $request->validate([
            'teacher_id' => ['nullable', 'exists:users,id'],
        ]);

        $this->academicService->updateClassTeacher(
            $request->user(),
            $academicClass,
            filled($data['teacher_id'] ?? null) ? (int) $data['teacher_id'] : null,
            $request->ip()
        );

        return back()->with('status', 'Class instructor updated.');
    }

    public function enrollStudents(Request $request, AcademicClass $academicClass): RedirectResponse
    {
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $this->academicService->enrollStudents($request->user(), $academicClass, $data['student_ids'], $request->ip());

        return back()->with('status', 'Students enrolled into class.');
    }

    public function removeStudent(Request $request, AcademicClass $academicClass, User $student): RedirectResponse
    {
        $this->academicService->removeStudentFromClass($request->user(), $academicClass, $student, $request->ip());

        return back()->with('status', 'Student removed from class.');
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'class_id' => ['nullable', 'exists:classes,id'],
        ]);

        $this->academicService->createGroup($request->user(), $data, $request->ip());

        return back()->with('status', 'Student group created.');
    }

    public function addGroupMembers(Request $request, StudentGroup $group): RedirectResponse
    {
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $this->academicService->addMembersToGroup($request->user(), $group, $data['student_ids'], $request->ip());

        return back()->with('status', 'Group members updated.');
    }

    public function removeGroupMember(Request $request, StudentGroup $group, User $student): RedirectResponse
    {
        $this->academicService->removeMemberFromGroup($request->user(), $group, $student, $request->ip());

        return back()->with('status', 'Student removed from group.');
    }
}
