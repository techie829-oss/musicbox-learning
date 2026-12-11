<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\InstituteDashboardController;
use App\Http\Controllers\InstituteHomeController;
use App\Http\Controllers\SongController;
use Illuminate\Support\Facades\Route;

Route::get('/', [InstituteHomeController::class, 'home']);

Route::get('/studio', function () {
    return view('studio');
});

// --- Institute auth + dashboard (Phase 2) ---
Route::get('/institute/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/institute/login', [AuthController::class, 'login']);
Route::get('/institute/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/institute/register', [AuthController::class, 'register']);
Route::post('/institute/logout', [AuthController::class, 'logout'])->name('institute.logout');
Route::redirect('/institute', '/institute/dashboard');

// --- Password reset (all roles) ---
Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
    ->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');

// Signed public parent-report link (expires; parents open without login).
Route::get('/report/{student}', [InstituteDashboardController::class, 'publicReport'])
    ->middleware('signed')->name('public.report');

// --- Student / parent accounts ---
Route::get('/account/login', [AuthController::class, 'showAccountLogin'])->name('account.login');
Route::post('/account/login', [AuthController::class, 'accountLogin']);
Route::get('/account/register/student', [AuthController::class, 'showStudentRegister'])->name('account.register.student');
Route::post('/account/register/student', [AuthController::class, 'registerStudent']);
Route::get('/account/register/parent', [AuthController::class, 'showParentRegister'])->name('account.register.parent');
Route::post('/account/register/parent', [AuthController::class, 'registerParent']);
Route::post('/account/logout', [AuthController::class, 'logoutAccount'])->name('account.logout');
Route::get('/account/me', [AuthController::class, 'me'])->name('account.me');
Route::redirect('/account', '/account/student');

Route::middleware('auth')->prefix('account')->group(function () {
    Route::get('/student', [AccountController::class, 'studentDashboard'])->name('account.student');
    Route::get('/parent', [AccountController::class, 'parentDashboard'])->name('account.parent');
});

Route::middleware('auth')->prefix('institute')->group(function () {
    Route::get('/dashboard', [InstituteDashboardController::class, 'dashboard'])->name('institute.dashboard');

    Route::get('/leads', [InstituteDashboardController::class, 'leads'])->name('institute.leads');
    Route::post('/leads/{id}/claim', [InstituteDashboardController::class, 'claimLead'])->name('institute.leads.claim');
    Route::patch('/leads/{id}/status', [InstituteDashboardController::class, 'updateLeadStatus'])->name('institute.leads.status');
    Route::post('/leads/{id}/convert', [InstituteDashboardController::class, 'convertLead'])->name('institute.leads.convert');

    Route::get('/batches', [InstituteDashboardController::class, 'batches'])->name('institute.batches');
    Route::post('/batches', [InstituteDashboardController::class, 'storeBatch'])->name('institute.batches.store');
    Route::put('/batches/{id}', [InstituteDashboardController::class, 'updateBatch'])->name('institute.batches.update');
    Route::delete('/batches/{id}', [InstituteDashboardController::class, 'destroyBatch'])->name('institute.batches.destroy');

    Route::get('/students', [InstituteDashboardController::class, 'students'])->name('institute.students');
    Route::post('/students', [InstituteDashboardController::class, 'storeStudent'])->name('institute.students.store');
    Route::put('/students/{id}', [InstituteDashboardController::class, 'updateStudent'])->name('institute.students.update');
    Route::delete('/students/{id}', [InstituteDashboardController::class, 'destroyStudent'])->name('institute.students.destroy');

    Route::get('/homework', [InstituteDashboardController::class, 'homework'])->name('institute.homework');
    Route::post('/homework', [InstituteDashboardController::class, 'storeHomework'])->name('institute.homework.store');
    Route::patch('/homework/{id}/toggle', [InstituteDashboardController::class, 'toggleHomework'])->name('institute.homework.toggle');
    Route::delete('/homework/{id}', [InstituteDashboardController::class, 'destroyHomework'])->name('institute.homework.destroy');

    Route::get('/reports', [InstituteDashboardController::class, 'reports'])->name('institute.reports');
    Route::get('/reports/{student}', [InstituteDashboardController::class, 'report'])->name('institute.reports.show');

    Route::get('/settings', [InstituteDashboardController::class, 'settings'])->name('institute.settings');
    Route::put('/settings', [InstituteDashboardController::class, 'updateSettings'])->name('institute.settings.update');
});

// Server-rendered SEO song pages (chords + sargam + rhythm pattern).
Route::get('/songs/{song:slug}', [SongController::class, 'showPage']);

// Minimal sitemap so Google discovers every song page.
Route::get('/sitemap.xml', function () {
    $songs = \App\Models\Song::published()->orderBy('title')->get(['slug', 'updated_at']);
    $urls = collect([url('/'), url('/studio')])
        ->merge($songs->map(fn ($song) => url('/songs/'.$song->slug)));

    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
        .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
        .$urls->map(fn ($u) => '<url><loc>'.e($u).'</loc></url>')->implode('')
        .'</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml']);
});
