<?php

namespace App\Http\Controllers;

use App\Models\Institute;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isInstituteStaff()) {
            return redirect()->route('institute.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Incorrect email or password.'])->onlyInput('email');
        }

        if (! Auth::user()->isInstituteStaff()) {
            Auth::logout();

            return back()->withErrors(['email' => 'This login is for institute staff only.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('institute.dashboard'));
    }

    public function showRegister(): View|RedirectResponse
    {
        if (config('learmy.single_institute', true)) {
            return redirect('/institute/login')->with('success', 'This site belongs to a single academy — new institute registration is disabled.');
        }

        return view('auth.register');
    }

    /**
     * Register a new institute + its admin user (white-label onboarding).
     * Disabled in single-institution mode (see config/learmy.php).
     */
    public function register(Request $request): RedirectResponse
    {
        if (config('learmy.single_institute', true)) {
            return redirect('/institute/login')->with('success', 'This site belongs to a single academy — new institute registration is disabled.');
        }
        $validated = $request->validate([
            'institute_name' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $institute = Institute::create([
            'name' => $validated['institute_name'],
            'slug' => Institute::slugFor($validated['institute_name']),
            'phone' => $validated['phone'] ?? null,
            'plan' => 'starter',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'institute_id' => $institute->id,
            'role' => 'institute_admin',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('institute.dashboard')
            ->with('success', 'Welcome to Learmy for Institutes — manage your academy here.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/institute/login');
    }

    // --- Student / parent accounts --------------------------------------------------

    public function showAccountLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect($this->accountHome());
        }

        return view('auth.account-login');
    }

    public function accountLogin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Incorrect email or password.'])->onlyInput('email');
        }

        if (! in_array(Auth::user()->role, ['student', 'parent'], true)) {
            Auth::logout();

            return back()->withErrors(['email' => 'Institute staff: please log in at /institute/login.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended($this->accountHome());
    }

    public function showStudentRegister(): View
    {
        return view('auth.student-register', [
            'institutes' => Institute::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function registerStudent(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'institute_id' => ['nullable', 'integer', 'exists:institutes,id'],
        ]);

        // Single-institution mode: every student belongs to the one academy.
        $instituteId = config('learmy.single_institute', true)
            ? (Institute::primary()?->id ?? $validated['institute_id'] ?? null)
            : ($validated['institute_id'] ?? null);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'institute_id' => $instituteId,
            'role' => 'student',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('account.student')
            ->with('success', 'Account created — your practice will now save to this login. Share your email with your teacher so they can link you to an academy record.');
    }

    public function showParentRegister(): View
    {
        return view('auth.parent-register');
    }

    public function registerParent(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'child_practice_token' => ['required', 'string', 'max:120'],
        ]);

        $student = \App\Models\Student::where('practice_token', $validated['child_practice_token'])->first();
        if (! $student) {
            return back()->withErrors(['child_practice_token' => 'This token does not match any student. Copy the correct token from the student Studio streak widget.'])->onlyInput('name', 'email');
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'institute_id' => $student->institute_id,
            'role' => 'parent',
        ]);

        $user->linkedStudents()->attach($student->id);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('account.parent')
            ->with('success', "Account created and {$student->name} progress is now linked to you.");
    }

    public function logoutAccount(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/account/login');
    }

    /** JSON identity for the Studio streak widget (same-origin session). */
    public function me(Request $request): \Illuminate\Http\JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'institute_id' => $user->institute_id,
            ] : null,
        ]);
    }

    private function accountHome(): string
    {
        return match (Auth::user()?->role) {
            'parent' => route('account.parent'),
            'institute_admin', 'teacher' => route('institute.dashboard'),
            default => route('account.student'),
        };
    }
}
