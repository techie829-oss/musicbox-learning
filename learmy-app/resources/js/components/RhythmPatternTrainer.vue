<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import * as Tone from 'tone';
import { ArrowDown, ArrowUp, Ear, Play, Square, Target } from 'lucide-vue-next';
import { fetchRhythmPatterns } from '../lib/api.js';
import { logPractice } from '../lib/practice.js';

const props = defineProps({
    bpm: { type: Number, default: 100 },
});

const emit = defineEmits(['practice-logged']);

const FALLBACK_PATTERNS = [
    {
        slug: 'pop-d-du-udu', name: 'Pop · D-DU-UDU', genre: 'Pop / Bollywood',
        time_signature: '4/4', bpm_default: 96, difficulty: 'beginner',
        steps: [
            { action: 'accent', label: 'D' }, { action: 'rest', label: '·' }, { action: 'down', label: 'D' }, { action: 'up', label: 'U' },
            { action: 'rest', label: '·' }, { action: 'up', label: 'U' }, { action: 'down', label: 'D' }, { action: 'up', label: 'U' },
        ],
    },
    {
        slug: 'keherwa-8-beat', name: 'Keherwa 8-Beat', genre: 'Indian',
        time_signature: '4/4', bpm_default: 110, difficulty: 'intermediate',
        steps: [
            { action: 'accent', label: 'Dha' }, { action: 'up', label: 'Ge' }, { action: 'down', label: 'Na' }, { action: 'up', label: 'Ti' },
            { action: 'accent', label: 'Na' }, { action: 'mute', label: 'Ke' }, { action: 'down', label: 'Dhi' }, { action: 'up', label: 'Na' },
        ],
    },
];

const patterns = ref([]);
const selectedSlug = ref(null);
const pattern = computed(() => patterns.value.find((p) => p.slug === selectedSlug.value) ?? patterns.value[0] ?? null);

const phase = ref('idle'); // idle | demo | copy
const currentGlobal = ref(-1);
const results = ref(null); // {accuracy, rhythm, perCycle: boolean[][]}
const padFlash = ref('');

const CYCLES = 2;
const isRunning = computed(() => phase.value !== 'idle');
const totalGlobals = computed(() => (pattern.value ? pattern.value.steps.length * CYCLES : 0));
const currentStepIdx = computed(() =>
    currentGlobal.value >= 0 && pattern.value ? currentGlobal.value % pattern.value.steps.length : -1,
);

const ACTION_STYLES = {
    accent: 'border-amber-300 bg-amber-400 text-zinc-950',
    down: 'border-violet-400 bg-violet-600/70 text-white',
    up: 'border-cyan-400 bg-cyan-600/60 text-white',
    mute: 'border-zinc-500 bg-zinc-700/70 text-zinc-200',
    rest: 'border-white/10 bg-white/[0.04] text-zinc-500',
};

// --- Scheduler (own look-ahead clock, like the cwilso/metronome reference:
// schedule ~0.12s ahead, render steps from a queue when their time arrives).
// Deliberately independent of Tone.Transport so the metronome can run too.
let runToken = 0;
let schedTimer = null;
let drawRaf = null;
let scheduleQueue = [];
let stepWindows = []; // {start,end} in performance.now() ms, per global step
let userTaps = new Map(); // global step -> 'down' | 'up'
let runStartedAt = 0;
let loggedThisRun = false;

let downSynth = null;
let accentSynth = null;
let upSynth = null;
let muteSynth = null;

function ensureSynths() {
    if (downSynth) return;
    downSynth = new Tone.NoiseSynth({ noise: { type: 'pink' }, envelope: { attack: 0.002, decay: 0.09, sustain: 0 } }).toDestination();
    downSynth.volume.value = -12;
    accentSynth = new Tone.MembraneSynth({ pitchDecay: 0.03, octaves: 4 }).toDestination();
    accentSynth.volume.value = -14;
    upSynth = new Tone.NoiseSynth({ noise: { type: 'white' }, envelope: { attack: 0.001, decay: 0.05, sustain: 0 } }).toDestination();
    upSynth.volume.value = -18;
    const muteFilter = new Tone.Filter(700, 'lowpass').toDestination();
    muteSynth = new Tone.NoiseSynth({ noise: { type: 'brown' }, envelope: { attack: 0.001, decay: 0.04, sustain: 0 } }).connect(muteFilter);
    muteSynth.volume.value = -16;
}

function playStepSound(action, time) {
    if (action === 'accent') {
        accentSynth.triggerAttackRelease('C2', '16n', time, 0.9);
        downSynth.triggerAttackRelease('32n', time, 0.7);
    } else if (action === 'down') {
        downSynth.triggerAttackRelease('32n', time, 0.6);
    } else if (action === 'up') {
        upSynth.triggerAttackRelease('32n', time, 0.5);
    } else if (action === 'mute') {
        muteSynth.triggerAttackRelease('32n', time, 0.5);
    }
}

function stopTimers() {
    clearInterval(schedTimer);
    schedTimer = null;
    cancelAnimationFrame(drawRaf);
    drawRaf = null;
}

function stopRun() {
    runToken += 1;
    stopTimers();
    phase.value = 'idle';
    currentGlobal.value = -1;
    scheduleQueue = [];
}

function drawLoop(token) {
    drawRaf = requestAnimationFrame(() => {
        if (token !== runToken) return;
        const nowMs = performance.now();
        while (scheduleQueue.length && scheduleQueue[0].atPerf <= nowMs) {
            const item = scheduleQueue.shift();
            currentGlobal.value = item.global;
            stepWindows[item.global] = {
                start: item.atPerf,
                end: item.atPerf + (60000 / props.bpm / 2),
            };
            const isLast = item.global === totalGlobals.value - 1;
            if (isLast) {
                setTimeout(() => {
                    if (token !== runToken) return;
                    if (phase.value === 'demo') {
                        startPhase('copy', token);
                    } else if (phase.value === 'copy') {
                        finishCopy();
                    }
                }, 250);
            }
        }
        if (token === runToken) drawLoop(token);
    });
}

async function startPhase(nextPhase, token = null) {
    if (!pattern.value) return;
    await Tone.start();
    ensureSynths();
    const myToken = token ?? ++runToken;
    stopTimers();
    scheduleQueue = [];
    stepWindows = [];
    if (nextPhase === 'copy') {
        userTaps = new Map();
        results.value = null;
    }
    phase.value = nextPhase;
    currentGlobal.value = -1;
    if (nextPhase === 'demo') {
        runStartedAt = performance.now();
        loggedThisRun = false;
    }

    let nextGlobal = 0;
    // Wall-clock scheduling: visuals and scoring must flow even if the
    // AudioContext is suspended (autoplay policy / headless capture).
    // Sounds are still placed on Tone's timeline via the perf offset.
    let nextStepPerf = performance.now() + 180;
    const steps = pattern.value.steps;
    const stepDurMs = () => 60000 / props.bpm / 2; // 8th notes

    schedTimer = setInterval(() => {
        if (myToken !== runToken) return;
        const nowPerf = performance.now();
        while (nextStepPerf < nowPerf + 150 && nextGlobal < totalGlobals.value) {
            const action = steps[nextGlobal % steps.length].action;
            if (action !== 'rest') {
                const offsetSec = Math.max(0, (nextStepPerf - nowPerf) / 1000);
                playStepSound(action, Tone.now() + offsetSec);
            }
            scheduleQueue.push({ global: nextGlobal, atPerf: nextStepPerf });
            nextStepPerf += stepDurMs();
            nextGlobal += 1;
        }
    }, 25);

    drawLoop(myToken);
}

async function startListenThenCopy() {
    results.value = null;
    userTaps = new Map();
    await startPhase('demo');
}

function tap(action) {
    padFlash.value = action;
    setTimeout(() => (padFlash.value = ''), 140);
    if (phase.value !== 'copy') return;

    const now = performance.now();
    let best = -1;
    let bestDist = Infinity;
    stepWindows.forEach((win, idx) => {
        if (!win) return;
        const tol = 110;
        if (now >= win.start - tol && now <= win.end + tol) {
            const dist = Math.abs(now - win.start);
            if (dist < bestDist) {
                bestDist = dist;
                best = idx;
            }
        }
    });
    if (best >= 0) userTaps.set(best, action);
}

function expectedFamily(action) {
    if (action === 'accent' || action === 'down') return 'down';
    if (action === 'up') return 'up';
    return 'silent'; // mute | rest — correct when the student does NOT tap
}

function finishCopy() {
    const steps = pattern.value.steps;
    const perCycle = [];
    let matched = 0;

    for (let cycle = 0; cycle < CYCLES; cycle++) {
        const row = [];
        for (let i = 0; i < steps.length; i++) {
            const global = cycle * steps.length + i;
            const expected = expectedFamily(steps[i].action);
            const tapped = userTaps.get(global) ?? null;
            const ok = expected === 'silent' ? tapped === null : tapped === expected;
            row.push(ok);
            if (ok) matched += 1;
        }
        perCycle.push(row);
    }

    const accuracy = totalGlobals.value ? Math.round((matched / totalGlobals.value) * 100) : 0;
    // Rhythm = % of sounded (non-rest) steps the student hit in time
    // (a tap only registers inside the step window ±110ms).
    let sounded = 0;
    let soundedHit = 0;
    for (let g = 0; g < totalGlobals.value; g++) {
        if (expectedFamily(steps[g % steps.length].action) !== 'silent') {
            sounded += 1;
            if (userTaps.has(g)) soundedHit += 1;
        }
    }
    const rhythm = sounded ? Math.round((soundedHit / sounded) * 100) : accuracy;

    results.value = { accuracy, rhythm, perCycle };
    phase.value = 'idle';
    currentGlobal.value = -1;
    runToken += 1;
    stopTimers();

    if (!loggedThisRun && pattern.value?.id) {
        loggedThisRun = true;
        const duration = Math.round((performance.now() - runStartedAt) / 1000);
        logPractice({
            activity_type: 'rhythm-pattern',
            rhythm_pattern_id: pattern.value.id,
            accuracy,
            rhythm_score: rhythm,
            duration_seconds: duration,
        }).then((res) => {
            if (res) emit('practice-logged', res.streak);
        });
    }
}

function onKeyDown(event) {
    if (phase.value !== 'copy') return;
    const tag = event.target?.tagName;
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        tap('down');
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        tap('up');
    }
}

function stepResultClass(stepIdx) {
    if (!results.value) return '';
    const hits = results.value.perCycle.filter((row) => row[stepIdx]).length;
    if (expectedFamily(pattern.value.steps[stepIdx].action) === 'silent') {
        return hits === CYCLES ? 'ring-2 ring-emerald-400' : 'ring-2 ring-rose-400';
    }
    if (hits === CYCLES) return 'ring-2 ring-emerald-400';
    if (hits === 1) return 'ring-2 ring-amber-400';
    return 'ring-2 ring-rose-400';
}

onMounted(async () => {
    window.addEventListener('keydown', onKeyDown);
    try {
        const fetched = await fetchRhythmPatterns();
        patterns.value = fetched.length ? fetched : FALLBACK_PATTERNS;
    } catch {
        patterns.value = FALLBACK_PATTERNS;
    }
    selectedSlug.value = patterns.value[0]?.slug ?? null;
});

onUnmounted(() => {
    window.removeEventListener('keydown', onKeyDown);
    stopRun();
    [downSynth, accentSynth, upSynth, muteSynth].forEach((s) => s?.dispose());
});
</script>

<template>
    <section class="rounded-3xl border border-white/10 bg-white/[0.04] p-5 shadow-xl backdrop-blur sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="flex items-center gap-2 font-display text-lg font-semibold text-white">
                    <Target class="h-5 w-5 text-amber-400" />
                    Rhythm Pattern Trainer
                </h2>
                <p class="mt-1 text-sm text-zinc-400">
                    Listen to the pattern, then copy it — tap <span class="font-semibold text-zinc-200">DOWN</span>/<span class="font-semibold text-zinc-200">UP</span> on the beats (or ↑ / ↓ keys).
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="rounded-full border border-white/12 px-3 py-1.5 text-xs font-semibold text-zinc-300">{{ bpm }} BPM</span>
                <button
                    v-if="!isRunning"
                    type="button"
                    class="inline-flex items-center gap-2 rounded-full bg-violet-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-violet-500"
                    @click="startListenThenCopy"
                >
                    <Ear class="h-4 w-4" /> Listen, then copy
                </button>
                <button
                    v-else
                    type="button"
                    class="inline-flex items-center gap-2 rounded-full bg-rose-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-400"
                    @click="stopRun"
                >
                    <Square class="h-4 w-4" /> Stop
                </button>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap gap-2" role="group" aria-label="Rhythm patterns">
            <button
                v-for="p in patterns"
                :key="p.slug"
                type="button"
                class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                :class="selectedSlug === p.slug ? 'bg-violet-600 text-white' : 'border border-white/12 text-zinc-300 hover:bg-white/10'"
                :aria-pressed="selectedSlug === p.slug"
                :disabled="isRunning"
                @click="selectedSlug = p.slug; results = null"
            >
                {{ p.name }}
            </button>
        </div>

        <template v-if="pattern">
            <p class="mt-3 text-sm text-zinc-400">
                <span class="font-medium text-zinc-200">{{ pattern.name }}</span> · {{ pattern.genre }} · {{ pattern.time_signature }}
                <span v-if="pattern.description">— {{ pattern.description }}</span>
            </p>

            <p v-if="phase === 'demo'" class="mt-3 inline-flex items-center gap-2 rounded-full bg-fuchsia-500/15 px-3 py-1.5 text-xs font-bold text-fuchsia-300">
                <Ear class="h-3.5 w-3.5" /> Listening… copy phase starts next loop
            </p>
            <p v-else-if="phase === 'copy'" class="mt-3 inline-flex animate-pulse items-center gap-2 rounded-full bg-amber-400/15 px-3 py-1.5 text-xs font-bold text-amber-300">
                Your turn — copy the pattern on the pads!
              </p>

            <div class="mt-4 flex flex-wrap gap-2" aria-label="Pattern steps">
                <div
                    v-for="(step, idx) in pattern.steps"
                    :key="idx"
                    class="flex h-16 w-14 flex-col items-center justify-center rounded-xl border text-sm font-bold transition-all duration-100 sm:h-20 sm:w-16"
                    :class="[
                        ACTION_STYLES[step.action] ?? ACTION_STYLES.rest,
                        idx === currentStepIdx && isRunning ? 'scale-110 shadow-[0_0_22px_rgba(255,255,255,0.35)]' : 'opacity-90',
                        stepResultClass(idx),
                    ]"
                >
                    {{ step.label }}
                    <span class="text-[9px] font-semibold tracking-widest uppercase opacity-75">{{ step.action }}</span>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-3">
                <button
                    type="button"
                    class="flex h-20 flex-col items-center justify-center gap-1 rounded-2xl bg-violet-600 text-white shadow-lg transition active:scale-95"
                    :class="[padFlash === 'down' ? 'brightness-150 ring-4 ring-white/70' : 'hover:bg-violet-500']"
                    @pointerdown.prevent="tap('down')"
                >
                    <ArrowDown class="h-6 w-6" />
                    <span class="text-sm font-bold">DOWN strum</span>
                    <span class="text-[10px] opacity-75">key ↓ · D / accent</span>
                </button>
                <button
                    type="button"
                    class="flex h-20 flex-col items-center justify-center gap-1 rounded-2xl bg-cyan-600 text-white shadow-lg transition active:scale-95"
                    :class="[padFlash === 'up' ? 'brightness-150 ring-4 ring-white/70' : 'hover:bg-cyan-500']"
                    @pointerdown.prevent="tap('up')"
                >
                    <ArrowUp class="h-6 w-6" />
                    <span class="text-sm font-bold">UP strum</span>
                    <span class="text-[10px] opacity-75">key ↑ · U</span>
                </button>
            </div>

            <div v-if="results" class="mt-4 rounded-2xl border border-white/10 bg-black/30 p-4" role="status">
                <div class="flex flex-wrap items-center gap-6">
                    <div>
                        <p class="text-2xl font-black text-white tabular-nums">{{ results.accuracy }}%</p>
                        <p class="text-[10px] tracking-widest text-zinc-500 uppercase">Pattern accuracy</p>
                    </div>
                    <div>
                        <p class="text-2xl font-black text-white tabular-nums">{{ results.rhythm }}%</p>
                        <p class="text-[10px] tracking-widest text-zinc-500 uppercase">Rhythm (in-time hits)</p>
                    </div>
                    <p class="text-sm text-zinc-400">
                        <span class="text-emerald-300">Green</span> = both loops right · <span class="text-amber-300">Amber</span> = one loop · <span class="text-rose-300">Red</span> = missed. Muted/rest steps score when you stay silent.
                    </p>
                </div>
            </div>
        </template>
        <p v-else class="mt-4 text-sm text-zinc-400">Loading rhythm patterns…</p>
    </section>
</template>
