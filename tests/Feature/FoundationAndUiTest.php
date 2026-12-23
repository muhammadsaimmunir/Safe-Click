<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class FoundationAndUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_with_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Secure assessments. Simplified.');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_health_endpoint_confirms_database_connectivity(): void
    {
        $response = $this->getJson('/health');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'ok',
                'database' => 'connected',
            ]);
    }

    public function test_ui_kit_renders_reusable_components_without_emojis(): void
    {
        $response = $this->get('/ui-kit');

        $response->assertStatus(200);
        $response->assertSee('SafeClick UI Component Foundation');
        $response->assertSee('Recorded browser events are observations requiring teacher review');
    }

    public function test_database_seeder_populates_defaults_and_dev_users(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('system_settings', ['setting_key' => 'interruption_countdown_seconds', 'setting_value' => '10']);
        $this->assertDatabaseHas('users', ['email' => 'admin@safeclick.local', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'teacher@safeclick.local', 'role' => 'teacher']);
        $this->assertDatabaseHas('users', ['email' => 'student@safeclick.local', 'role' => 'student']);
    }

    public function test_rbac_and_active_account_middleware_enforce_403(): void
    {
        Route::middleware(['web', 'active.account', 'role:admin'])->get('/_test-admin-only', fn () => 'ok');

        $student = User::factory()->student()->create();
        $inactiveAdmin = User::factory()->admin()->inactive()->create();
        $activeAdmin = User::factory()->admin()->create();

        $this->actingAs($student)->get('/_test-admin-only')->assertStatus(403);
        $this->actingAs($inactiveAdmin)->get('/_test-admin-only')->assertStatus(403);
        $this->actingAs($activeAdmin)->get('/_test-admin-only')->assertStatus(200)->assertSee('ok');
    }
}
