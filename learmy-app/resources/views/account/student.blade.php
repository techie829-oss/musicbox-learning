@extends('layouts.account')

@section('title', 'My Practice')

@section('content')
    <h1 class="text-2xl font-black text-white">Welcome back, {{ $user->name }}</h1>
    <p class="mt-1 text-sm text-zinc-400">Your practice is saved here — finishing a lesson or pattern in the Studio updates this page.</p>

    @if (! $record)
        <div class="dash-card mt-6 border-amber-400/30">
            <p class="text-sm font-medium text-amber-200">Not linked to an academy record yet</p>
            <p class="mt-1 text-sm text-zinc-400">
                Share this email with your teacher — <strong class="text-zinc-200">{{ $user->email }}</strong> — your teacher can link your account from this email on the Students page.
                Your homework will then appear here as well. Until then, your practice continues to save normally.
            </p>
        </div>
    @else
        <p class="mt-2 text-sm text-zinc-400">
            {{ $record->institute->name }} · {{ $record->instrument ?? 'Music' }} · {{ ucfirst($record->level) }}
            @if ($record->batch) · {{ $record->batch->name }} @endif
        </p>
    @endif

    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="dash-card"><p class="text-3xl font-black text-white tabular-nums">{{ $practice['streak_days'] }}</p><p class="mt-1 text-xs font-semibold tracking-widest text-zinc-400 uppercase">Day streak</p></div>
        <div class="dash-card"><p class="text-3xl font-black text-white tabular-nums">{{ $practice['minutes'] }}</p><p class="mt-1 text-xs font-semibold tracking-widest text-zinc-400 uppercase">Practice minutes</p></div>
        <div class="dash-card"><p class="text-3xl font-black text-white tabular-nums">{{ $practice['sessions'] }}</p><p class="mt-1 text-xs font-semibold tracking-widest text-zinc-400 uppercase">Sessions</p></div>
        <div class="dash-card"><p class="text-3xl font-black text-white tabular-nums">{{ $practice['last_on'] ?? '—' }}</p><p class="mt-1 text-xs font-semibold tracking-widest text-zinc-400 uppercase">Last practised</p></div>
    </div>
    <p class="mt-3 text-sm text-zinc-400">
        Average accuracy: <strong class="text-white">{{ $practice['avg_accuracy'] ?? '—' }}%</strong> ·
        Average rhythm: <strong class="text-white">{{ $practice['avg_rhythm'] ?? '—' }}%</strong>
    </p>

    @if ($record)
        <div class="dash-card mt-6">
            <h2 class="font-semibold text-white">My homework</h2>
            @if ($homework->isEmpty())
                <p class="mt-2 text-sm text-zinc-400">No homework has been assigned yet — it will appear here once your teacher assigns it.</p>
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
                                @if ($item->instructions)<span class="block text-xs text-zinc-500">{{ $item->instructions }}</span>@endif
                            </span>
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold capitalize {{ $item->status === 'completed' ? 'bg-emerald-400/20 text-emerald-300' : 'bg-amber-400/20 text-amber-300' }}">{{ $item->status }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <div class="dash-card mt-6 overflow-x-auto">
        <h2 class="font-semibold text-white">Recent practice</h2>
        @if ($logs->isEmpty())
            <p class="mt-2 text-sm text-zinc-400">No practice saved yet. <a href="/studio" class="font-semibold text-violet-300 hover:underline">Complete a lesson in the Studio →</a></p>
        @else
            <table class="dash-table mt-2">
                <thead><tr><th>Date</th><th>Activity</th><th>Accuracy</th><th>Rhythm</th><th>Duration</th></tr></thead>
                <tbody>
                    @foreach ($logs->take(10) as $log)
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

    <a href="/studio" class="btn-primary mt-6">Practise in the Studio</a>
@endsection
