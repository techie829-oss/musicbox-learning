@extends('layouts.institute')

@section('content')
    <h1 class="font-display text-2xl font-black text-white">Homework</h1>
    <p class="mt-1 text-sm text-zinc-400">Assign a song or rhythm pattern to a student — they will practise it under this title in the Studio.</p>

    <form method="POST" action="{{ route('institute.homework.store') }}" class="dash-card mt-6">
        @csrf
        <h2 class="font-semibold text-white">Assign new homework</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label class="dash-label" for="student_id">Student *</label>
                <select id="student_id" name="student_id" required class="dash-input">
                    <option value="">— select a student —</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>{{ $student->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="dash-label" for="due_date">Due date</label>
                <input id="due_date" name="due_date" type="date" value="{{ old('due_date') }}" class="dash-input">
            </div>
            <div>
                <label class="dash-label" for="song_id">Song (optional)</label>
                <select id="song_id" name="song_id" class="dash-input">
                    <option value="">— no song —</option>
                    @foreach ($songs as $song)
                        <option value="{{ $song->id }}" @selected(old('song_id') == $song->id)>{{ $song->title }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="dash-label" for="rhythm_pattern_id">Rhythm pattern (optional)</label>
                <select id="rhythm_pattern_id" name="rhythm_pattern_id" class="dash-input">
                    <option value="">— no pattern —</option>
                    @foreach ($patterns as $pattern)
                        <option value="{{ $pattern->id }}" @selected(old('rhythm_pattern_id') == $pattern->id)>{{ $pattern->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="dash-label" for="title">Title *</label>
                <input id="title" name="title" required value="{{ old('title') }}" class="dash-input" placeholder="e.g. Ode to Joy — first 8 notes, perfectly">
            </div>
            <div class="sm:col-span-2">
                <label class="dash-label" for="instructions">Instructions</label>
                <textarea id="instructions" name="instructions" rows="2" class="dash-input" placeholder="Slow practice with the metronome at 80 BPM…">{{ old('instructions') }}</textarea>
            </div>
        </div>
        <button type="submit" class="btn-primary mt-4">Assign homework</button>
    </form>

    <div class="dash-card mt-6 overflow-x-auto">
        @if ($homework->isEmpty())
            <p class="text-sm text-zinc-400">No homework assigned yet.</p>
        @else
            <table class="dash-table">
                <thead><tr><th>Student</th><th>Homework</th><th>Due</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @foreach ($homework as $item)
                        <tr>
                            <td class="font-medium text-white">{{ $item->student->name }}</td>
                            <td>
                                {{ $item->title }}<br>
                                <span class="text-xs text-zinc-500">
                                    @if ($item->song) Song: {{ $item->song->title }} @endif
                                    @if ($item->rhythmPattern) Pattern: {{ $item->rhythmPattern->name }} @endif
                                    @if ($item->instructions) · {{ $item->instructions }} @endif
                                </span>
                            </td>
                            <td>{{ $item->due_date?->format('d M Y') ?? '—' }}</td>
                            <td><span class="rounded-full px-2.5 py-1 text-xs font-semibold capitalize {{ $item->status === 'completed' ? 'bg-emerald-400/20 text-emerald-300' : 'bg-amber-400/20 text-amber-300' }}">{{ $item->status }}</span></td>
                            <td>
                                <div class="flex gap-2">
                                    <form method="POST" action="{{ route('institute.homework.toggle', $item->id) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn-ghost">{{ $item->status === 'completed' ? 'Re-open' : 'Mark done' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('institute.homework.destroy', $item->id) }}" onsubmit="return confirm('Delete this homework?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-ghost">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="mt-4">{{ $homework->links() }}</div>
        @endif
    </div>
@endsection
