@extends('layouts.institute')

@section('content')
    <h1 class="font-display text-2xl font-black text-white">Batches</h1>
    <p class="mt-1 text-sm text-zinc-400">Create one batch per class group, with teacher and schedule notes.</p>

    <form method="POST" action="{{ $editing ? route('institute.batches.update', $editing->id) : route('institute.batches.store') }}" class="dash-card mt-6">
        @csrf
        @if ($editing) @method('PUT') @endif
        <h2 class="font-semibold text-white">{{ $editing ? 'Edit batch' : 'Create a new batch' }}</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label class="dash-label" for="name">Batch name *</label>
                <input id="name" name="name" required value="{{ old('name', $editing->name ?? '') }}" class="dash-input" placeholder="e.g. Weekend Guitar Beginners">
            </div>
            <div>
                <label class="dash-label" for="teacher_name">Teacher</label>
                <input id="teacher_name" name="teacher_name" value="{{ old('teacher_name', $editing->teacher_name ?? '') }}" class="dash-input">
            </div>
            <div>
                <label class="dash-label" for="schedule_note">Schedule note</label>
                <input id="schedule_note" name="schedule_note" value="{{ old('schedule_note', $editing->schedule_note ?? '') }}" class="dash-input" placeholder="Sat–Sun 11am">
            </div>
            <div>
                <label class="dash-label" for="capacity">Capacity</label>
                <input id="capacity" name="capacity" type="number" min="1" max="500" value="{{ old('capacity', $editing->capacity ?? '') }}" class="dash-input">
            </div>
        </div>
        <div class="mt-4 flex gap-2">
            <button type="submit" class="btn-primary">{{ $editing ? 'Save changes' : 'Create batch' }}</button>
            @if ($editing)
                <a href="{{ route('institute.batches') }}" class="btn-ghost">Cancel</a>
            @endif
        </div>
    </form>

    <div class="dash-card mt-6 overflow-x-auto">
        @if ($batches->isEmpty())
            <p class="text-sm text-zinc-400">No batches yet — create your first batch with the form above.</p>
        @else
            <table class="dash-table">
                <thead><tr><th>Batch</th><th>Teacher</th><th>Schedule</th><th>Students</th><th></th></tr></thead>
                <tbody>
                    @foreach ($batches as $batch)
                        <tr>
                            <td class="font-medium text-white">{{ $batch->name }}</td>
                            <td>{{ $batch->teacher_name ?? '—' }}</td>
                            <td>{{ $batch->schedule_note ?? '—' }}</td>
                            <td>{{ $batch->students_count }}@if ($batch->capacity) / {{ $batch->capacity }} @endif</td>
                            <td>
                                <div class="flex gap-2">
                                    <a href="{{ route('institute.batches') }}?edit={{ $batch->id }}" class="btn-ghost">Edit</a>
                                    <form method="POST" action="{{ route('institute.batches.destroy', $batch->id) }}" onsubmit="return confirm('Delete this batch? Students will remain, but their batch will be cleared.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-ghost">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
