<?php

namespace App\Http\Controllers;

use App\Models\PracticeLog;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PracticeLogController extends Controller
{
    /**
     * POST /api/practice-logs
     *
     * Records one finished practice activity for an anonymous visitor
     * (token kept in browser localStorage until accounts arrive).
     * Song practice also increments the song's demand counter, which
     * feeds the trending chart.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'visitor_token' => ['required', 'string', 'max:120'],
            'activity_type' => ['required', 'in:lesson,song,rhythm-pattern'],
            'song_id' => ['nullable', 'integer', 'exists:songs,id'],
            'rhythm_pattern_id' => ['nullable', 'integer', 'exists:rhythm_patterns,id'],
            'accuracy' => ['nullable', 'integer', 'min:0', 'max:100'],
            'rhythm_score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ]);

        $userId = auth()->id();

        $log = PracticeLog::create([
            ...$validated,
            'user_id' => $userId,
            'duration_seconds' => $validated['duration_seconds'] ?? 0,
            'practiced_on' => Carbon::today()->toDateString(),
        ]);

        if (! empty($validated['song_id'])) {
            $log->song()->increment('weekly_plays');
        }

        return response()->json([
            'message' => 'Practice logged.',
            'log' => $log,
            'streak' => $this->streakFor($validated['visitor_token'], $userId),
        ], 201);
    }

    /** GET /api/practice-logs/streak?visitor_token=... */
    public function streak(Request $request): JsonResponse
    {
        $request->validate(['visitor_token' => ['required', 'string', 'max:120']]);

        return response()->json($this->streakFor($request->query('visitor_token'), auth()->id()));
    }

    private function logsQuery(string $visitorToken, ?int $userId)
    {
        return PracticeLog::query()->where(function ($q) use ($visitorToken, $userId) {
            $q->where('visitor_token', $visitorToken);
            if ($userId) {
                $q->orWhere('user_id', $userId);
            }
        });
    }

    /**
     * @return array{streak_days: int, practiced_today: bool, total_sessions: int, minutes_this_week: int, last_practiced_on: string|null}
     */
    private function streakFor(string $visitorToken, ?int $userId = null): array
    {
        $days = $this->logsQuery($visitorToken, $userId)
            ->distinct()
            ->orderByDesc('practiced_on')
            ->pluck('practiced_on')
            ->map(fn ($d) => Carbon::parse($d)->startOfDay())
            ->values();

        $streak = 0;
        $expected = Carbon::today();
        // Anchor on today, or yesterday if today is not logged yet.
        if (! $days->contains(fn (Carbon $d) => $d->equalTo($expected))) {
            $expected = Carbon::yesterday();
        }
        foreach ($days as $day) {
            if ($day->equalTo($expected)) {
                $streak++;
                $expected = $expected->copy()->subDay();
            } elseif ($day->lessThan($expected)) {
                break;
            }
        }

        $minutesThisWeek = (int) $this->logsQuery($visitorToken, $userId)
            ->where('practiced_on', '>=', Carbon::today()->subDays(6)->toDateString())
            ->sum('duration_seconds');

        return [
            'streak_days' => $streak,
            'practiced_today' => $days->isNotEmpty() && $days->first()->equalTo(Carbon::today()),
            'total_sessions' => $this->logsQuery($visitorToken, $userId)->count(),
            'minutes_this_week' => intdiv($minutesThisWeek, 60),
            'last_practiced_on' => $days->first()?->toDateString(),
        ];
    }
}
