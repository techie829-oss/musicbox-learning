@extends('layouts.institute')

@section('content')
    <h1 class="font-display text-2xl font-black text-white">Welcome back, {{ $institute->name }}</h1>
    <p class="mt-1 text-sm text-zinc-400">Today at a glance — new leads and active practice.</p>

    @php
        $cards = [
            ['label' => 'New leads', 'value' => $stats['leads_new']],
            ['label' => 'Demo booked', 'value' => $stats['leads_demo_booked']],
            ['label' => 'Converted students', 'value' => $stats['leads_converted']],
            ['label' => 'Active students', 'value' => $stats['students_active']],
            ['label' => 'Batches', 'value' => $stats['batches']],
            ['label' => 'Homework pending', 'value' => $stats['homework_pending']],
            ['label' => 'Homework overdue', 'value' => $stats['homework_overdue']],
            ['label' => 'Practice sessions (7 days)', 'value' => $stats['practice_sessions_7d']],
        ];
    @endphp

    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($cards as $card)
            <div class="dash-card">
                <p class="text-3xl font-black text-white tabular-nums" style="color: var(--primary)">{{ $card['value'] }}</p>
                <p class="mt-1 text-xs font-semibold tracking-widest text-zinc-400 uppercase">{{ $card['label'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="dash-card mt-6">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-white">Latest leads</h2>
            <a href="{{ route('institute.leads') }}" class="btn-ghost">View all leads</a>
        </div>
        @if ($recentLeads->isEmpty())
            <p class="mt-3 text-sm text-zinc-400">No leads yet. Your first booking from the Studio demo form will appear here.</p>
        @else
            <div class="mt-3 overflow-x-auto">
                <table class="dash-table">
                    <thead><tr><th>Name</th><th>Contact</th><th>Instrument</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($recentLeads as $lead)
                            <tr>
                                <td class="font-medium text-white">{{ $lead->name }}</td>
                                <td>{{ $lead->email ?? $lead->phone }}</td>
                                <td>{{ $lead->instrument ?? '—' }}</td>
                                <td><span class="rounded-full bg-white/10 px-2.5 py-1 text-xs font-semibold capitalize">{{ str_replace('_', ' ', $lead->status) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
