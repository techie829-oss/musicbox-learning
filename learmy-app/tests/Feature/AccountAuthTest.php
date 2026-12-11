<?php

namespace Tests\Feature;

use App\Models\Institute;
use App\Models\PracticeLog;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountAuthTest extends TestCase
{
    use RefreshDatabase;

    private Institute $institute;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institute = Institute::create(['name' => 'Account Test Academy', 'slug' => 'account-test-academy']);
        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@academy.test',
            'password' => Hash::make('password123'),
            'institute_id' => $this->institute->id,
            'role' => 'institute_admin',
        ]);
    }

    public function test_student_can_register_and_open_dashboard(): void
    {
        $this->post('/account/register/student', [
            'name' => 'New Student',
            'email' => 'newstudent@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'institute_id' => $this->institute->id,
        ])->assertRedirect(route('account.student'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'newstudent@example.com', 'role' => 'student']);

        $this->get('/account/student')->assertOk()->assertSee('New Student');
        $this->get('/account/me')->assertOk()->assertJsonPath('user.role', 'student');
    }

    public function test_student_login_and_practice_logs_bind_to_account(): void
    {
        $studentUser = User::create([
            'name' => 'Logged Student',
            'email' => 'logged@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'institute_id' => $this->institute->id,
        ]);

        $this->actingAs($studentUser)
            ->postJson('/api/practice-logs', [
                'visitor_token' => 'browser-token-xyz',
                'activity_type' => 'lesson',
                'accuracy' => 95,
                'rhythm_score' => 90,
                'duration_seconds' => 300,
            ])->assertCreated()
            ->assertJsonPath('streak.streak_days', 1);

        $this->assertDatabaseHas('practice_logs', [
            'user_id' => $studentUser->id,
            'visitor_token' => 'browser-token-xyz',
        ]);
    }

    public function test_institute_login_rejects_student_account(): void
    {
        User::create([
            'name' => 'Stu',
            'email' => 'stu@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        $this->post('/institute/login', ['email' => 'stu@example.com', 'password' => 'password123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_parent_register_links_child_by_token_and_sees_dashboard(): void
    {
        $child = Student::create([
            'institute_id' => $this->institute->id,
            'name' => 'Linked Child',
            'practice_token' => 'child-token-123',
            'instrument' => 'Piano',
        ]);

        PracticeLog::create([
            'visitor_token' => 'child-token-123',
            'activity_type' => 'lesson',
            'accuracy' => 84,
            'rhythm_score' => 72,
            'duration_seconds' => 900,
            'practiced_on' => now()->toDateString(),
        ]);

        $this->post('/account/register/parent', [
            'name' => 'Test Parent',
            'email' => 'parent@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'child_practice_token' => 'child-token-123',
        ])->assertRedirect(route('account.parent'));

        $parent = User::where('email', 'parent@example.com')->firstOrFail();
        $this->assertTrue($parent->linkedStudents->contains($child));

        $this->actingAs($parent)
            ->get('/account/parent')
            ->assertOk()
            ->assertSee('Linked Child')
            ->assertSee('15'); // 900 seconds = 15 practice minutes
    }

    public function test_parent_register_rejects_unknown_token(): void
    {
        $this->post('/account/register/parent', [
            'name' => 'Bad Token Parent',
            'email' => 'badparent@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'child_practice_token' => 'no-such-token',
        ])->assertSessionHasErrors('child_practice_token');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'badparent@example.com']);
    }

    public function test_admin_can_link_student_account_by_email(): void
    {
        $studentUser = User::create([
            'name' => 'Link Me',
            'email' => 'linkme@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        $record = Student::create([
            'institute_id' => $this->institute->id,
            'name' => 'Link Me',
        ]);

        $this->actingAs($this->admin)
            ->put(route('institute.students.update', $record->id), [
                'name' => 'Link Me',
                'link_student_email' => 'linkme@example.com',
            ])->assertRedirect(route('institute.students'));

        $this->assertSame($studentUser->id, $record->fresh()->user_id);
        $this->assertSame($this->institute->id, $studentUser->fresh()->institute_id);
    }

    public function test_guest_account_pages_redirect_to_account_login(): void
    {
        $this->get('/account/student')->assertRedirect('/account/login');
        $this->get('/account/me')->assertOk()->assertJsonPath('user', null);
    }
}
