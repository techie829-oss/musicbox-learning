<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\DemoLead;
use App\Models\HomeworkAssignment;
use App\Models\Institute;
use App\Models\PracticeLog;
use App\Models\RhythmPattern;
use App\Models\Song;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InstituteDashboardController extends Controller
{
    private function institute(): Institute
    {
        return auth()->user()->institute;
    }

    // --- Overview -------------------------------------------------------------

    public function dashboard(): View
    {
        $institute = $this->institute();
        $leadQuery = DemoLead::where(fn ($q) => $q->where('institute_id', $institute->id)->orWhereNull('institute_id'));

        $tokens = Student::where('institute_id', $institute->id)->whereNotNull('practice_token')->pluck('practice_token');
        $accountUserIds = Student::where('institute_id', $institute->id)->whereNotNull('user_id')->pluck('user_id')
            ->merge(\Illuminate\Support\Facades\DB::table('parent_student')
                ->join('students', 'students.id', '=', 'parent_student.student_id')
                ->where('students.institute_id', $institute->id)
                ->pluck('parent_student.parent_user_id'))
            ->unique();

        return view('institute.dashboard', [
            'institute' => $institute,
            'stats' => [
                'leads_new' => (clone $leadQuery)->where('status', 'new')->count(),
                'leads_demo_booked' => (clone $leadQuery)->where('status', 'demo_booked')->count(),
                'leads_converted' => (clone $leadQuery)->where('status', 'converted')->count(),
                'students_active' => Student::where('institute_id', $institute->id)->where('status', 'active')->count(),
                'batches' => Batch::where('institute_id', $institute->id)->count(),
                'homework_pending' => HomeworkAssignment::where('institute_id', $institute->id)->where('status', 'assigned')->count(),
                'homework_overdue' => HomeworkAssignment::where('institute_id', $institute->id)
                    ->where('status', 'assigned')->whereDate('due_date', '<', Carbon::today())->count(),
                'practice_sessions_7d' => PracticeLog::query()
                    ->where(function ($q) use ($tokens, $accountUserIds) {
                        if ($tokens->isNotEmpty()) {
                            $q->whereIn('visitor_token', $tokens);
                        }
                        if ($accountUserIds->isNotEmpty()) {
                            $q->orWhereIn('user_id', $accountUserIds);
                        }
                    })
                    ->where('practiced_on', '>=', Carbon::today()->subDays(6)->toDateString())->count(),
            ],
            'recentLeads' => (clone $leadQuery)->latest()->limit(5)->get(),
        ]);
    }

    // --- Leads CRM --------------------------------------------------------------

    public function leads(): View
    {
        $institute = $this->institute();
        $leads = DemoLead::where(fn ($q) => $q->where('institute_id', $institute->id)->orWhereNull('institute_id'))
            ->latest()
            ->paginate(20);

        return view('institute.leads', [
            'institute' => $institute,
            'leads' => $leads,
            'batches' => Batch::where('institute_id', $institute->id)->orderBy('name')->get(),
            'statuses' => DemoLead::STATUSES,
        ]);
    }

    private function scopedLead(int $id): DemoLead
    {
        $institute = $this->institute();

        return DemoLead::whereKey($id)
            ->where(fn ($q) => $q->where('institute_id', $institute->id)->orWhereNull('institute_id'))
            ->firstOrFail();
    }

    public function claimLead(int $id): RedirectResponse
    {
        $lead = $this->scopedLead($id);
        $lead->update(['institute_id' => $this->institute()->id]);

        return back()->with('success', 'Lead assigned to your academy.');
    }

    public function updateLeadStatus(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', DemoLead::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->scopedLead($id)->update($validated);

        return back()->with('success', 'Lead updated.');
    }

    public function convertLead(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'batch_id' => ['nullable', 'integer'],
        ]);

        $institute = $this->institute();
        $lead = $this->scopedLead($id);

        $batchId = $validated['batch_id'] ?? null;
        if ($batchId && ! Batch::where('institute_id', $institute->id)->whereKey($batchId)->exists()) {
            throw ValidationException::withMessages(['batch_id' => 'This batch does not belong to your academy.']);
        }

        $student = Student::create([
            'institute_id' => $institute->id,
            'batch_id' => $batchId,
            'name' => $lead->name,
            'email' => $lead->email,
            'phone' => $lead->phone,
            'instrument' => $lead->instrument,
            'level' => 'beginner',
            'status' => 'active',
            'enrolled_on' => Carbon::today()->toDateString(),
        ]);

        $lead->update([
            'institute_id' => $institute->id,
            'status' => 'converted',
            'assigned_student_id' => $student->id,
        ]);

        return back()->with('success', "Student created: {$student->name}. Set the batch and practice token from the Students page.");
    }

    // --- Batches ------------------------------------------------------------------

    public function batches(Request $request): View
    {
        $institute = $this->institute();
        $editing = null;
        if ($request->query('edit')) {
            $editing = Batch::where('institute_id', $institute->id)->findOrFail($request->query('edit'));
        }

        return view('institute.batches', [
            'institute' => $institute,
            'batches' => Batch::where('institute_id', $institute->id)->withCount('students')->orderBy('name')->get(),
            'editing' => $editing,
        ]);
    }

    private function validateBatch(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'teacher_name' => ['nullable', 'string', 'max:120'],
            'schedule_note' => ['nullable', 'string', 'max:120'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);
    }

    public function storeBatch(Request $request): RedirectResponse
    {
        Batch::create([...$this->validateBatch($request), 'institute_id' => $this->institute()->id]);

        return redirect()->route('institute.batches')->with('success', 'Batch created.');
    }

    public function updateBatch(Request $request, int $id): RedirectResponse
    {
        Batch::where('institute_id', $this->institute()->id)->findOrFail($id)
            ->update($this->validateBatch($request));

        return redirect()->route('institute.batches')->with('success', 'Batch updated.');
    }

    public function destroyBatch(int $id): RedirectResponse
    {
        Batch::where('institute_id', $this->institute()->id)->findOrFail($id)->delete();

        return redirect()->route('institute.batches')->with('success', 'Batch deleted (students remain; their batch was cleared).');
    }

    // --- Students -------------------------------------------------------------------

    public function students(Request $request): View
    {
        $institute = $this->institute();
        $editing = null;
        if ($request->query('edit')) {
            $editing = Student::where('institute_id', $institute->id)->findOrFail($request->query('edit'));
        }

        return view('institute.students', [
            'institute' => $institute,
            'students' => Student::where('institute_id', $institute->id)->with('batch')->orderBy('name')->paginate(25),
            'batches' => Batch::where('institute_id', $institute->id)->orderBy('name')->get(),
            'editing' => $editing,
        ]);
    }

    /**
     * Returns ['data' => student columns, 'link_student_email' => ?, 'link_parent_email' => ?]
     */
    private function validateStudent(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'parent_name' => ['nullable', 'string', 'max:120'],
            'parent_phone' => ['nullable', 'string', 'max:40'],
            'instrument' => ['nullable', 'string', 'max:60'],
            'level' => ['nullable', 'in:beginner,intermediate,advanced'],
            'status' => ['nullable', 'in:active,paused'],
            'batch_id' => ['nullable', 'integer'],
            'enrolled_on' => ['nullable', 'date'],
            'practice_token' => ['nullable', 'string', 'max:120'],
            'link_student_email' => ['nullable', 'email', 'max:190'],
            'link_parent_email' => ['nullable', 'email', 'max:190'],
        ]);

        $validated['level'] = $validated['level'] ?? 'beginner';
        $validated['status'] = $validated['status'] ?? 'active';

        if (! empty($validated['batch_id'])
            && ! Batch::where('institute_id', $this->institute()->id)->whereKey($validated['batch_id'])->exists()) {
            throw ValidationException::withMessages(['batch_id' => 'This batch does not belong to your academy.']);
        }

        if (! empty($validated['link_student_email'])) {
            $linked = \App\Models\User::where('email', $validated['link_student_email'])->where('role', 'student')->first();
            if (! $linked) {
                throw ValidationException::withMessages(['link_student_email' => 'No student account found for this email. Ask the student to register at /account/register/student first.']);
            }
        }

        if (! empty($validated['link_parent_email'])) {
            $linked = \App\Models\User::where('email', $validated['link_parent_email'])->where('role', 'parent')->first();
            if (! $linked) {
                throw ValidationException::withMessages(['link_parent_email' => 'No parent account found for this email. Ask the parent to register at /account/register/parent first.']);
            }
        }

        return [
            'data' => collect($validated)->except(['link_student_email', 'link_parent_email'])->all(),
            'link_student_email' => $validated['link_student_email'] ?? null,
            'link_parent_email' => $validated['link_parent_email'] ?? null,
        ];
    }

    private function applyAccountLinks(Student $student, array $validated): void
    {
        if (! empty($validated['link_student_email'])) {
            $user = \App\Models\User::where('email', $validated['link_student_email'])->where('role', 'student')->first();
            if ($user) {
                $student->update(['user_id' => $user->id]);
                $user->update(['institute_id' => $student->institute_id]);
            }
        }

        if (! empty($validated['link_parent_email'])) {
            $parent = \App\Models\User::where('email', $validated['link_parent_email'])->where('role', 'parent')->first();
            if ($parent) {
                $student->parents()->syncWithoutDetaching([$parent->id]);
            }
        }
    }

    public function storeStudent(Request $request): RedirectResponse
    {
        $validated = $this->validateStudent($request);
        $student = Student::create([...$validated['data'], 'institute_id' => $this->institute()->id]);
        $this->applyAccountLinks($student, $validated);

        return redirect()->route('institute.students')->with('success', 'Student added.');
    }

    public function updateStudent(Request $request, int $id): RedirectResponse
    {
        $validated = $this->validateStudent($request);
        $student = Student::where('institute_id', $this->institute()->id)->findOrFail($id);
        $student->update($validated['data']);
        $this->applyAccountLinks($student, $validated);

        return redirect()->route('institute.students')->with('success', 'Student updated.');
    }

    public function destroyStudent(int $id): RedirectResponse
    {
        Student::where('institute_id', $this->institute()->id)->findOrFail($id)->delete();

        return redirect()->route('institute.students')->with('success', 'Student deleted.');
    }

    // --- Homework ---------------------------------------------------------------------

    public function homework(): View
    {
        $institute = $this->institute();

        return view('institute.homework', [
            'institute' => $institute,
            'homework' => HomeworkAssignment::where('institute_id', $institute->id)
                ->with(['student', 'song', 'rhythmPattern'])->latest()->paginate(25),
            'students' => Student::where('institute_id', $institute->id)->orderBy('name')->get(),
            'songs' => Song::published()->orderBy('title')->get(),
            'patterns' => RhythmPattern::published()->orderBy('name')->get(),
        ]);
    }

    public function storeHomework(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer'],
            'song_id' => ['nullable', 'integer', 'exists:songs,id'],
            'rhythm_pattern_id' => ['nullable', 'integer', 'exists:rhythm_patterns,id'],
            'title' => ['required', 'string', 'max:200'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'due_date' => ['nullable', 'date'],
        ]);

        $institute = $this->institute();
        if (! Student::where('institute_id', $institute->id)->whereKey($validated['student_id'])->exists()) {
            throw ValidationException::withMessages(['student_id' => 'This student does not belong to your academy.']);
        }

        HomeworkAssignment::create([...$validated, 'institute_id' => $institute->id]);

        return redirect()->route('institute.homework')->with('success', 'Homework assigned.');
    }

    public function toggleHomework(int $id): RedirectResponse
    {
        $homework = HomeworkAssignment::where('institute_id', $this->institute()->id)->findOrFail($id);
        $homework->update(['status' => $homework->status === 'completed' ? 'assigned' : 'completed']);

        return back()->with('success', 'Homework updated.');
    }

    public function destroyHomework(int $id): RedirectResponse
    {
        HomeworkAssignment::where('institute_id', $this->institute()->id)->findOrFail($id)->delete();

        return back()->with('success', 'Homework deleted.');
    }

    // --- Parent / student reports -------------------------------------------------------

    public function reports(): View
    {
        $institute = $this->institute();

        return view('institute.reports.index', [
            'institute' => $institute,
            'students' => Student::where('institute_id', $institute->id)->with('batch')->orderBy('name')->get(),
        ]);
    }

    public function report(int $studentId): View
    {
        $institute = $this->institute();
        $student = Student::where('institute_id', $institute->id)->with('batch')->findOrFail($studentId);

        return view('institute.reports.show', [
            'institute' => $institute,
            'publicReportUrl' => \Illuminate\Support\Facades\URL::signedRoute(
                'public.report',
                ['student' => $student->id],
                now()->addDays(30),
            ),
            ...$this->reportData($student),
        ]);
    }

    /**
     * Public parent view behind a signed, expiring URL (no login needed).
     * Route is protected by the `signed` middleware.
     */
    public function publicReport(Student $student): View
    {
        $student->load(['batch', 'institute']);

        return view('public-report', [
            'institute' => $student->institute,
            ...$this->reportData($student),
        ]);
    }

    private function reportData(Student $student): array
    {
        $accountUserIds = collect([$student->user_id])
            ->merge($student->parents()->pluck('users.id'))
            ->filter()
            ->unique();

        $logs = PracticeLog::query()
            ->where(function ($q) use ($student, $accountUserIds) {
                if ($student->practice_token) {
                    $q->where('visitor_token', $student->practice_token);
                }
                if ($accountUserIds->isNotEmpty()) {
                    $q->orWhereIn('user_id', $accountUserIds);
                }
            })
            ->orderByDesc('practiced_on')
            ->get();

        return [
            'student' => $student,
            'homework' => $student->homeworkAssignments()->with(['song', 'rhythmPattern'])->latest()->get(),
            'logs' => $logs,
            'practice' => [
                'sessions' => $logs->count(),
                'minutes' => (int) round($logs->sum('duration_seconds') / 60),
                'avg_accuracy' => $logs->whereNotNull('accuracy')->count()
                    ? (int) round($logs->whereNotNull('accuracy')->avg('accuracy')) : null,
                'avg_rhythm' => $logs->whereNotNull('rhythm_score')->count()
                    ? (int) round($logs->whereNotNull('rhythm_score')->avg('rhythm_score')) : null,
                'streak_days' => $this->streakFromLogs($logs),
                'last_on' => $logs->first()?->practiced_on?->toDateString(),
            ],
        ];
    }

    private function streakFromLogs($logs): int
    {
        $days = $logs->pluck('practiced_on')
            ->map(fn ($d) => Carbon::parse($d)->startOfDay())
            ->unique()
            ->sortDesc()
            ->values();

        $expected = Carbon::today();
        if (! $days->contains(fn (Carbon $d) => $d->equalTo($expected))) {
            $expected = Carbon::yesterday();
        }
        $streak = 0;
        foreach ($days as $day) {
            if ($day->equalTo($expected)) {
                $streak++;
                $expected = $expected->copy()->subDay();
            } elseif ($day->lessThan($expected)) {
                break;
            }
        }

        return $streak;
    }

    // --- White-label settings --------------------------------------------------------------

    public function settings(): View
    {
        return view('institute.settings', ['institute' => $this->institute()]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'logo_url' => ['nullable', 'url', 'max:500'],
            'logo_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'custom_domain' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9.-]+$/i'],
        ]);

        $institute = $this->institute();

        // Uploaded logo wins over a pasted URL.
        if ($request->hasFile('logo_file')) {
            $path = $request->file('logo_file')->store('logos/'.$institute->id, 'public');
            $validated['logo_url'] = \Illuminate\Support\Facades\URL::asset('storage/'.$path);
        }
        unset($validated['logo_file']);

        $institute->update([
            ...$validated,
            'slug' => Institute::slugFor($validated['name'], $institute->id),
        ]);

        return redirect()->route('institute.settings')->with('success', 'Academy settings saved — the dashboard now uses this branding.');
    }
}
