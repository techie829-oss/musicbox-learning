@extends('layouts.account')

@section('title', 'Parent Dashboard')

@section('content')
    <h1 class="text-2xl font-black text-white">Welcome back, {{ $user->name }}</h1>
    <p class="mt-1 text-sm text-zinc-400">Track practice and homework progress for your child here.</p>

    @if ($children->isEmpty())
        <div class="dash-card mt-6">
            <p class="text-sm text-zinc-400">No child is linked yet. If your teacher has linked an account, it will appear here shortly — otherwise ask your teacher to add the practice token on the Students page.</p>
        </div>
    @endif

    <div class="mt-6 space-y-5">
        @foreach ($children as $child)
            @php $student = $child['student']; $practice = $child['practice']; @endphp
            <section class="dash-card">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-white">{{ $student->name }}</h2>
                        <p class="mt-0.5 text-sm text-zinc-400">
                            {{ $student->institute->name ?? '' }} · {{ $student->instrument ?? 'Music' }} · {{ ucfirst($student->level) }}
                            @if ($student->batch) · {{ $student->batch->name }} @endif
                        </p>
                    </div>
                    <span class="rounded-full bg-white/10 px-3 py-1 text-xs font-bold text-white">{{ $practice['streak_days'] }}-day streak</span>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-xl bg-white/[0.04] px-3 py-2.5"><p class="text-xl font-black text-white tabular-nums">{{ $practice['minutes'] }}</p><p class="text-[10px] tracking-widest text-zinc-500 uppercase">Practice minutes</p></div>
                    <div class="rounded-xl bg-white/[0.04] px-3 py-2.5"><p class="text-xl font-black text-white tabular-nums">{{ $practice['sessions'] }}</p><p class="text-[10px] tracking-widest text-zinc-500 uppercase">Sessions</p></div>
                    <div class="rounded-xl bg-white/[0.04] px-3 py-2.5"><p class="text-xl font-black text-white tabular-nums">{{ $practice['avg_accuracy'] ?? '—' }}%</p><p class="text-[10px] tracking-widest text-zinc-500 uppercase">Avg accuracy</p></div>
                    <div class="rounded-xl bg-white/[0.04] px-3 py-2.5"><p class="text-xl font-black text-white tabular-nums">{{ $child['homework_completed'] }}/{{ $child['homework_total'] }}</p><p class="text-[10px] tracking-widest text-zinc-500 uppercase">Homework done</p></div>
                </div>

                <p class="mt-3 text-sm text-zinc-400">
                    Average rhythm: <strong class="text-white">{{ $practice['avg_rhythm'] ?? '—' }}%</strong> ·
                    Last practised: <strong class="text-white">{{ $practice['last_on'] ?? 'not yet' }}</strong>
                </p>
            </section>
        @endforeach
    </div>

    <p class="mt-5 text-xs text-zinc-500">Ask your child to practise in the Studio — progress updates here as soon as a lesson is finished.</p>
@endsection
