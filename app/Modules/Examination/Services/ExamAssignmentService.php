<?php

namespace App\Modules\Examination\Services;

use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\StudentGroup;
use App\Modules\Auth\Domain\AccountStatus;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Examination\Domain\ExamStatus;
use App\Modules\Examination\Exceptions\InvalidExamStateException;
use App\Modules\Examination\Models\Exam;
use App\Modules\Examination\Models\ExamAssignment;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\Shared\Contracts\ServerClockInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Manages deduplicated examination assignments across classes, student groups, and individual students (FR-08).
 */
final class ExamAssignmentService
{
    public function __construct(
        private readonly AuditLoggerInterface $auditLogger,
        private readonly ServerClockInterface $clock,
    ) {}

    /**
     * @param  array<int, int|string>  $classIds
     * @param  array<int, int|string>  $groupIds
     * @param  array<int, int|string>  $studentIds
     *
     * @throws AuthorizationException|ValidationException|InvalidExamStateException
     */
    public function assignTargets(
        User $actor,
        Exam $exam,
        array $classIds,
        array $groupIds,
        array $studentIds,
        bool $sync = false,
        ?string $ip = null,
    ): int {
        if (in_array($exam->status, [ExamStatus::Closed, ExamStatus::Archived], true)) {
            throw new InvalidExamStateException('Cannot modify assignments for closed or archived examinations.');
        }

        $cleanClassIds = $this->normalizeIds($classIds);
        $cleanGroupIds = $this->normalizeIds($groupIds);
        $cleanStudentIds = $this->normalizeIds($studentIds);

        $this->guardAuthorizedTargets($actor, $cleanClassIds, $cleanGroupIds, $cleanStudentIds);

        DB::transaction(function () use ($actor, $exam, $cleanClassIds, $cleanGroupIds, $cleanStudentIds, $sync, $ip): void {
            $now = $this->clock->nowUtc()->format('Y-m-d H:i:s');

            if ($sync) {
                ExamAssignment::query()
                    ->where('exam_id', $exam->id)
                    ->whereNotNull('class_id')
                    ->when($cleanClassIds !== [], fn ($q) => $q->whereNotIn('class_id', $cleanClassIds))
                    ->delete();

                ExamAssignment::query()
                    ->where('exam_id', $exam->id)
                    ->whereNotNull('group_id')
                    ->when($cleanGroupIds !== [], fn ($q) => $q->whereNotIn('group_id', $cleanGroupIds))
                    ->delete();

                ExamAssignment::query()
                    ->where('exam_id', $exam->id)
                    ->whereNotNull('student_id')
                    ->when($cleanStudentIds !== [], fn ($q) => $q->whereNotIn('student_id', $cleanStudentIds))
                    ->delete();
            }

            foreach ($cleanClassIds as $classId) {
                ExamAssignment::query()->firstOrCreate(
                    ['exam_id' => $exam->id, 'class_id' => $classId],
                    ['assigned_by' => $actor->id, 'assigned_at' => $now],
                );
            }

            foreach ($cleanGroupIds as $groupId) {
                ExamAssignment::query()->firstOrCreate(
                    ['exam_id' => $exam->id, 'group_id' => $groupId],
                    ['assigned_by' => $actor->id, 'assigned_at' => $now],
                );
            }

            foreach ($cleanStudentIds as $studentId) {
                ExamAssignment::query()->firstOrCreate(
                    ['exam_id' => $exam->id, 'student_id' => $studentId],
                    ['assigned_by' => $actor->id, 'assigned_at' => $now],
                );
            }

            $this->auditLogger->log(
                $actor->id,
                'exam_assignments_updated',
                'exam',
                $exam->id,
                [
                    'mode' => $sync ? 'sync' : 'append',
                    'class_count' => count($cleanClassIds),
                    'group_count' => count($cleanGroupIds),
                    'student_count' => count($cleanStudentIds),
                    'unique_eligible_students' => $this->countEligibleStudents($exam),
                ],
                $ip,
            );
        });

        return $this->countEligibleStudents($exam);
    }

    public function removeAssignment(User $actor, Exam $exam, ExamAssignment $assignment, ?string $ip = null): void
    {
        if (in_array($exam->status, [ExamStatus::Closed, ExamStatus::Archived], true)) {
            throw new InvalidExamStateException('Cannot remove assignments from closed or archived examinations.');
        }

        if ($assignment->exam_id !== $exam->id) {
            throw new AuthorizationException('Assignment does not belong to this examination.');
        }

        DB::transaction(function () use ($actor, $exam, $assignment, $ip): void {
            $assignmentId = $assignment->id;
            $assignment->delete();

            $this->auditLogger->log(
                $actor->id,
                'exam_assignment_removed',
                'exam',
                $exam->id,
                ['assignment_id' => $assignmentId],
                $ip,
            );
        });
    }

    /**
     * Resolves all distinct active students reachable through direct, class, or group assignments (zero duplicates).
     *
     * @return Collection<int, User>
     */
    public function resolveEligibleStudents(Exam $exam): Collection
    {
        return $this->eligibleStudentsQuery($exam)
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }

    public function countEligibleStudents(Exam $exam): int
    {
        return $this->eligibleStudentsQuery($exam)->count();
    }

    /**
     * @return Builder<User>
     */
    public function eligibleStudentsQuery(Exam $exam): Builder
    {
        return User::query()
            ->where('role', UserRole::Student->value)
            ->where('status', AccountStatus::Active->value)
            ->where(function (Builder $query) use ($exam): void {
                $query->whereIn('users.id', function ($sub) use ($exam): void {
                    $sub->select('student_id')
                        ->from('exam_assignments')
                        ->where('exam_id', $exam->id)
                        ->whereNotNull('student_id');
                })
                    ->orWhereIn('users.id', function ($sub) use ($exam): void {
                        $sub->select('cs.student_id')
                            ->from('class_students as cs')
                            ->join('exam_assignments as ea', 'ea.class_id', '=', 'cs.class_id')
                            ->where('ea.exam_id', $exam->id)
                            ->whereNotNull('ea.class_id');
                    })
                    ->orWhereIn('users.id', function ($sub) use ($exam): void {
                        $sub->select('gm.student_id')
                            ->from('group_memberships as gm')
                            ->join('exam_assignments as ea', 'ea.group_id', '=', 'gm.group_id')
                            ->where('ea.exam_id', $exam->id)
                            ->whereNotNull('ea.group_id');
                    });
            });
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return array<int, int>
     */
    private function normalizeIds(array $ids): array
    {
        $filtered = array_filter(array_map('intval', $ids), fn (int $id) => $id > 0);

        return array_values(array_unique($filtered));
    }

    /**
     * @param  array<int, int>  $classIds
     * @param  array<int, int>  $groupIds
     * @param  array<int, int>  $studentIds
     *
     * @throws AuthorizationException|ValidationException
     */
    private function guardAuthorizedTargets(User $actor, array $classIds, array $groupIds, array $studentIds): void
    {
        $isAdmin = $actor->hasRole(UserRole::Admin);

        if ($classIds !== []) {
            $classes = AcademicClass::query()->whereIn('id', $classIds)->get();
            if ($classes->count() !== count($classIds)) {
                throw ValidationException::withMessages(['class_ids' => 'One or more selected classes do not exist.']);
            }

            if (! $isAdmin) {
                $unauthorized = $classes->first(fn (AcademicClass $c) => (int) $c->teacher_id !== $actor->id);
                if ($unauthorized !== null) {
                    throw new AuthorizationException('You may only assign examinations to classes you teach.');
                }
            }
        }

        if ($groupIds !== []) {
            $groups = StudentGroup::query()->with('academicClass')->whereIn('id', $groupIds)->get();
            if ($groups->count() !== count($groupIds)) {
                throw ValidationException::withMessages(['group_ids' => 'One or more selected student groups do not exist.']);
            }

            if (! $isAdmin) {
                $unauthorized = $groups->first(function (StudentGroup $g) use ($actor): bool {
                    $ownsGroup = (int) $g->created_by === $actor->id;
                    $teachesParentClass = $g->academicClass !== null && (int) $g->academicClass->teacher_id === $actor->id;

                    return ! $ownsGroup && ! $teachesParentClass;
                });

                if ($unauthorized !== null) {
                    throw new AuthorizationException('You may only assign examinations to groups linked to your classes.');
                }
            }
        }

        if ($studentIds !== []) {
            $validStudents = User::query()
                ->whereIn('id', $studentIds)
                ->where('role', UserRole::Student->value)
                ->where('status', AccountStatus::Active->value)
                ->count();

            if ($validStudents !== count($studentIds)) {
                throw ValidationException::withMessages(['student_ids' => 'All individually assigned users must be active student accounts.']);
            }
        }
    }
}
