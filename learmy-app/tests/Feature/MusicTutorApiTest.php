<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MusicTutorApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_feedback_returns_structured_coaching_without_gemini_key(): void
    {
        $response = $this->postJson('/api/ai-feedback', [
            'lesson' => 'C Major Scale',
            'instrument' => 'Piano',
            'accuracy' => 92,
            'rhythm_score' => 88,
            'correct_notes' => 7,
            'total_notes' => 8,
            'time_signature' => '4/4',
            'bpm' => 112,
        ]);

        $response->assertOk()
            ->assertJsonPath('source', 'coach-engine')
            ->assertJsonPath('grade', 'A+')
            ->assertJsonPath('accuracy', 92)
            ->assertJsonStructure(['headline', 'strengths', 'focus_areas', 'tips', 'next_practice']);
    }

    public function test_ai_feedback_validates_scores(): void
    {
        $this->postJson('/api/ai-feedback', [
            'lesson' => 'C Major Scale',
            'accuracy' => 140,
            'rhythm_score' => -5,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['accuracy', 'rhythm_score']);
    }

    public function test_lead_is_saved_to_database(): void
    {
        $response = $this->postJson('/api/leads', [
            'name' => 'Asha Verma',
            'email' => 'asha@example.com',
            'instrument' => 'Piano',
            'lesson' => 'Indian Sargam · Sa-Re-Ga-Ma',
            'preferred_time' => 'Weekday evening',
            'source' => 'ai-report-card',
        ]);

        $response->assertCreated()
            ->assertJsonPath('lead.name', 'Asha Verma')
            ->assertJsonPath('lead.instrument', 'Piano');

        $this->assertDatabaseHas('demo_leads', [
            'name' => 'Asha Verma',
            'email' => 'asha@example.com',
            'instrument' => 'Piano',
        ]);
    }

    public function test_lead_requires_a_contact_channel(): void
    {
        $this->postJson('/api/leads', ['name' => 'No Contact'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'phone']);
    }

    public function test_studio_and_root_routes_render(): void
    {
        $this->get('/studio')->assertOk()->assertSee('id="app"', false);
        $this->get('/')->assertOk()->assertSee('id="app"', false);
    }
}
