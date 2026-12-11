@extends('layouts.institute')

@section('content')
    <a href="{{ route('institute.reports') }}" class="text-sm text-zinc-400 hover:text-white">← All reports</a>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-black text-white">{{ $student->name }}</h1>
            <p class="mt-1 text-sm text-zinc-400">
                {{ $student->instrument ?? 'Instrument not set' }} · {{ ucfirst($student->level) }} · {{ $student->batch->name ?? 'No batch' }}
                @if ($student->parent_name) · Parent: {{ $student->parent_name }} ({{ $student->parent_phone }}) @endif
            </p>
        </div>
        <button type="button" class="btn-ghost" onclick="navigator.clipboard?.writeText('{{ $publicReportUrl }}'); this.textContent='Link copied ✓'">Copy parent report link (valid 30 days)</button>
    </div>

    @if (! $student->practice_token && ! $student->user_id)
        <div class="dash-card mt-6 border-amber-400/30">
            <p class="text-sm font-medium text-amber-200">Home practice is not connected yet</p>
            <p class="mt-1 text-sm text-zinc-400">
                Ask the student to open the Studio — their <strong class="text-zinc-200">practice streak token</strong>,
                or ask the student <strong class="text-zinc-200">/account/register/student</strong> to create their account and link their email here.
                Either way, practice sessions, minutes and streak will appear in this report automatically.
            </p>
            <a href="{{ route('institute.students') }}?edit={{ $student->id }}" class="btn-ghost mt-3">Edit the student to add token / account</a>
        </div>
    @else
        <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="dash-card"><p class="text-3xl font-black text-white tabular-nums">{{ $practice['streak_days'] }}</p><p class="mt-1 text-xs font-semibold tracking-widest text-zinc-400 uppercase">Day streak</p></div>
            <div class="dash-card"><p class="text-3xl font-black text-white tabular-nums">{{ $practice['minutes'] }}</p><p class="mt-1 text-xs font-semibold tracking-widest text-zinc-400 uppercase">Total practice minutes</p></div>
            <div class="dash-card"><p class="text-3xl font-black text-white tabular-nums">{{ $practice['sessions'] }}</p><p class="mt-1 text-xs font-semibold tracking-widest text-zinc-400 uppercase">Practice sessions</p></div>
            <div class="dash-card">
                <p class="text-3xl font-black text-white tabular-nums">{{ $practice['last_on'] ?? '—' }}</p>
                <p class="mt-1 text-xs font-semibold tracking-widest text-zinc-400 uppercase">Last practised</p>
            </div>
        </div>
        <div class="dash-card mt-4 flex flex-wrap gap-6">
            <p class="text-sm text-zinc-300">Average accuracy: <strong class="text-white">{{ $practice['avg_accuracy'] ?? '—' }}%</strong></p>
            <p class="text-sm text-zinc-300">Average rhythm: <strong class="text-white">{{ $practice['avg_rhythm'] ?? '—' }}%</strong></p>
        </div>

        <div class="dash-card mt-6 overflow-x-auto">
            <h2 class="font-semibold text-white">Recent practice</h2>
            @if ($logs->isEmpty())
                <p class="mt-2 text-sm text-zinc-400">Token linked, but no practice activity found yet — ask the student to complete a lesson in the Studio.</p>
            @else
                <table class="dash-table mt-2">
                    <thead><tr><th>Date</th><th>Activity</th><th>Accuracy</th><th>Rhythm</th><th>Duration</th></tr></thead>
                    <tbody>
                        @foreach ($logs->take(15) as $log)
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($log->practiced_on)->format('d M Y') }}</td>
                                <td class="capitalize">{{ str_replace('-', ' ', $log->activity_type) }}</td>
                                <td>{{ $log->accuracy ?? '—' }}%</td>
                                <td>{{ $log->rhythm_score ?? '—' }}%</td>
                                <td>{{ round($log->duration_seconds / 60) }} min</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif

    <div class="dash-card mt-6">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-white">Homework progress</h2>
            <span class="text-xs text-zinc-400">{{ $homework->where('status', 'completed')->count() }} / {{ $homework->count() }} completed</span>
        </div>
        @if ($homework->isEmpty())
            <p class="mt-2 text-sm text-zinc-400">No homework assigned yet. <a href="{{ route('institute.homework') }}" class="font-semibold text-violet-300 hover:underline">Assign homework</a></p>
        @else
            <ul class="mt-3 space-y-2">
                @foreach ($homework as $item)
                    <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white/[0.03] px-3 py-2.5 text-sm">
                        <span>
                            <span class="font-medium text-white">{{ $item->title }}</span>
                            <span class="text-zinc-500">
                                @if ($item->song) · {{ $item->song->title }} @endif
                                @if ($item->rhythmPattern) · {{ $item->rhythmPattern->name }} @endif
                                @if ($item->due_date) · due {{ $item->due_date->format('d M') }} @endif
                            </span>
                        </span>
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold capitalize {{ $item->status === 'completed' ? 'bg-emerald-400/20 text-emerald-300' : 'bg-amber-400/20 text-amber-300' }}">{{ $item->status }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <p class="mt-4 text-xs text-zinc-500">This report is sent by {{ $institute->name }} (powered by Learmy) — share this page link with parents on WhatsApp.</p>
@endsection
