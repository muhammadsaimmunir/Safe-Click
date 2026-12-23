<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\Domain;
use App\Modules\Academic\Models\StudentGroup;
use App\Modules\Academic\Models\Subject;
use App\Modules\Auth\Domain\AccountStatus;
use App\Modules\Auth\Domain\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationAndAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admins_receive_403_across_admin_routes(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();

        $adminGetRoutes = [
            '/admin/dashboard',
            '/admin/users',
            '/admin/roles',
            '/admin/subjects',
            '/admin/academic',
            '/admin/classes',
            '/admin/exams',
            '/admin/reports',
            '/admin/audit-logs',
            '/admin/settings',
        ];

        foreach ($adminGetRoutes as $uri) {
            $this->actingAs($teacher)->get($uri)->assertStatus(403);
            $this->actingAs($student)->get($uri)->assertStatus(403);
        }

        $this->actingAs($student)->get('/teacher/dashboard')->assertStatus(403);
        $this->actingAs($teacher)->get('/student/dashboard')->assertStatus(403);
    }

    public function test_admin_can_manage_users_and_final_active_admin_is_protected(): void
    {
        $soleAdmin = User::factory()->admin()->create();

        // Sole active admin cannot be deactivated
        $this->actingAs($soleAdmin)
            ->patch("/admin/users/{$soleAdmin->id}/toggle-status")
            ->assertStatus(403);

        // Sole active admin cannot be demoted via update
        $this->actingAs($soleAdmin)
            ->put("/admin/users/{$soleAdmin->id}", [
                'name' => $soleAdmin->name,
                'email' => $soleAdmin->email,
                'role' => 'teacher',
                'status' => 'active',
            ])->assertSessionHasErrors('status');

        $this->assertSame(UserRole::Admin, $soleAdmin->fresh()->role);
        $this->assertTrue($soleAdmin->fresh()->isActive());

        // Admin creates a teacher and second admin
        $this->actingAs($soleAdmin)->post('/admin/users', [
            'name' => '=FormulaName',
            'email' => 'newteacher@safeclick.local',
            'role' => 'teacher',
            'status' => 'active',
            'password' => 'Teacher!123',
        ])->assertRedirect('/admin/users');

        $created = User::query()->where('email', 'newteacher@safeclick.local')->firstOrFail();
        $this->assertSame(UserRole::Teacher, $created->role);

        // Toggle deactivate/activate works on non-sole-admin
        $this->actingAs($soleAdmin)->patch("/admin/users/{$created->id}/toggle-status")->assertRedirect('/admin/users');
        $this->assertSame(AccountStatus::Inactive, $created->fresh()->status);

        // Formula injection neutralization check on CSV export
        $csvResponse = $this->actingAs($soleAdmin)->get('/admin/reports/export.csv');
        $csvResponse->assertStatus(200);
        $content = $csvResponse->streamedContent();
        $this->assertStringContainsString("'=FormulaName", $content);
    }

    public function test_admin_can_manage_academic_structure_classes_and_groups(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($admin)->post('/admin/subjects', [
            'code' => 'MATH-101',
            'name' => 'Discrete Mathematics',
            'status' => 'active',
        ])->assertRedirect();

        $subject = Subject::query()->where('name', 'Discrete Mathematics')->firstOrFail();

        $this->actingAs($admin)->post('/admin/domains', [
            'subject_id' => $subject->id,
            'name' => 'Graph Theory',
        ])->assertRedirect();

        $domain = Domain::query()->where('name', 'Graph Theory')->firstOrFail();

        $this->actingAs($admin)->post('/admin/topics', [
            'domain_id' => $domain->id,
            'name' => 'Spanning Trees',
        ])->assertRedirect();

        $this->assertDatabaseHas('topics', ['domain_id' => $domain->id, 'name' => 'Spanning Trees']);

        // Reject assigning a student as class teacher
        $this->actingAs($admin)->post('/admin/classes', [
            'name' => 'Math Cohort A',
            'teacher_id' => $student->id,
        ])->assertSessionHasErrors('teacher_id');

        // Create class with valid teacher & enroll student
        $this->actingAs($admin)->post('/admin/classes', [
            'name' => 'Math Cohort A',
            'teacher_id' => $teacher->id,
        ])->assertRedirect();

        $class = AcademicClass::query()->where('name', 'Math Cohort A')->firstOrFail();

        $this->actingAs($admin)->post("/admin/classes/{$class->id}/enroll", [
            'student_ids' => [$student->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('class_students', ['class_id' => $class->id, 'student_id' => $student->id]);

        // Create group & add member
        $this->actingAs($admin)->post('/admin/groups', [
            'name' => 'Honor Track',
            'class_id' => $class->id,
        ])->assertRedirect();

        $group = StudentGroup::query()->where('name', 'Honor Track')->firstOrFail();

        $this->actingAs($admin)->post("/admin/groups/{$group->id}/members", [
            'student_ids' => [$student->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('group_memberships', ['group_id' => $group->id, 'student_id' => $student->id]);
    }

    public function test_admin_can_update_settings_and_view_audit_logs_and_exams(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put('/admin/settings', [
            'institution_name' => 'SafeClick University',
            'display_timezone' => 'Asia/Karachi',
            'academic_term' => 'Spring 2026',
            'default_pass_threshold_percent' => 55,
            'default_attempt_limit' => 2,
            'default_release_mode' => 'manual',
            'secure_mode_default' => '1',
            'interruption_flag_threshold' => 4,
            'activity_log_retention_days' => 180,
            'audit_log_retention_days' => 365,
        ])->assertRedirect();

        $this->assertDatabaseHas('system_settings', ['setting_key' => 'institution_name', 'setting_value' => 'SafeClick University']);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'system_settings_updated']);

        $this->actingAs($admin)->get('/admin/audit-logs')->assertStatus(200)->assertSee('system_settings_updated');
        $this->actingAs($admin)->get('/admin/exams')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/reports')->assertStatus(200);
    }
}
