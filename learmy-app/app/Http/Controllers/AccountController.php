<?php

namespace App\Http\Controllers;

use App\Models\HomeworkAssignment;
use App\Models\PracticeLog;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect(match (auth()->user()->role) {
            'parent' => route('account.parent'),
            'institute_admin', 'teacher' => route('institute.dashboard'),
            default => route('account.student'),
        });
    }

    public function studentDashboard(): View|RedirectResponse
    {
        $user = auth()->user();
        if (! $user->isStudent()) {
            return redirect($this->homeFor($user));
        }

        $record = $user->studentRecord()->with('batch')->first();
        $logs = $this->logsForStudent($record, $user->id);

        return view('account.student', [
            'user' => $user,
            'record' => $record,
            'logs' => $logs,
            'practice' => $this->summarise($logs),
            'homework' => $record
                ? HomeworkAssignment::where('student_id', $record->id)->with(['song', 'rhythmPattern'])->latest()->get()
                : collect(),
        ]);
    }

    public function parentDashboard(): View|RedirectResponse
    {
        $user = auth()->user();
        if (! $user->isParent()) {
            return redirect($this->homeFor($user));
        }

        $children = $user->linkedStudents()->with('batch')->get()->map(function (Student $student) {
            $logs = $this->logsForStudent($student);

            return [
                'student' => $student,
                'practice' => $this->summarise($logs),
                'homework_total' => $student->homeworkAssignments()->count(),
                'homework_completed' => $student->homeworkAssignments()->where('status', 'completed')->count(),
            ];
        });

        return view('account.parent', [
            'user' => $user,
            'children' => $children,
        ]);
    }

    /**
     * Practice logs belonging to a student: account logs (user_id),
     * linked parent-account logs are intentionally excluded (only the
     * student's own practice counts), plus legacy visitor-token logs.
     */
    private function logsForStudent(?Student $student, ?int $userId = null): \Illuminate\Support\Collection
    {
        $userId = $userId ?? $student?->user_id;
        $token = $student?->practice_token;

        return PracticeLog::query()
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($token, fn ($q) => $q->orWhere('visitor_token', $token))
            ->when(! $userId && ! $token, fn ($q) => $q->whereRaw('1 = 0'))
            ->orderByDesc('practiced_on')
            ->get();
    }

    private function summarise($logs): array
    {
        return [
            'sessions' => $logs->count(),
            'minutes' => (int) round($logs->sum('duration_seconds') / 60),
            'avg_accuracy' => $logs->whereNotNull('accuracy')->count()
                ? (int) round($logs->whereNotNull('accuracy')->avg('accuracy')) : null,
            'avg_rhythm' => $logs->whereNotNull('rhythm_score')->count()
                ? (int) round($logs->whereNotNull('rhythm_score')->avg('rhythm_score')) : null,
            'streak_days' => $this->streakFrom($logs),
            'last_on' => $logs->first()?->practiced_on?->toDateString(),
        ];
    }

    private function streakFrom($logs): int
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

    private function homeFor($user): string
    {
        return match ($user->role) {
            'parent' => route('account.parent'),
            'institute_admin', 'teacher' => route('institute.dashboard'),
            default => route('account.student'),
        };
    }
}
