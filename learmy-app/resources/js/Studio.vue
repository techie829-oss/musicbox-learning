<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { CalendarCheck, GraduationCap, Sparkles } from 'lucide-vue-next';
import BeatVisualizer from './components/BeatVisualizer.vue';
import InstrumentStage from './components/InstrumentStage.vue';
import AiMicTuner from './components/AiMicTuner.vue';
import AiTutorCoach from './components/AiTutorCoach.vue';
import SongLibrary from './components/SongLibrary.vue';
import RhythmPatternTrainer from './components/RhythmPatternTrainer.vue';
import PracticeStreak from './components/PracticeStreak.vue';
import MusicVisualizer3D from './components/MusicVisualizer3D.vue';
import WaveBanner3D from './components/WaveBanner3D.vue';
import { fetchSongBySlug } from './lib/api.js';

// Shared studio state:
const bpm = ref(112);
const timeSignature = ref('4/4');
const lastPlayed = ref(null);
const targetNote = ref(null);
const currentInstrument = ref('Piano');
const songLesson = ref(null);
const selectedSongSlug = ref(null);
const streakRefreshKey = ref(0);
const streakDays = ref(0);

function normalizeSongLesson(song) {
    return {
        id: `song-${song.slug}`,
        songId: song.id,
        title: song.title,
        subtitle: [song.artist, song.category].filter(Boolean).join(' · '),
        description:
            song.source_note ||
            `Learn “${song.title}” step by step — follow the target note on the Instrument Stage.`,
        notes: (song.melody ?? []).map((note) => ({
            note: note.note,
            label: note.label,
            sargam: note.sargam ?? null,
            beats: note.beats ?? 1,
        })),
    };
}

function onSelectSong(song, { scroll = true } = {}) {
    if (!song?.melody?.length) return;
    selectedSongSlug.value = song.slug;
    songLesson.value = normalizeSongLesson(song);
    if (scroll) {
        requestAnimationFrame(() => {
            document.querySelector('#ai-tutor')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }
}

function onPracticeLogged() {
    streakRefreshKey.value += 1;
}

function onStreakUpdate(streak) {
    streakDays.value = streak?.streak_days ?? 0;
}

const instituteBrand = ref(null);

let revealObserver = null;

onMounted(async () => {
    // Scroll-reveal for sections below the fold.
    revealObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-revealed');
                revealObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.08 });
    document.querySelectorAll('[data-reveal]').forEach((el) => revealObserver.observe(el));

    // Single-institution branding (name/logo on the Studio header).
    try {
        const res = await fetch('/api/institute', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
        if (res.ok) {
            const data = await res.json();
            if (data.single_mode && data.institute) {
                instituteBrand.value = data.institute;
                document.title = `${data.institute.name} — AI Music Studio`;
            }
        }
    } catch {
        // Keep the default Learmy branding.
    }

    // Deep link from SEO song pages: /studio?song=ode-to-joy
    const slug = new URLSearchParams(window.location.search).get('song');
    if (!slug) return;
    try {
        const song = await fetchSongBySlug(slug);
        if (song) onSelectSong(song, { scroll: false });
    } catch {
        // Library section will surface API errors; ignore deep-link failures.
    }
});

onUnmounted(() => {
    revealObserver?.disconnect();
});

function onNotePlayed(payload) {
    // New object identity each time so the coach's watcher always fires.
    lastPlayed.value = { ...payload, time: Date.now() + Math.random() };
}

function onTargetChange(note) {
    targetNote.value = note;
}

function onInstrumentChange(name) {
    currentInstrument.value = name;
}
</script>

<template>
    <div class="relative min-h-screen overflow-x-clip bg-ink text-cream">
        <!-- Stage-light ambience + staff lines -->
        <div class="pointer-events-none absolute inset-0" aria-hidden="true">
            <div class="absolute -top-40 left-1/2 h-[34rem] w-[60rem] -translate-x-1/2 rounded-full bg-violet-700/25 blur-[120px]" />
            <div class="absolute top-24 -left-40 h-96 w-96 rounded-full bg-amber-500/15 blur-[100px]" />
            <div class="absolute top-64 -right-40 h-96 w-96 rounded-full bg-fuchsia-600/10 blur-[100px]" />
            <div class="music-lines absolute inset-x-0 top-0 h-[42rem]" />
        </div>

        <header class="sticky top-0 z-40 border-b border-white/10 bg-ink/85 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <div class="flex items-center gap-3">
                    <img
                        v-if="instituteBrand?.logo_url"
                        :src="instituteBrand.logo_url"
                        :alt="`${instituteBrand.name} logo`"
                        class="h-10 w-10 rounded-2xl object-cover shadow-lg"
                    />
                    <span
                        v-else
                        class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-gold via-amber-500 to-violet-600 shadow-lg shadow-amber-500/30"
                    >
                        <GraduationCap class="h-5 w-5 text-white" />
                    </span>
                    <div>
                        <p class="leading-tight font-bold text-white">
                            <template v-if="instituteBrand">{{ instituteBrand.name }}</template>
                            <template v-else>Learmy <span class="text-amber-400">AI Music Studio</span></template>
                        </p>
                        <p class="text-xs text-zinc-400">
                            {{ instituteBrand?.tagline || 'Piano · Guitar · Violin · Drums with an AI tutor' }}
                        </p>
                    </div>
                </div>
                <a
                    href="#ai-tutor"
                    class="hidden items-center gap-2 rounded-full bg-violet-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-violet-500 sm:inline-flex"
                >
                    <CalendarCheck class="h-4 w-4" />
                    Book Free Demo Class
                </a>
            </div>
        </header>

        <main class="relative mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6">
            <div class="flex flex-wrap items-center justify-between gap-6">
                <div class="max-w-2xl">
                    <p class="text-[11px] font-bold tracking-[0.3em] text-amber-400 uppercase">Now spinning · Practice Session</p>
                    <h1 class="font-display mt-2 text-4xl leading-[1.05] font-black text-white sm:text-5xl">
                        Your practice <em class="gold-text font-bold italic">studio</em>
                    </h1>
                    <p class="mt-3 max-w-xl text-[15px] leading-relaxed text-zinc-400">
                        Pick a trending song, warm up with the metronome, copy its rhythm pattern, play the
                        Instrument Stage, check your tuning with the mic tuner — then finish the lesson in the AI Tutor Coach.
                    </p>
                    <div class="mt-4 space-y-2">
                        <PracticeStreak :refresh-key="streakRefreshKey" @update="onStreakUpdate" />
                        <p class="inline-flex items-center gap-1.5 rounded-full border border-amber-400/40 bg-amber-400/10 px-3 py-1.5 text-xs font-semibold text-amber-200">
                            <Sparkles class="h-3.5 w-3.5" />
                            AI scoring is live — finish a lesson for your report card
                        </p>
                    </div>
                </div>

                <!-- Three.js vinyl + audio-reactive bars + floating notes -->
                <div class="flex shrink-0 flex-col items-center gap-2" aria-hidden="true">
                    <div class="h-44 w-44 sm:h-56 sm:w-56 xl:h-64 xl:w-64">
                        <MusicVisualizer3D />
                    </div>
                    <div class="eq">
                        <span /><span /><span /><span /><span /><span /><span />
                    </div>
                </div>
            </div>

            <!-- Musical ticker -->
            <div class="marquee rounded-full border border-amber-400/20 bg-white/[0.03] py-2.5" aria-hidden="true">
                <div class="marquee-track font-display text-sm font-bold tracking-[0.2em] text-amber-200/90 uppercase">
                    <div v-for="copy in [0, 1]" :key="copy" class="flex items-center gap-12 pr-12">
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

            <SongLibrary data-reveal :selected-slug="selectedSongSlug" @select-song="onSelectSong" />

            <div data-reveal>
                <WaveBanner3D />
            </div>

            <div data-reveal class="grid items-start gap-6 xl:grid-cols-2">
                <BeatVisualizer v-model:bpm="bpm" v-model:time-signature="timeSignature" />
                <RhythmPatternTrainer :bpm="bpm" @practice-logged="onPracticeLogged" />
            </div>

            <InstrumentStage
                data-reveal
                :highlight-note="targetNote"
                @note-played="onNotePlayed"
                @instrument-change="onInstrumentChange"
            />

            <div data-reveal class="grid items-start gap-6 xl:grid-cols-5">
                <div class="xl:col-span-2">
                    <AiMicTuner />
                </div>
                <div id="ai-tutor" class="scroll-mt-24 xl:col-span-3">
                    <AiTutorCoach
                        :last-played="lastPlayed"
                        :bpm="bpm"
                        :time-signature="timeSignature"
                        :instrument="currentInstrument"
                        :song-lesson="songLesson"
                        :streak-days="streakDays"
                        @target-change="onTargetChange"
                        @practice-logged="onPracticeLogged"
                    />
                </div>
            </div>
        </main>

        <footer class="border-t border-white/10 py-6">
            <p class="mx-auto max-w-7xl px-4 text-center text-xs text-zinc-500 sm:px-6">
                Learmy AI Music Studio — practise a little every day. Your demo-class bookings are saved locally via the Learmy API.
            </p>
        </footer>
    </div>
</template>
