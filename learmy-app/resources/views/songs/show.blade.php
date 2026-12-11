@php
    $metaTitle = $song->title.' Chords, Sargam & Rhythm Pattern — Learmy AI Music Studio';
    $metaDescription = 'Learn '.$song->title.' on guitar or piano: chords ('.collect($song->chords ?? [])->pluck('name')->join(', ').'), sargam/melody notes, rhythm pattern and guided practice with AI feedback.';
    $actionStyles = [
        'accent' => 'bg-amber-400 text-zinc-950 border-amber-300',
        'down' => 'bg-violet-600 text-white border-violet-400',
        'up' => 'bg-cyan-600 text-white border-cyan-400',
        'mute' => 'bg-zinc-700 text-zinc-200 border-zinc-500',
        'rest' => 'bg-white/5 text-zinc-500 border-white/10',
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $metaTitle }}</title>
        <meta name="description" content="{{ $metaDescription }}">
        <meta property="og:title" content="{{ $metaTitle }}">
        <meta property="og:description" content="{{ $metaDescription }}">
        <meta property="og:type" content="music.song">
        <link rel="canonical" href="{{ url('/songs/'.$song->slug) }}">
        <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'MusicComposition',
            'name' => $song->title,
            'byArtist' => $song->artist,
            'inLanguage' => $song->language,
            'genre' => $song->category,
        ], JSON_UNESCAPED_SLASHES) !!}
        </script>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,800;1,9..144,700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-screen bg-[#0b0b12] text-zinc-100 antialiased">
        <header class="border-b border-white/10 bg-[#0b0b12]/90">
            <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-3 sm:px-6">
                <a href="/studio" class="font-bold text-white">Learmy <span class="text-violet-400">AI Music Studio</span></a>
                <a href="/studio#ai-tutor" class="rounded-full bg-violet-600 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-500">Book Free Demo Class</a>
            </div>
        </header>

        <main class="mx-auto max-w-5xl space-y-8 px-4 py-8 sm:px-6">
            <div>
                <p class="text-xs font-semibold tracking-widest text-violet-300 uppercase">{{ $song->category }} · {{ $song->language }}</p>
                <h1 class="mt-2 text-3xl font-black text-white sm:text-4xl">{{ $song->title }}</h1>
                @if ($song->artist)
                    <p class="mt-1 text-zinc-400">{{ $song->artist }}@if ($song->movie) · {{ $song->movie }} @endif</p>
                @endif
                <div class="mt-4 flex flex-wrap gap-2 text-xs font-semibold">
                    <span class="rounded-full border border-white/15 px-3 py-1.5">{{ $song->bpm }} BPM</span>
                    <span class="rounded-full border border-white/15 px-3 py-1.5">{{ $song->time_signature }}</span>
                    <span class="rounded-full border border-white/15 px-3 py-1.5 capitalize">{{ $song->difficulty }}</span>
                    @if ($song->rhythmPattern)
                        <span class="rounded-full border border-violet-400/40 bg-violet-400/10 px-3 py-1.5 text-violet-200">Pattern: {{ $song->rhythmPattern->name }}</span>
                    @endif
                </div>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="/studio?song={{ $song->slug }}" class="rounded-full bg-gradient-to-r from-violet-600 to-fuchsia-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-violet-600/30 hover:brightness-110">▶ Learn this song in the Studio</a>
                    <a href="/studio#ai-tutor" class="rounded-full border border-white/15 px-6 py-3 text-sm font-semibold hover:bg-white/10">Book Free Demo Class</a>
                </div>
            </div>

            @if (!empty($song->chords))
                <section>
                    <h2 class="text-xl font-bold text-white">Chords</h2>
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($song->chords as $chord)
                            <div class="rounded-2xl border border-white/10 bg-white/[0.04] p-4 text-center">
                                <p class="text-2xl font-black text-white">{{ $chord['name'] }}</p>
                                <p class="mt-1 text-xs text-zinc-400">{{ implode(' · ', $chord['notes'] ?? []) }}</p>
                                <p class="mt-1 text-[11px] text-zinc-500">root {{ $chord['root'] ?? '' }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($song->rhythmPattern)
                <section>
                    <h2 class="text-xl font-bold text-white">Rhythm Pattern — {{ $song->rhythmPattern->name }}</h2>
                    <p class="mt-1 text-sm text-zinc-400">{{ $song->rhythmPattern->description }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($song->rhythmPattern->steps as $step)
                            <span class="min-w-14 rounded-xl border px-3 py-2 text-center text-sm font-bold {{ $actionStyles[$step['action']] ?? $actionStyles['rest'] }}">
                                {{ $step['label'] }}
                                <span class="block text-[9px] font-semibold tracking-widest uppercase opacity-70">{{ $step['action'] }}</span>
                            </span>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-zinc-500">Copy this pattern in the Rhythm Pattern Trainer inside the studio — it scores your timing.</p>
                </section>
            @endif

            @if (!empty($song->melody))
                <section>
                    <h2 class="text-xl font-bold text-white">Melody (Western + Sargam)</h2>
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @foreach ($song->melody as $note)
                            <span class="min-w-12 rounded-lg bg-white/[0.06] px-2 py-1.5 text-center text-sm font-semibold text-zinc-200" title="{{ $note['note'] }}">
                                {{ $note['label'] }}
                                @if (!empty($note['sargam']) && $note['sargam'] !== $note['label'])
                                    <span class="block text-[9px] font-medium text-zinc-500">{{ $note['sargam'] }}</span>
                                @endif
                            </span>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($song->source_note)
                <p class="rounded-xl border border-white/10 bg-white/[0.03] px-4 py-3 text-xs leading-relaxed text-zinc-500">{{ $song->source_note }}</p>
            @endif

            @if ($related->isNotEmpty())
                <section>
                    <h2 class="text-xl font-bold text-white">Keep learning</h2>
                    <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                        @foreach ($related as $rel)
                            <li>
                                <a href="/songs/{{ $rel->slug }}" class="flex items-center justify-between rounded-2xl border border-white/10 bg-white/[0.04] px-4 py-3 hover:bg-white/[0.08]">
                                    <span>
                                        <span class="block font-semibold text-white">{{ $rel->title }}</span>
                                        <span class="block text-xs text-zinc-400">{{ $rel->artist }} · {{ $rel->difficulty }}</span>
                                    </span>
                                    <span class="text-violet-300">→</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </main>

        <footer class="border-t border-white/10 py-6">
            <p class="mx-auto max-w-5xl px-4 text-center text-xs text-zinc-500 sm:px-6">Learmy AI Music Studio — learn the song you love, with chords, sargam and rhythm patterns.</p>
        </footer>
    </body>
</html>
