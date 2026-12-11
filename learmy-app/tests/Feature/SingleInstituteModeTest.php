<?php

namespace Tests\Feature;

use App\Models\Institute;
use Database\Seeders\RhythmPatternSeeder;
use Database\Seeders\SongSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SingleInstituteModeTest extends TestCase
{
    use RefreshDatabase;

    private Institute $institute;

    protected function setUp(): void
    {
        parent::setUp();
        config(['learmy.single_institute' => true]);
        $this->seed([RhythmPatternSeeder::class, SongSeeder::class]);

        $this->institute = Institute::create([
            'name' => 'Sur Academy',
            'slug' => 'sur-academy',
            'tagline' => 'Music for everyone',
            'primary_color' => '#ff5500',
            'phone' => '+91 99999 00000',
        ]);
    }

    public function test_homepage_is_the_institute_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Sur Academy')
            ->assertSee('Book Free Demo Class')
            ->assertSee('Ode to Joy'); // trending song preview

        // Studio app still available at /studio
        $this->get('/studio')->assertOk()->assertSee('id="app"', false);
    }

    public function test_public_lead_auto_assigns_to_primary_institute(): void
    {
        $this->postJson('/api/leads', [
            'name' => 'Homepage Visitor',
            'email' => 'visitor@example.com',
            'instrument' => 'Guitar',
            'source' => 'institute-homepage',
        ])->assertCreated()
            ->assertJsonPath('lead.institute_id', $this->institute->id)
            ->assertJsonPath('lead.status', 'new');
    }

    public function test_institute_registration_is_blocked_in_single_mode(): void
    {
        $this->get('/institute/register')->assertRedirect('/institute/login');

        $this->post('/institute/register', [
            'institute_name' => 'Blocked Academy',
            'name' => 'Owner',
            'email' => 'blocked@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/institute/login');

        $this->assertDatabaseMissing('institutes', ['slug' => 'blocked-academy']);
        $this->assertGuest();
    }

    public function test_student_registration_forces_primary_institute(): void
    {
        $other = Institute::create(['name' => 'Other Academy', 'slug' => 'other-academy']);

        $this->post('/account/register/student', [
            'name' => 'Single Mode Student',
            'email' => 'single-student@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'institute_id' => $other->id, // must be overridden to primary
        ])->assertRedirect(route('account.student'));

        $this->assertDatabaseHas('users', [
            'email' => 'single-student@example.com',
            'institute_id' => $this->institute->id,
            'role' => 'student',
        ]);
    }

    public function test_public_institute_api_returns_branding(): void
    {
        $this->getJson('/api/institute')
            ->assertOk()
            ->assertJsonPath('single_mode', true)
            ->assertJsonPath('institute.name', 'Sur Academy')
            ->assertJsonPath('institute.primary_color', '#ff5500');
    }

    public function test_saas_mode_restores_multi_institute_behaviour(): void
    {
        config(['learmy.single_institute' => false]);

        // Homepage falls back to the Studio app
        $this->get('/')->assertOk()->assertSee('id="app"', false);

        // Leads are unassigned again (dashboard claim flow)
        $this->postJson('/api/leads', [
            'name' => 'SaaS Visitor',
            'email' => 'saas@example.com',
        ])->assertCreated()
            ->assertJsonPath('lead.institute_id', null);
    }
}
