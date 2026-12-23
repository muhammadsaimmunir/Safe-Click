<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\Domain;
use App\Modules\Academic\Models\StudentGroup;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\Topic;
use App\Modules\Auth\Domain\AccountStatus;
use App\Modules\Auth\Domain\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Local development-only sample accounts and academic structure.
 * Guarded strictly against production execution.
 */
class DevelopmentSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@safeclick.local'],
            [
                'name' => 'Dr. Tariq Mahmood',
                'password' => Hash::make('SafeClick!Admin2025'),
                'role' => UserRole::Admin,
                'status' => AccountStatus::Active,
                'email_verified_at' => now(),
            ]
        );

        $teacher = User::query()->firstOrCreate(
            ['email' => 'teacher@safeclick.local'],
            [
                'name' => 'Dr. Elena Rostova',
                'password' => Hash::make('SafeClick!Teacher2025'),
                'role' => UserRole::Teacher,
                'status' => AccountStatus::Active,
                'email_verified_at' => now(),
            ]
        );

        $student = User::query()->firstOrCreate(
            ['email' => 'student@safeclick.local'],
            [
                'name' => 'Sofia Martinez',
                'password' => Hash::make('SafeClick!Student2025'),
                'role' => UserRole::Student,
                'status' => AccountStatus::Active,
                'email_verified_at' => now(),
            ]
        );

        $subject = Subject::query()->firstOrCreate(
            ['name' => 'Computer Science'],
            ['code' => 'CS-101', 'description' => 'Core undergraduate computing subjects', 'status' => 'active']
        );

        $programming = Domain::query()->firstOrCreate(
            ['subject_id' => $subject->id, 'name' => 'Programming'],
            ['status' => 'active']
        );

        $databases = Domain::query()->firstOrCreate(
            ['subject_id' => $subject->id, 'name' => 'Databases'],
            ['status' => 'active']
        );

        Topic::query()->firstOrCreate(
            ['domain_id' => $programming->id, 'name' => 'PHP Basics'],
            ['description' => 'Syntax, types, and OOP fundamentals', 'status' => 'active']
        );

        Topic::query()->firstOrCreate(
            ['domain_id' => $databases->id, 'name' => 'SQL Joins & Indexing'],
            ['description' => 'Relational query execution and indexing', 'status' => 'active']
        );

        $class = AcademicClass::query()->firstOrCreate(
            ['name' => 'BSCS Fall 2025 - Section A'],
            ['teacher_id' => $teacher->id, 'status' => 'active']
        );

        $class->students()->syncWithoutDetaching([$student->id]);

        $group = StudentGroup::query()->firstOrCreate(
            ['name' => 'Lab Group A', 'class_id' => $class->id],
            ['created_by' => $admin->id]
        );

        $group->members()->syncWithoutDetaching([$student->id]);
    }
}
