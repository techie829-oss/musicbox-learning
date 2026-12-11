@extends('layouts.institute')

@section('content')
    <h1 class="font-display text-2xl font-black text-white">Leads CRM</h1>
    <p class="mt-1 text-sm text-zinc-400">Studio demo bookings appear here. Update the status: New → Demo Booked → Converted. Converting creates a student record.</p>

    <div class="mt-6 space-y-4">
        @forelse ($leads as $lead)
            <article class="dash-card">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-white">{{ $lead->name }}</h2>
                        <p class="mt-0.5 text-sm text-zinc-400">
                            {{ $lead->email ?? '—' }} · {{ $lead->phone ?? '—' }}
                            @if ($lead->instrument) · {{ $lead->instrument }} @endif
                            @if ($lead->preferred_time) · {{ $lead->preferred_time }} @endif
                        </p>
                        <p class="mt-0.5 text-xs text-zinc-500">
                            {{ $lead->lesson ?? 'General enquiry' }} · source: {{ $lead->source ?? 'studio' }} · {{ $lead->created_at->diffForHumans() }}
                            @if ($lead->institute_id) · <span class="text-emerald-300 font-semibold">assigned to your academy</span> @else · <span class="text-amber-300 font-semibold">unassigned</span> @endif
                        </p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-bold capitalize text-white" style="background: var(--primary)">{{ str_replace('_', ' ', $lead->status) }}</span>
                </div>

                @if (! $lead->institute_id)
                    <form method="POST" action="{{ route('institute.leads.claim', $lead->id) }}" class="mt-3">
                        @csrf
                        <button type="submit" class="btn-primary">Assign this lead to my academy</button>
                    </form>
                @endif

                <div class="mt-4 grid gap-4 lg:grid-cols-2">
                    <form method="POST" action="{{ route('institute.leads.status', $lead->id) }}" class="space-y-2">
                        @csrf
                        @method('PATCH')
                        <label class="dash-label">Update status and notes</label>
                        <div class="flex gap-2">
                            <select name="status" class="dash-input">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}" @selected($lead->status === $status)>{{ str_replace('_', ' ', $status) }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn-ghost shrink-0">Save</button>
                        </div>
                        <textarea name="notes" rows="2" class="dash-input" placeholder="Call notes — when you spoke and what was discussed…">{{ $lead->notes }}</textarea>
                    </form>

                    @if ($lead->status !== 'converted')
                        <form method="POST" action="{{ route('institute.leads.convert', $lead->id) }}" class="space-y-2">
                            @csrf
                            <label class="dash-label">Create student (select a batch, optional)</label>
                            <div class="flex gap-2">
                                <select name="batch_id" class="dash-input">
                                    <option value="">— no batch —</option>
                                    @foreach ($batches as $batch)
                                        <option value="{{ $batch->id }}">{{ $batch->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn-ghost shrink-0">Convert to student</button>
                            </div>
                            <p class="text-xs text-zinc-500">Converting adds the lead to Students and sets the status to "Converted".</p>
                        </form>
                    @else
                        <p class="text-sm text-emerald-300">✓ Converted @if ($lead->assignedStudent) — student: {{ $lead->assignedStudent->name }} @endif</p>
                    @endif
                </div>
            </article>
        @empty
            <div class="dash-card"><p class="text-sm text-zinc-400">No leads yet. The first lead from the Studio "Book Free Demo Class" form will appear here.</p></div>
        @endforelse
    </div>

    <div class="mt-6">{{ $leads->links() }}</div>
@endsection
