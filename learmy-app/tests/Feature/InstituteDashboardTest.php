<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\DemoLead;
use App\Models\Institute;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InstituteDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Institute $institute;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institute = Institute::create([
            'name' => 'Test Music Academy',
            'slug' => 'test-music-academy',
            'plan' => 'starter',
        ]);

        $this->admin = User::create([
            'name' => 'Academy Admin',
            'email' => 'admin@academy.test',
            'password' => Hash::make('password123'),
            'institute_id' => $this->institute->id,
            'role' => 'institute_admin',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/institute/dashboard')->assertRedirect('/institute/login');
    }

    public function test_institute_registration_creates_admin_and_redirects_to_dashboard(): void
    {
        config(['learmy.single_institute' => false]); // SaaS mode behaviour

        $this->post('/institute/register', [
            'institute_name' => 'New Sur Academy',
            'name' => 'Owner One',
            'email' => 'owner@newsur.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('institute.dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('institutes', ['slug' => 'new-sur-academy']);
        $this->assertDatabaseHas('users', ['email' => 'owner@newsur.test', 'role' => 'institute_admin']);

        $this->get('/institute/dashboard')->assertOk()->assertSee('New Sur Academy');
    }

    public function test_login_with_valid_institute_credentials(): void
    {
        $this->post('/institute/login', [
            'email' => 'admin@academy.test',
            'password' => 'password123',
        ])->assertRedirect(route('institute.dashboard'));

        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_batch_student_homework_flow(): void
    {
        // Batch
        $this->actingAs($this->admin)
            ->post(route('institute.batches.store'), [
                'name' => 'Morning Piano',
                'teacher_name' => 'Ms Rao',
                'capacity' => 10,
            ])->assertRedirect(route('institute.batches'));

        $batch = Batch::firstOrFail();
        $this->assertDatabaseHas('batches', ['name' => 'Morning Piano', 'institute_id' => $this->institute->id]);

        // Student in batch
        $this->actingAs($this->admin)
            ->post(route('institute.students.store'), [
                'name' => 'Test Student',
                'batch_id' => $batch->id,
                'instrument' => 'Piano',
                'parent_name' => 'Test Parent',
                'parent_phone' => '+91 12345',
                'practice_token' => 'student-token-1',
            ])->assertRedirect(route('institute.students'));

        $student = Student::firstOrFail();

        // Homework + toggle complete
        $this->actingAs($this->admin)
            ->post(route('institute.homework.store'), [
                'student_id' => $student->id,
                'title' => 'Ode first 8 notes',
            ])->assertRedirect(route('institute.homework'));

        $this->assertDatabaseHas('homework_assignments', ['student_id' => $student->id, 'status' => 'assigned']);

        $homeworkId = \App\Models\HomeworkAssignment::value('id');
        $this->actingAs($this->admin)
            ->patch(route('institute.homework.toggle', $homeworkId))
            ->assertRedirect();

        $this->assertDatabaseHas('homework_assignments', ['id' => $homeworkId, 'status' => 'completed']);

        // Report page renders for the student
        $this->actingAs($this->admin)
            ->get(route('institute.reports.show', $student->id))
            ->assertOk()
            ->assertSee('Test Student')
            ->assertSee('Homework progress');
    }

    public function test_lead_claim_status_and_convert_to_student(): void
    {
        $lead = DemoLead::create([
            'name' => 'Riya Kapoor',
            'email' => 'riya@example.com',
            'instrument' => 'Violin',
            'status' => 'new',
        ]);

        $this->actingAs($this->admin)
            ->post(route('institute.leads.claim', $lead->id))
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->patch(route('institute.leads.status', $lead->id), [
                'status' => 'demo_booked',
                'notes' => 'Call done, demo Saturday ko',
            ])->assertRedirect();

        $this->actingAs($this->admin)
            ->post(route('institute.leads.convert', $lead->id), [])
            ->assertRedirect();

        $lead->refresh();
        $this->assertSame('converted', $lead->status);
        $this->assertNotNull($lead->assigned_student_id);
        $this->assertDatabaseHas('students', ['name' => 'Riya Kapoor', 'instrument' => 'Violin']);
    }

    public function test_settings_update_white_label(): void
    {
        $this->actingAs($this->admin)
            ->put(route('institute.settings.update'), [
                'name' => 'Test Music Academy Renamed',
                'primary_color' => '#ff5500',
                'tagline' => 'Learn music fast',
                'logo_url' => 'https://example.com/logo.png',
            ])->assertRedirect(route('institute.settings'));

        $this->assertDatabaseHas('institutes', [
            'id' => $this->institute->id,
            'name' => 'Test Music Academy Renamed',
            'primary_color' => '#ff5500',
            'tagline' => 'Learn music fast',
        ]);
    }

    public function test_other_institute_student_is_not_accessible(): void
    {
        $other = Institute::create(['name' => 'Other Academy', 'slug' => 'other-academy']);
        $foreignStudent = Student::create([
            'institute_id' => $other->id,
            'name' => 'Foreign Student',
        ]);

        $this->actingAs($this->admin)
            ->get(route('institute.reports.show', $foreignStudent->id))
            ->assertNotFound();
    }

    public function test_public_lead_booking_still_works(): void
    {
        config(['learmy.single_institute' => false]); // SaaS-mode expectation: unassigned lead

        $this->postJson('/api/leads', [
            'name' => 'Public Visitor',
            'email' => 'visitor@example.com',
            'instrument' => 'Piano',
        ])->assertCreated()
            ->assertJsonPath('lead.status', 'new')
            ->assertJsonPath('lead.institute_id', null);
    }
}
