<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Auth\Domain\AccountStatus;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Auth\Services\PasswordResetService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_without_public_registration(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Institution Sign In');
        $response->assertDontSee('Register');
        $response->assertDontSee('Sign up');
    }

    public function test_all_three_seeded_roles_route_to_their_respective_dashboards(): void
    {
        $this->seed(DatabaseSeeder::class);

        $cases = [
            ['admin@safeclick.local', 'SafeClick!Admin2025', '/admin/dashboard'],
            ['teacher@safeclick.local', 'SafeClick!Teacher2025', '/teacher/dashboard'],
            ['student@safeclick.local', 'SafeClick!Student2025', '/student/dashboard'],
        ];

        foreach ($cases as [$email, $password, $expectedPath]) {
            $oldSessionId = session()->getId();

            $response = $this->post('/login', [
                'email' => $email,
                'password' => $password,
            ]);

            $response->assertRedirect($expectedPath);
            $this->assertAuthenticated();
            $this->assertNotSame($oldSessionId, session()->getId());

            $this->get($expectedPath)->assertStatus(200);
            $this->post('/logout')->assertRedirect('/login');
            $this->assertGuest();
        }
    }

    public function test_inactive_user_cannot_login_and_mid_session_deactivation_blocks_access(): void
    {
        $inactive = User::factory()->student()->inactive()->create([
            'password' => Hash::make('Secret!123'),
        ]);

        $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'Secret!123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $inactive->id,
            'action' => 'login_blocked_inactive',
        ]);

        // Simulate active user deactivated mid-session
        $student = User::factory()->student()->create();
        $this->actingAs($student)->get('/student/dashboard')->assertStatus(200);

        $student->forceFill(['status' => AccountStatus::Inactive])->save();

        $this->actingAs($student)->get('/student/dashboard')->assertStatus(403);
        $this->assertGuest();
    }

    public function test_login_rate_limiting_blocks_after_five_failures(): void
    {
        $user = User::factory()->student()->create([
            'password' => Hash::make('Correct!123'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'WrongPassword',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Correct!123',
        ])->assertStatus(429);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'login_failed_lockout',
        ]);
    }

    public function test_password_reset_workflow_succeeds_and_prevents_enumeration(): void
    {
        $user = User::factory()->teacher()->create([
            'password' => Hash::make('OldPass!123'),
        ]);

        $this->post('/forgot-password', ['email' => 'missing@safeclick.local'])
            ->assertSessionHas('status', 'If an active account exists for this email, a reset link has been sent.');

        $token = app(PasswordResetService::class)->requestReset($user->email, '127.0.0.1');
        $this->assertNotNull($token);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewStrong!123',
            'password_confirmation' => 'NewStrong!123',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('NewStrong!123', $user->fresh()->password));

        // Token cannot be reused
        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'AnotherPass!123',
            'password_confirmation' => 'AnotherPass!123',
        ])->assertSessionHasErrors('email');
    }

    public function test_profile_update_cannot_escalate_role(): void
    {
        $student = User::factory()->student()->create([
            'password' => Hash::make('Current!123'),
        ]);

        $this->actingAs($student)->put('/profile', [
            'name' => 'Updated Student Name',
            'role' => 'admin',
            'status' => 'inactive',
        ])->assertRedirect();

        $fresh = $student->fresh();
        $this->assertSame('Updated Student Name', $fresh->name);
        $this->assertSame(UserRole::Student, $fresh->role);
        $this->assertSame(AccountStatus::Active, $fresh->status);

        $this->actingAs($student)->put('/profile/password', [
            'current_password' => 'Current!123',
            'password' => 'UpdatedPass!456',
            'password_confirmation' => 'UpdatedPass!456',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('UpdatedPass!456', $student->fresh()->password));
    }
}
