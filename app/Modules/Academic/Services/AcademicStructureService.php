<?php

namespace App\Modules\Academic\Services;

use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\Domain;
use App\Modules\Academic\Models\StudentGroup;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\Topic;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use Illuminate\Validation\ValidationException;

/**
 * Manages subjects, domains, topics, classes, groups, and student/teacher assignments (FR-04).
 */
final class AcademicStructureService
{
    public function __construct(
        private readonly AuditLoggerInterface $auditLogger,
    ) {}

    public function createSubject(User $actor, array $data, ?string $ip = null): Subject
    {
        $subject = Subject::create([
            'code' => filled($data['code'] ?? null) ? strtoupper(trim($data['code'])) : null,
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? 'active',
        ]);

        $this->auditLogger->log($actor->id, 'subject_created', 'subject', $subject->id, ['name' => $subject->name], $ip);

        return $subject;
    }

    public function updateSubject(User $actor, Subject $subject, array $data, ?string $ip = null): Subject
    {
        $subject->update([
            'code' => filled($data['code'] ?? null) ? strtoupper(trim($data['code'])) : null,
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? $subject->status,
        ]);

        $this->auditLogger->log($actor->id, 'subject_updated', 'subject', $subject->id, ['name' => $subject->name], $ip);

        return $subject;
    }

    public function toggleSubjectStatus(User $actor, Subject $subject, ?string $ip = null): Subject
    {
        $next = $subject->status === 'active' ? 'archived' : 'active';
        $subject->update(['status' => $next]);
        $this->auditLogger->log($actor->id, 'subject_status_changed', 'subject', $subject->id, ['status' => $next], $ip);

        return $subject;
    }

    public function createDomain(User $actor, array $data, ?string $ip = null): Domain
    {
        $domain = Domain::create([
            'subject_id' => (int) $data['subject_id'],
            'name' => trim($data['name']),
            'status' => $data['status'] ?? 'active',
        ]);

        $this->auditLogger->log($actor->id, 'domain_created', 'domain', $domain->id, ['name' => $domain->name], $ip);

        return $domain;
    }

    public function createTopic(User $actor, array $data, ?string $ip = null): Topic
    {
        $topic = Topic::create([
            'domain_id' => (int) $data['domain_id'],
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? 'active',
        ]);

        $this->auditLogger->log($actor->id, 'topic_created', 'topic', $topic->id, ['name' => $topic->name], $ip);

        return $topic;
    }

    public function toggleTopicStatus(User $actor, Topic $topic, ?string $ip = null): Topic
    {
        $next = $topic->status === 'active' ? 'archived' : 'active';
        $topic->update(['status' => $next]);
        $this->auditLogger->log($actor->id, 'topic_status_changed', 'topic', $topic->id, ['status' => $next], $ip);

        return $topic;
    }

    public function createClass(User $actor, array $data, ?string $ip = null): AcademicClass
    {
        $teacherId = $this->validateTeacherId($data['teacher_id'] ?? null);

        $class = AcademicClass::create([
            'name' => trim($data['name']),
            'teacher_id' => $teacherId,
            'status' => $data['status'] ?? 'active',
        ]);

        $this->auditLogger->log($actor->id, 'class_created', 'class', $class->id, ['name' => $class->name], $ip);

        return $class;
    }

    public function updateClassTeacher(User $actor, AcademicClass $class, ?int $teacherId, ?string $ip = null): AcademicClass
    {
        $validatedTeacherId = $this->validateTeacherId($teacherId);
        $class->update(['teacher_id' => $validatedTeacherId]);
        $this->auditLogger->log($actor->id, 'class_teacher_assigned', 'class', $class->id, ['teacher_id' => $validatedTeacherId], $ip);

        return $class;
    }

    public function enrollStudents(User $actor, AcademicClass $class, array $studentIds, ?string $ip = null): void
    {
        $validIds = User::query()
            ->whereIn('id', $studentIds)
            ->where('role', UserRole::Student->value)
            ->pluck('id')
            ->all();

        if ($validIds === []) {
            throw ValidationException::withMessages([
                'student_ids' => ['Select at least one valid student account to enroll.'],
            ]);
        }

        $class->students()->syncWithoutDetaching($validIds);
        $this->auditLogger->log($actor->id, 'students_enrolled', 'class', $class->id, ['count' => count($validIds)], $ip);
    }

    public function removeStudentFromClass(User $actor, AcademicClass $class, User $student, ?string $ip = null): void
    {
        $class->students()->detach($student->id);
        $this->auditLogger->log($actor->id, 'student_removed_from_class', 'class', $class->id, ['student_id' => $student->id], $ip);
    }

    public function createGroup(User $actor, array $data, ?string $ip = null): StudentGroup
    {
        $group = StudentGroup::create([
            'name' => trim($data['name']),
            'class_id' => filled($data['class_id'] ?? null) ? (int) $data['class_id'] : null,
            'created_by' => $actor->id,
        ]);

        $this->auditLogger->log($actor->id, 'group_created', 'student_group', $group->id, ['name' => $group->name], $ip);

        return $group;
    }

    public function addMembersToGroup(User $actor, StudentGroup $group, array $studentIds, ?string $ip = null): void
    {
        $validIds = User::query()
            ->whereIn('id', $studentIds)
            ->where('role', UserRole::Student->value)
            ->pluck('id')
            ->all();

        if ($validIds === []) {
            throw ValidationException::withMessages([
                'student_ids' => ['Select at least one valid student account.'],
            ]);
        }

        $group->members()->syncWithoutDetaching($validIds);
        $this->auditLogger->log($actor->id, 'group_members_added', 'student_group', $group->id, ['count' => count($validIds)], $ip);
    }

    public function removeMemberFromGroup(User $actor, StudentGroup $group, User $student, ?string $ip = null): void
    {
        $group->members()->detach($student->id);
        $this->auditLogger->log($actor->id, 'group_member_removed', 'student_group', $group->id, ['student_id' => $student->id], $ip);
    }

    private function validateTeacherId(mixed $teacherId): ?int
    {
        if ($teacherId === null || $teacherId === '') {
            return null;
        }

        $teacher = User::query()->find((int) $teacherId);
        if ($teacher === null || ! $teacher->hasRole(UserRole::Teacher)) {
            throw ValidationException::withMessages([
                'teacher_id' => ['Assigned instructor must have the Teacher role.'],
            ]);
        }

        return $teacher->id;
    }
}
