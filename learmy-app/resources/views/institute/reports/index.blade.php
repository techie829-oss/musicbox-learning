@extends('layouts.institute')

@section('content')
    <h1 class="font-display text-2xl font-black text-white">Parent Reports</h1>
    <p class="mt-1 text-sm text-zinc-400">Select a student — homework progress and home practice (token linked) on one page. Copy the signed link from a report to share it with parents on WhatsApp.</p>

    <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($students as $student)
            <a href="{{ route('institute.reports.show', $student->id) }}" class="dash-card block transition hover:bg-white/[0.07]">
                <p class="font-semibold text-white">{{ $student->name }}</p>
                <p class="mt-1 text-xs text-zinc-400">
                    {{ $student->instrument ?? 'Instrument not set' }} · {{ ucfirst($student->level) }} · {{ $student->batch->name ?? 'No batch' }}
                </p>
                <p class="mt-2 text-xs font-semibold" style="color: var(--primary)">View report →</p>
            </a>
        @empty
            <div class="dash-card sm:col-span-2 lg:col-span-3"><p class="text-sm text-zinc-400">No students yet — add one from the Students page first.</p></div>
        @endforelse
    </div>
@endsection
