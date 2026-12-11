@extends('layouts.institute')

@section('content')
    <h1 class="font-display text-2xl font-black text-white">Students</h1>
    <p class="mt-1 text-sm text-zinc-400">Add students, assign batches and record parent details.</p>

    <form method="POST" action="{{ $editing ? route('institute.students.update', $editing->id) : route('institute.students.store') }}" class="dash-card mt-6">
        @csrf
        @if ($editing) @method('PUT') @endif
        <h2 class="font-semibold text-white">{{ $editing ? 'Edit student' : 'Add a new student' }}</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label class="dash-label" for="name">Student name *</label>
                <input id="name" name="name" required value="{{ old('name', $editing->name ?? '') }}" class="dash-input">
            </div>
            <div>
                <label class="dash-label" for="batch_id">Batch</label>
                <select id="batch_id" name="batch_id" class="dash-input">
                    <option value="">— no batch —</option>
                    @foreach ($batches as $batch)
                        <option value="{{ $batch->id }}" @selected(old('batch_id', $editing->batch_id ?? null) == $batch->id)>{{ $batch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="dash-label" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $editing->email ?? '') }}" class="dash-input">
            </div>
            <div>
                <label class="dash-label" for="phone">Phone</label>
                <input id="phone" name="phone" value="{{ old('phone', $editing->phone ?? '') }}" class="dash-input">
            </div>
            <div>
                <label class="dash-label" for="parent_name">Parent name</label>
                <input id="parent_name" name="parent_name" value="{{ old('parent_name', $editing->parent_name ?? '') }}" class="dash-input">
            </div>
            <div>
                <label class="dash-label" for="parent_phone">Parent phone / WhatsApp</label>
                <input id="parent_phone" name="parent_phone" value="{{ old('parent_phone', $editing->parent_phone ?? '') }}" class="dash-input">
            </div>
            <div>
                <label class="dash-label" for="instrument">Instrument</label>
                <input id="instrument" name="instrument" value="{{ old('instrument', $editing->instrument ?? '') }}" class="dash-input" placeholder="Piano / Guitar / Violin…">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="dash-label" for="level">Level</label>
                    <select id="level" name="level" class="dash-input">
                        @foreach (['beginner', 'intermediate', 'advanced'] as $level)
                            <option value="{{ $level }}" @selected(old('level', $editing->level ?? 'beginner') === $level)>{{ ucfirst($level) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="dash-label" for="status">Status</label>
                    <select id="status" name="status" class="dash-input">
                        @foreach (['active', 'paused'] as $status)
                            <option value="{{ $status }}" @selected(old('status', $editing->status ?? 'active') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="dash-label" for="enrolled_on">Enrolled on</label>
                <input id="enrolled_on" name="enrolled_on" type="date" value="{{ old('enrolled_on', isset($editing) && $editing->enrolled_on ? $editing->enrolled_on->format('Y-m-d') : '') }}" class="dash-input">
            </div>
            <div>
                <label class="dash-label" for="practice_token">Practice token (from Studio)</label>
                <input id="practice_token" name="practice_token" value="{{ old('practice_token', $editing->practice_token ?? '') }}" class="dash-input" placeholder="Student ke Token from the Studio streak widget">
                <p class="mt-1 text-xs text-zinc-500">Adding the token automatically shows the student home practice (sessions, minutes, streak) in the Parent Report.</p>
            </div>
            <div>
                <label class="dash-label" for="link_student_email">Student login email (account link)</label>
                <input id="link_student_email" name="link_student_email" type="email" value="{{ old('link_student_email', $editing?->user?->email ?? '') }}" class="dash-input" placeholder="student@example.com">
                <p class="mt-1 text-xs text-zinc-500">If the student registered at /account/register/student, enter their email here — practice will link directly to this record.</p>
            </div>
            <div>
                <label class="dash-label" for="link_parent_email">Parent login email (account link)</label>
                <input id="link_parent_email" name="link_parent_email" type="email" value="" class="dash-input" placeholder="parent@example.com">
                <p class="mt-1 text-xs text-zinc-500">If the parent registered at /account/register/parent, enter their email here — this student will appear on their parent dashboard.</p>
            </div>
        </div>
        <div class="mt-4 flex gap-2">
            <button type="submit" class="btn-primary">{{ $editing ? 'Save changes' : 'Add student' }}</button>
            @if ($editing)
                <a href="{{ route('institute.students') }}" class="btn-ghost">Cancel</a>
            @endif
        </div>
    </form>

    <div class="dash-card mt-6 overflow-x-auto">
        @if ($students->isEmpty())
            <p class="text-sm text-zinc-400">No students yet — add one with the form above, or convert a lead from the Leads page.</p>
        @else
            <table class="dash-table">
                <thead><tr><th>Student</th><th>Parent</th><th>Batch</th><th>Instrument / Level</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @foreach ($students as $student)
                        <tr>
                            <td>
                                <span class="font-medium text-white">{{ $student->name }}</span><br>
                                <span class="text-xs text-zinc-500">{{ $student->email ?? $student->phone ?? '' }}</span>
                            </td>
                            <td>{{ $student->parent_name ?? '—' }}<br><span class="text-xs text-zinc-500">{{ $student->parent_phone ?? '' }}</span></td>
                            <td>{{ $student->batch->name ?? '—' }}</td>
                            <td>{{ $student->instrument ?? '—' }} · {{ ucfirst($student->level) }}</td>
                            <td><span class="rounded-full bg-white/10 px-2.5 py-1 text-xs font-semibold capitalize">{{ $student->status }}</span></td>
                            <td>
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('institute.reports.show', $student->id) }}" class="btn-ghost">Report</a>
                                    <a href="{{ route('institute.students') }}?edit={{ $student->id }}" class="btn-ghost">Edit</a>
                                    <form method="POST" action="{{ route('institute.students.destroy', $student->id) }}" onsubmit="return confirm('Delete this student?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-ghost">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="mt-4">{{ $students->links() }}</div>
        @endif
    </div>
@endsection
