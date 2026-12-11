@php
    $initials = collect(explode(' ', trim($institute->name ?? 'L')))->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('');
@endphp
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $student->name }} — Practice Report · {{ $institute->name ?? 'Learmy' }}</title>
        <meta name="robots" content="noindex">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,800;1,9..144,700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-screen bg-[#0b0b12] text-zinc-100 antialiased" style="--primary: {{ $institute->primary_color ?? '#7c3aed' }}">
        <header class="border-b border-white/10 bg-white/[0.03]">
            <div class="mx-auto flex max-w-4xl items-center gap-3 px-4 py-3 sm:px-6">
                @if (!empty($institute->logo_url))
                    <img src="{{ $institute->logo_url }}" alt="" class="h-10 w-10 rounded-2xl object-cover">
                @else
                    <span class="flex h-10 w-10 items-center justify-center rounded-2xl text-sm font-black text-white" style="background: var(--primary)">{{ $initials }}</span>
                @endif
                <div>
                    <p class="leading-tight font-bold text-white">{{ $institute->name }}</p>
                    <p class="text-xs text-zinc-400">Practice Report · powered by Learmy</p>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-6 sm:px-6">
            <h1 class="text-2xl font-black text-white">{{ $student->name }}</h1>
            <p class="mt-1 text-sm text-zinc-400">
                {{ $student->instrument ?? 'Music' }} · {{ ucfirst($student->level) }}
                @if ($student->batch) · {{ $student->batch->name }} @endif
            </p>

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

            <div class="dash-card mt-6">
                <h2 class="font-semibold text-white">Homework progress</h2>
                <p class="mt-1 text-xs text-zinc-400">{{ $homework->where('status', 'completed')->count() }} / {{ $homework->count() }} completed</p>
                @if ($homework->isEmpty())
                    <p class="mt-2 text-sm text-zinc-400">No homework has been assigned yet.</p>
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

            <div class="dash-card mt-6 overflow-x-auto">
                <h2 class="font-semibold text-white">Recent practice</h2>
                @if ($logs->isEmpty())
                    <p class="mt-2 text-sm text-zinc-400">No practice activity recorded yet.</p>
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

            <p class="mt-5 text-center text-xs text-zinc-500">
                This report is sent by {{ $institute->name }} · <a href="/" class="hover:underline">Academy homepage</a> · <a href="/studio" class="hover:underline">Practise in the Studio</a>
            </p>
        </main>
    </body>
</html>
