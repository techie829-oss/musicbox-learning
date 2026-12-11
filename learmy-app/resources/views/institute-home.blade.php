@php
    $initials = collect(explode(' ', trim($institute->name)))->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('');
    $instruments = [
        ['Piano', 'Grand-style keys with falling-notes guidance and live AI scoring.'],
        ['Synth Keyboard', 'Electronic sounds for modern songs and film music practice.'],
        ['Acoustic Guitar', 'Strings, strumming patterns and one-tap chords — C, G, Am, F and more.'],
        ['Violin', 'Hold-to-bow practice with pitch feedback from the mic tuner.'],
        ['Drums', '6-pad kit with rhythm patterns to copy and groove along.'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $institute->name }} — Music Classes Online | Learmy AI Music Studio</title>
        <meta name="description" content="{{ $institute->name }}: learn piano, guitar, violin and drums with trending songs, sargam, rhythm patterns and an AI tutor. Book a free demo class today.">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,800;1,9..144,700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/landing.js'])
    </head>
    <body class="min-h-screen bg-[#0d0a14] text-zinc-100 antialiased" style="--primary: {{ $institute->primary_color }}">
        <header class="sticky top-0 z-40 border-b border-white/10 bg-[#0d0a14]/90 backdrop-blur">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
                <a href="/" class="flex items-center gap-3">
                    @if (!empty($institute->logo_url))
                        <img src="{{ $institute->logo_url }}" alt="{{ $institute->name }} logo" class="h-10 w-10 rounded-2xl object-cover">
                    @else
                        <span class="flex h-10 w-10 items-center justify-center rounded-2xl text-sm font-black text-white" style="background: var(--primary)">{{ $initials }}</span>
                    @endif
                    <span>
                        <span class="block leading-tight font-bold text-white">{{ $institute->name }}</span>
                        <span class="block text-xs text-zinc-400">{{ $institute->tagline ?? 'Music classes with AI practice' }}</span>
                    </span>
                </a>
                <nav class="flex items-center gap-2 text-sm">
                    <a href="#instruments" class="hidden px-3 py-2 text-zinc-300 hover:text-white sm:block">Instruments</a>
                    <a href="#songs" class="hidden px-3 py-2 text-zinc-300 hover:text-white sm:block">Songs</a>
                    <a href="/account/login" class="hidden px-3 py-2 text-zinc-300 hover:text-white sm:block">Student Login</a>
                    <a href="#demo" class="rounded-full px-4 py-2 font-semibold text-white hover:brightness-125" style="background: var(--primary)">Book Free Demo</a>
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 sm:px-6">
            <section class="relative overflow-hidden rounded-b-[2.5rem] px-4 py-14 text-center sm:py-20" style="background: radial-gradient(ellipse at top, color-mix(in srgb, var(--primary) 38%, transparent), transparent 65%)">
                <div class="music-lines pointer-events-none absolute inset-0" aria-hidden="true"></div>
                <div class="pointer-events-none absolute top-10 -right-16 hidden opacity-80 md:block" aria-hidden="true">
                    <div class="vinyl-disc relative flex h-52 w-52 items-center justify-center">
                        <div class="flex h-24 w-24 items-center justify-center rounded-full" style="background: var(--primary)">
                            <div class="h-4 w-4 rounded-full bg-[#0d0a14] ring-2 ring-white/30"></div>
                        </div>
                    </div>
                </div>
                <canvas id="music-3d-canvas" class="pointer-events-none absolute inset-y-0 right-0 h-full w-full opacity-90 md:w-[62%]" aria-hidden="true"></canvas>
                <div class="eq pointer-events-none absolute bottom-8 left-8 hidden md:flex" aria-hidden="true">
                    <span></span><span></span><span></span><span></span><span></span><span></span><span></span>
                </div>
                <p class="relative text-xs font-bold tracking-[0.25em] uppercase" style="color: var(--primary)">Admissions Open · Free Demo Class</p>
                <h1 class="font-display relative mx-auto mt-4 max-w-3xl text-4xl leading-tight font-black text-white sm:text-5xl">Learn to play your favourite song with <em class="gold-text italic">{{ $institute->name }}</em></h1>
                <p class="mx-auto mt-4 max-w-2xl text-zinc-400">
                    Learn piano, guitar, violin and drums with trending songs, sargam notation and rhythm patterns.
                    Every practice session is scored by AI, and your teacher can follow your progress.
                </p>
                <div class="mt-7 flex flex-wrap justify-center gap-3">
                    <a href="#demo" class="rounded-full px-6 py-3.5 font-bold text-white shadow-lg hover:brightness-125" style="background: var(--primary)">Book Free Demo Class</a>
                    <a href="/studio" class="rounded-full border border-white/20 px-6 py-3.5 font-semibold hover:bg-white/10">Try the Studio</a>
                </div>
                @if ($institute->phone)
                    <p class="mt-4 text-sm text-zinc-500">Call / WhatsApp: <a href="tel:{{ preg_replace('/[^+0-9]/', '', $institute->phone) }}" class="font-semibold text-zinc-300 hover:underline">{{ $institute->phone }}</a></p>
                @endif
            </section>

            
            <div class="marquee rounded-full border border-amber-400/20 bg-white/[0.03] py-2.5" aria-hidden="true">
                <div class="marquee-track font-display text-sm font-bold tracking-[0.2em] text-amber-200/90 uppercase">
                    <div class="flex items-center gap-12 pr-12">
                        <span>Piano</span><span class="text-amber-500">♪</span>
                        <span>Guitar</span><span class="text-amber-500">♪</span>
                        <span>Violin</span><span class="text-amber-500">♪</span>
                        <span>Synth</span><span class="text-amber-500">♪</span>
                        <span>Drums</span><span class="text-amber-500">♪</span>
                        <span>Sargam</span><span class="text-amber-500">♪</span>
                        <span>Rhythm Patterns</span><span class="text-amber-500">♪</span>
                        <span>Trending Songs</span><span class="text-amber-500">♪</span>
                    </div>
                    <div class="flex items-center gap-12 pr-12">
                        <span>Piano</span><span class="text-amber-500">♪</span>
                        <span>Guitar</span><span class="text-amber-500">♪</span>
                        <span>Violin</span><span class="text-amber-500">♪</span>
                        <span>Synth</span><span class="text-amber-500">♪</span>
                        <span>Drums</span><span class="text-amber-500">♪</span>
                        <span>Sargam</span><span class="text-amber-500">♪</span>
                        <span>Rhythm Patterns</span><span class="text-amber-500">♪</span>
                        <span>Trending Songs</span><span class="text-amber-500">♪</span>
                    </div>
                </div>
            </div>

            <section data-reveal id="instruments" class="relative scroll-mt-24 overflow-hidden py-10">
                <span class="float-note text-4xl" style="top:1.5rem;right:12%;animation-delay:0s" aria-hidden="true">♪</span>
                <span class="float-note text-3xl" style="top:4rem;left:6%;animation-delay:1.4s" aria-hidden="true">♫</span>
                <span class="float-note text-2xl" style="bottom:2rem;right:22%;animation-delay:2.6s" aria-hidden="true">♪</span>

                <h2 class="font-display text-2xl font-black text-white">Learn 5 Instruments</h2>
                <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    @foreach ($instruments as [$name, $desc])
                        <div class="dash-card">
                            <p class="font-bold text-white">{{ $name }}</p>
                            <p class="mt-1.5 text-sm leading-relaxed text-zinc-400">{{ $desc }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            @if ($songs->isNotEmpty())
                
            <section data-reveal class="py-4">
                <div class="relative h-44 overflow-hidden rounded-3xl border border-amber-400/20 sm:h-52" style="background: linear-gradient(to bottom, #17102a, #0d0a14)">
                    <div class="music-lines absolute inset-0 opacity-70" aria-hidden="true"></div>
                    <div class="eq absolute inset-x-0 bottom-10 justify-center" style="height: 110px" aria-hidden="true">
                        <span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span>
                    </div>
                    <canvas id="music-wave-canvas" class="absolute inset-0 h-full w-full" aria-hidden="true"></canvas>
                    <p class="pointer-events-none absolute bottom-3 left-4 text-[11px] font-bold tracking-[0.25em] text-amber-300/90 uppercase">Live waveform · feel the music</p>
                </div>
            </section>

            <section data-reveal id="songs" class="scroll-mt-24 py-6">
                    <div class="flex items-end justify-between gap-3">
                        <h2 class="font-display text-2xl font-black text-white">Learn Trending Songs</h2>
                        <a href="/studio" class="text-sm font-semibold hover:underline" style="color: var(--primary)">Full library in the Studio →</a>
                    </div>
                    <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($songs as $song)
                            <a href="/songs/{{ $song->slug }}" class="dash-card block transition hover:bg-white/[0.07]">
                                <p class="font-semibold text-white">{{ $song->title }}</p>
                                <p class="mt-0.5 text-xs text-zinc-400">{{ $song->artist }} · {{ $song->language }} · {{ $song->difficulty }}</p>
                                @if ($song->chords)
                                    <p class="mt-2.5 flex flex-wrap gap-1">
                                        @foreach (array_slice($song->chords, 0, 5) as $chord)
                                            <span class="rounded-md bg-white/10 px-1.5 py-0.5 text-[11px] font-bold text-zinc-200">{{ $chord['name'] }}</span>
                                        @endforeach
                                    </p>
                                @endif
                            </a>
                        @endforeach
                    </div>
                    <p class="mt-3 text-sm text-zinc-500">{{ $patternsCount }} rhythm patterns are available in the trainer for copy-practice.</p>
                </section>
            @endif

            <section data-reveal class="grid gap-3 py-8 sm:grid-cols-3">
                <div class="dash-card"><p class="font-bold text-white">1 · Book a free demo class</p><p class="mt-1 text-sm text-zinc-400">Fill the form or call us — our teacher will call you back to confirm your demo time.</p></div>
                <div class="dash-card"><p class="font-bold text-white">2 · Practise in the Studio</p><p class="mt-1 text-sm text-zinc-400">Practise songs at home in the Studio — the AI scores your accuracy and rhythm.</p></div>
                <div class="dash-card"><p class="font-bold text-white">3 · Your teacher tracks progress</p><p class="mt-1 text-sm text-zinc-400">Your practice, homework and streak appear in reports for your teacher and parents.</p></div>
            </section>

            <section data-reveal id="demo" class="scroll-mt-24 py-8">
                <div class="dash-card mx-auto max-w-2xl">
                    <h2 class="font-display text-xl font-black text-white">Book a Free Demo Class</h2>
                    <p class="mt-1 text-sm text-zinc-400">{{ $institute->name }} team will contact you shortly. No card required.</p>

                    <form id="demo-form" class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="dash-label" for="name">Full name *</label>
                            <input id="name" name="name" required class="dash-input">
                        </div>
                        <div>
                            <label class="dash-label" for="phone">Phone / WhatsApp</label>
                            <input id="phone" name="phone" class="dash-input">
                        </div>
                        <div>
                            <label class="dash-label" for="email">Email</label>
                            <input id="email" name="email" type="email" class="dash-input">
                        </div>
                        <div>
                            <label class="dash-label" for="instrument">Instrument</label>
                            <select id="instrument" name="instrument" class="dash-input">
                                <option>Piano</option><option>Guitar</option><option>Violin</option><option>Synth Keyboard</option><option>Drums</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="dash-label" for="preferred_time">Preferred time</label>
                            <select id="preferred_time" name="preferred_time" class="dash-input">
                                <option>Weekday evening</option><option>Weekday morning</option><option>Weekend</option><option>Flexible</option>
                            </select>
                        </div>
                        <p id="demo-msg" class="hidden rounded-xl px-3 py-2 text-sm sm:col-span-2" role="status"></p>
                        <button type="submit" class="btn-primary justify-center sm:col-span-2">Book Free Demo Class</button>
                    </form>
                </div>
            </section>
        </main>

        <footer class="mt-6 border-t border-white/10 py-8">
            <p class="mx-auto max-w-6xl px-4 text-center text-xs text-zinc-500 sm:px-6">
                © {{ date('Y') }} {{ $institute->name }} · <a href="/studio" class="hover:underline">AI Music Studio</a> · <a href="/account/login" class="hover:underline">Student Login</a> · powered by Learmy
            </p>
        </footer>

        <script>
            document.getElementById('demo-form')?.addEventListener('submit', async (event) => {
                event.preventDefault();
                const form = event.target;
                const msg = document.getElementById('demo-msg');
                const data = Object.fromEntries(new FormData(form).entries());
                msg.classList.remove('hidden');
                msg.className = 'rounded-xl px-3 py-2 text-sm border border-white/15 bg-white/5 text-zinc-300 sm:col-span-2';
                msg.textContent = 'Submitting your booking…';
                try {
                    const res = await fetch('/api/leads', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                        body: JSON.stringify({ ...data, source: 'institute-homepage' }),
                    });
                    const payload = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(payload.message || Object.values(payload.errors || {}).flat().join(' ') || 'Booking failed. Please try again.');
                    msg.className = 'rounded-xl px-3 py-2 text-sm border border-emerald-400/40 bg-emerald-400/10 text-emerald-200 sm:col-span-2';
                    msg.textContent = payload.message || 'Demo class booked — we will contact you shortly!';
                    form.reset();
                } catch (error) {
                    msg.className = 'rounded-xl px-3 py-2 text-sm border border-rose-400/40 bg-rose-400/10 text-rose-200 sm:col-span-2';
                    msg.textContent = error.message;
                }
            });
        </script>
    </body>
</html>
