<?php

namespace Tests\Feature;

use App\Models\Institute;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ClientReadyFixesTest extends TestCase
{
    use RefreshDatabase;

    private Institute $institute;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['learmy.single_institute' => false]);

        $this->institute = Institute::create([
            'name' => 'Client Ready Academy',
            'slug' => 'client-ready-academy',
            'primary_color' => '#7c3aed',
        ]);

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@academy.test',
            'password' => Hash::make('old-password-1'),
            'institute_id' => $this->institute->id,
            'role' => 'institute_admin',
        ]);
    }

    public function test_password_reset_flow_changes_password(): void
    {
        $token = Password::broker()->createToken($this->admin);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $this->admin->email,
            'password' => 'new-password-99',
            'password_confirmation' => 'new-password-99',
        ])->assertRedirect('/institute/login');

        $this->assertTrue(Hash::check('new-password-99', $this->admin->fresh()->password));

        // And the new password actually logs in.
        $this->post('/institute/login', [
            'email' => $this->admin->email,
            'password' => 'new-password-99',
        ])->assertRedirect(route('institute.dashboard'));
    }

    public function test_forgot_password_does_not_enumerate_accounts(): void
    {
        $this->post('/forgot-password', ['email' => 'ghost@example.com'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->post('/forgot-password', ['email' => $this->admin->email])
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_signed_public_report_link_works_without_login(): void
    {
        $student = Student::create([
            'institute_id' => $this->institute->id,
            'name' => 'Public Report Kid',
            'instrument' => 'Piano',
        ]);

        $url = URL::signedRoute('public.report', ['student' => $student->id], now()->addDays(30));

        $this->get($url)
            ->assertOk()
            ->assertSee('Public Report Kid')
            ->assertSee('Client Ready Academy');

        // Unsigned / tampered links are rejected.
        $this->get(route('public.report', ['student' => $student->id]))->assertForbidden();

        $expired = URL::signedRoute('public.report', ['student' => $student->id], now()->subDay());
        $this->get($expired)->assertForbidden();
    }

    public function test_logo_file_upload_saves_to_public_disk(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)
            ->put(route('institute.settings.update'), [
                'name' => 'Client Ready Academy',
                'primary_color' => '#7c3aed',
                'logo_file' => UploadedFile::fake()->image('logo.png', 120, 120),
            ])->assertRedirect(route('institute.settings'));

        $this->institute->refresh();
        $this->assertStringContainsString('/storage/logos/'.$this->institute->id.'/', $this->institute->logo_url);

        $path = str_replace('/storage/', '', parse_url($this->institute->logo_url, PHP_URL_PATH));
        $path = ltrim($path, '/');
        // parse_url keeps host in path for absolute URLs; extract after /storage/
        $path = substr($this->institute->logo_url, strpos($this->institute->logo_url, '/storage/') + strlen('/storage/'));
        Storage::disk('public')->assertExists($path);
    }
}
