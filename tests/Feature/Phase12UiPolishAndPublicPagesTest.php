<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase12UiPolishAndPublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_help_and_legal_pages_render_stitch_content_without_dev_placeholders(): void
    {
        $landing = $this->get('/');
        $landing->assertStatus(200)
            ->assertSee('Secure assessments. Simplified.')
            ->assertSee('Built for academic assessment integrity')
            ->assertSee('How SafeClick works')
            ->assertSee('Transparent Security Scope')
            ->assertSee('Frequently Asked Questions')
            ->assertDontSee('Environment Baseline')
            ->assertDontSee('Platform Foundation Ready');

        $this->get('/help/technical-requirements')
            ->assertStatus(200)
            ->assertSee('Technical Requirements & Troubleshooting')
            ->assertSee('Fullscreen API')
            ->assertSee('Pre-Exam Readiness Checklist');

        $this->get('/privacy')
            ->assertStatus(200)
            ->assertSee('Privacy & Data Protection Policy')
            ->assertSee('No Invasive Biometric Capture');

        $this->get('/terms')
            ->assertStatus(200)
            ->assertSee('Terms & Institutional Acceptable Use')
            ->assertSee('Authorized Institutional Access');
    }

    public function test_student_sidebar_exposes_help_requirements_link(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get('/student/dashboard')
            ->assertStatus(200)
            ->assertSee('Help &amp; Requirements', false)
            ->assertSee('/help/technical-requirements', false);
    }

    public function test_authenticated_error_page_offers_role_dashboard_return_button(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get('/admin/dashboard')
            ->assertStatus(403)
            ->assertSee('Return to Dashboard')
            ->assertSee('/student/dashboard', false);
    }

    public function test_public_help_and_builder_views_do_not_double_escape_card_titles_or_contain_emojis(): void
    {
        $teacher = User::factory()->teacher()->create();

        $responses = [
            $this->get('/'),
            $this->get('/help/technical-requirements'),
            $this->actingAs($teacher)->get('/teacher/exams/create'),
        ];

        foreach ($responses as $response) {
            $response->assertStatus(200);
            $html = $response->getContent();
            $this->assertDoesNotMatchRegularExpression('/<h2[^>]*>[^<]*&amp;amp;/', $html);
            $this->assertDoesNotMatchRegularExpression('/[\x{1F300}-\x{1FAFF}]/u', $html);
        }
    }
}
