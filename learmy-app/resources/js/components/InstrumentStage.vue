<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import * as Tone from 'tone';
import { AudioLines, Drum, Guitar, Music2, Piano, Play } from 'lucide-vue-next';
import { buildKeys, noteToMidi } from '../lib/music.js';

const props = defineProps({
    highlightNote: { type: String, default: null },
});

const emit = defineEmits(['note-played', 'instrument-change']);

const INSTRUMENTS = [
    { id: 'piano', name: 'Piano', icon: Piano, blurb: 'Grand-piano style keys, C4–C6' },
    { id: 'synth', name: 'Synth Keyboard', icon: AudioLines, blurb: 'Bright FM synth keys, C4–C6' },
    { id: 'guitar', name: 'Acoustic Guitar', icon: Guitar, blurb: 'Plucked strings &amp; one-tap chords' },
    { id: 'violin', name: 'Violin', icon: Music2, blurb: 'Hold a key to bow the note' },
    { id: 'drums', name: 'Drum Kit', icon: Drum, blurb: '6-pad kit — keys Z X C V B N' },
];

const activeInstrument = ref('piano');
const activeNotes = ref(new Set());
const keys = buildKeys('C4', 'C6');
const whiteKeys = keys.filter((k) => k.isWhite);

// Computer-keyboard mapping for the C4 octave (shown on the keys).
const KEY_TO_NOTE = {
    a: 'C4', w: 'C#4', s: 'D4', e: 'D#4', d: 'E4', f: 'F4', t: 'F#4',
    g: 'G4', y: 'G#4', h: 'A4', u: 'A#4', j: 'B4', k: 'C5', o: 'C#5', l: 'D5', p: 'D#5', ';': 'E5',
};
const NOTE_TO_KEY = Object.fromEntries(Object.entries(KEY_TO_NOTE).map(([k, n]) => [n, k.toUpperCase()]));

const GUITAR_STRINGS = [
    { note: 'E2', label: '6th · E2 (low)' },
    { note: 'A2', label: '5th · A2' },
    { note: 'D3', label: '4th · D3' },
    { note: 'G3', label: '3rd · G3' },
    { note: 'B3', label: '2nd · B3' },
    { note: 'E4', label: '1st · E4 (high)' },
];

const CHORDS = [
    { name: 'C', notes: ['C3', 'E3', 'G3', 'C4'], root: 'C4' },
    { name: 'G', notes: ['G2', 'B2', 'D3', 'G3'], root: 'G3' },
    { name: 'Am', notes: ['A2', 'C3', 'E3', 'A3'], root: 'A3' },
    { name: 'F', notes: ['F2', 'A2', 'C3', 'F3'], root: 'F3' },
    { name: 'Em', notes: ['E2', 'G2', 'B2', 'E3'], root: 'E3' },
    { name: 'D', notes: ['D3', 'F#3', 'A3', 'D4'], root: 'D4' },
];

const DRUM_PADS = [
    { id: 'kick', name: 'Kick', key: 'z', color: 'bg-rose-500/90 hover:bg-rose-500', hint: 'Bass drum thump' },
    { id: 'snare', name: 'Snare', key: 'x', color: 'bg-amber-500/90 hover:bg-amber-500', hint: 'Sharp crack' },
    { id: 'hat', name: 'Closed Hat', key: 'c', color: 'bg-cyan-500/90 hover:bg-cyan-500', hint: 'Tight tick' },
    { id: 'openhat', name: 'Open Hat', key: 'v', color: 'bg-sky-600/90 hover:bg-sky-600', hint: 'Splashy sizzle' },
    { id: 'clap', name: 'Clap', key: 'b', color: 'bg-violet-500/90 hover:bg-violet-500', hint: 'Hand clap snap' },
    { id: 'tom', name: 'Tom', key: 'n', color: 'bg-emerald-500/90 hover:bg-emerald-500', hint: 'Deep tom bounce' },
];

const INSTRUMENT_COLORS = {
    piano: '#a78bfa',
    synth: '#22d3ee',
    guitar: '#f59e0b',
    violin: '#f472b6',
    drums: '#fb7185',
};

// --- Tone.js instruments (created lazily on first gesture) -----------------
let audioReady = false;
let pianoSynth, synthSynth, guitarPluck, guitarChords, violinSynth;
let kick, snare, hatClosed, hatOpen, clap, tom;

async function ensureAudio() {
    await Tone.start();
    if (audioReady) return;
    audioReady = true;

    pianoSynth = new Tone.PolySynth(Tone.Synth, {
        oscillator: { type: 'triangle' },
        envelope: { attack: 0.004, decay: 0.35, sustain: 0.18, release: 1.1 },
    });
    pianoSynth.volume.value = -8;

    // Tone.Chorus needs an AudioWorklet, which browsers only expose in a
    // secure context (HTTPS or localhost). On plain-HTTP .test sites the
    // chorus would silently swallow the piano — route direct instead.
    let pianoRouted = false;
    if (window.isSecureContext) {
        try {
            const chorus = new Tone.Chorus(2.5, 3.5, 0.25).start();
            chorus.connect(Tone.getDestination());
            pianoSynth.connect(chorus);
            pianoRouted = true;
        } catch {
            pianoRouted = false;
        }
    }
    if (!pianoRouted) {
        pianoSynth.toDestination();
    }

    synthSynth = new Tone.PolySynth(Tone.FMSynth, {
        harmonicity: 3.1,
        modulationIndex: 12,
        oscillator: { type: 'sine' },
        envelope: { attack: 0.01, decay: 0.25, sustain: 0.4, release: 0.8 },
        modulationEnvelope: { attack: 0.02, decay: 0.2, sustain: 0.2, release: 0.4 },
    }).toDestination();
    synthSynth.volume.value = -12;

    guitarPluck = new Tone.PluckSynth({ attackNoise: 1.2, dampening: 4200, resonance: 0.985 }).toDestination();
    guitarPluck.volume.value = -6;

    guitarChords = new Tone.PolySynth(Tone.Synth, {
        oscillator: { type: 'triangle8' },
        envelope: { attack: 0.003, decay: 0.5, sustain: 0.05, release: 0.7 },
    }).toDestination();
    guitarChords.volume.value = -10;

    const vibrato = new Tone.Vibrato(4.8, 0.08);
    vibrato.connect(Tone.getDestination());
    violinSynth = new Tone.MonoSynth({
        oscillator: { type: 'sawtooth' },
        filter: { Q: 2, type: 'lowpass', rolloff: -24 },
        envelope: { attack: 0.14, decay: 0.1, sustain: 0.85, release: 0.35 },
        filterEnvelope: { attack: 0.12, decay: 0.2, sustain: 0.6, baseFrequency: 600, octaves: 2.2 },
    });
    violinSynth.volume.value = -14;
    violinSynth.connect(vibrato);

    kick = new Tone.MembraneSynth({ pitchDecay: 0.045, octaves: 7 }).toDestination();
    kick.volume.value = -6;

    const snareFilter = new Tone.Filter(1800, 'highpass').toDestination();
    snare = new Tone.NoiseSynth({ noise: { type: 'pink' }, envelope: { attack: 0.001, decay: 0.18, sustain: 0 } }).connect(snareFilter);
    snare.volume.value = -10;

    const clapFilter = new Tone.Filter(1100, 'bandpass').toDestination();
    clapFilter.Q.value = 1.2;
    clap = new Tone.NoiseSynth({ noise: { type: 'white' }, envelope: { attack: 0.003, decay: 0.12, sustain: 0 } }).connect(clapFilter);
    clap.volume.value = -8;

    hatClosed = new Tone.MetalSynth({
        envelope: { attack: 0.001, decay: 0.05, release: 0.02 },
        harmonicity: 5.1, modulationIndex: 32, resonance: 5200, octaves: 1.2,
    }).toDestination();
    hatClosed.volume.value = -22;

    hatOpen = new Tone.MetalSynth({
        envelope: { attack: 0.001, decay: 0.45, release: 0.25 },
        harmonicity: 5.1, modulationIndex: 32, resonance: 5200, octaves: 1.2,
    }).toDestination();
    hatOpen.volume.value = -22;

    tom = new Tone.MembraneSynth({ pitchDecay: 0.02, octaves: 3 }).toDestination();
    tom.volume.value = -8;
}

// --- Playing ----------------------------------------------------------------
const flashTimers = new Map();
function flashNote(note) {
    const next = new Set(activeNotes.value);
    next.add(note);
    activeNotes.value = next;
    clearTimeout(flashTimers.get(note));
    flashTimers.set(note, setTimeout(() => {
        const cleared = new Set(activeNotes.value);
        cleared.delete(note);
        activeNotes.value = cleared;
    }, 450));
}

function spawnFalling(note, { target = false } = {}) {
    const midi = noteToMidi(note);
    let xNorm = 0.5;
    if (midi !== null && midi >= 60 && midi <= 84) {
        xNorm = (midi - 60) / 24;
    } else if (midi !== null) {
        xNorm = Math.min(1, Math.max(0, (midi - 36) / 48));
    }
    fallingNotes.push({
        note,
        xNorm,
        y: -30,
        target,
        color: target ? '#fbbf24' : INSTRUMENT_COLORS[activeInstrument.value],
    });
}

async function playNote(note) {
    await ensureAudio();
    const now = Tone.now();
    if (activeInstrument.value === 'piano') {
        pianoSynth.triggerAttackRelease(note, '8n', now);
    } else if (activeInstrument.value === 'synth') {
        synthSynth.triggerAttackRelease(note, '8n', now);
    } else if (activeInstrument.value === 'violin') {
        violinSynth.triggerAttack(note, now);
        return; // released on pointer-up / key-up
    } else {
        return;
    }
    flashNote(note);
    spawnFalling(note);
    emit('note-played', { note, instrument: activeInstrument.value });
}

function releaseViolin(note) {
    if (violinSynth) violinSynth.triggerRelease(Tone.now());
    const cleared = new Set(activeNotes.value);
    cleared.delete(note);
    activeNotes.value = cleared;
}

async function pressKey(note) {
    if (activeInstrument.value === 'violin') {
        const wasActive = activeNotes.value.has(note);
        await playNote(note);
        if (!wasActive) {
            flashNote(note);
            spawnFalling(note);
            emit('note-played', { note, instrument: 'violin' });
        }
    } else {
        await playNote(note);
    }
}

async function pluckString(note) {
    await ensureAudio();
    guitarPluck.triggerAttack(note);
    flashNote(note);
    spawnFalling(note);
    emit('note-played', { note, instrument: 'guitar' });
}

async function strumGuitar() {
    await ensureAudio();
    GUITAR_STRINGS.forEach((string, i) => {
        setTimeout(() => {
            guitarPluck.triggerAttack(string.note);
            flashNote(string.note);
        }, i * 55);
    });
    emit('note-played', { note: 'E4', instrument: 'guitar' });
}

async function playChord(chord) {
    await ensureAudio();
    chord.notes.forEach((note, i) => {
        guitarChords.triggerAttackRelease(note, '4n', Tone.now() + i * 0.045);
    });
    flashNote(chord.root);
    spawnFalling(chord.root);
    emit('note-played', { note: chord.root, instrument: 'guitar' });
}

async function playPad(pad) {
    await ensureAudio();
    const now = Tone.now();
    switch (pad.id) {
        case 'kick': kick.triggerAttackRelease('C1', '8n', now); break;
        case 'snare': snare.triggerAttackRelease('16n', now); break;
        case 'hat': hatClosed.triggerAttackRelease('G6', '32n', now, 0.6); break;
        case 'openhat': hatOpen.triggerAttackRelease('G6', '8n', now, 0.6); break;
        case 'clap':
            [0, 0.02, 0.05].forEach((offset) => clap.triggerAttackRelease('32n', now + offset, 0.7));
            break;
        case 'tom': tom.triggerAttackRelease('A2', '8n', now); break;
    }
    flashNote(pad.id);
    fallingNotes.push({ note: pad.name, xNorm: 0.15 + Math.random() * 0.7, y: -30, target: false, color: INSTRUMENT_COLORS.drums });
    emit('note-played', { note: pad.name, instrument: 'drums' });
}

function selectInstrument(id) {
    activeInstrument.value = id;
    emit('instrument-change', INSTRUMENTS.find((i) => i.id === id)?.name ?? id);
    if (violinSynth) violinSynth.triggerRelease(Tone.now());
}

// --- Computer keyboard --------------------------------------------------------
function onKeyDown(event) {
    const tag = event.target?.tagName;
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || event.metaKey || event.ctrlKey || event.altKey) return;

    const key = event.key.toLowerCase();
    if (activeInstrument.value === 'drums') {
        const pad = DRUM_PADS.find((p) => p.key === key);
        if (pad && !event.repeat) playPad(pad);
        return;
    }
    if (activeInstrument.value === 'guitar') return;

    const note = KEY_TO_NOTE[key];
    if (note && !event.repeat) pressKey(note);
}

function onKeyUp(event) {
    if (activeInstrument.value !== 'violin') return;
    const note = KEY_TO_NOTE[event.key.toLowerCase()];
    if (note) releaseViolin(note);
}

// --- Falling notes canvas -----------------------------------------------------
const canvasRef = ref(null);
const fallingNotes = [];
let rafId = null;
let resizeObserver = null;
let lastFrame = performance.now();

function fitCanvas() {
    const canvas = canvasRef.value;
    if (!canvas) return;
    const rect = canvas.getBoundingClientRect();
    const dpr = window.devicePixelRatio || 1;
    canvas.width = Math.max(1, Math.round(rect.width * dpr));
    canvas.height = Math.max(1, Math.round(rect.height * dpr));
}

function drawFalling(now) {
    rafId = requestAnimationFrame(drawFalling);
    const canvas = canvasRef.value;
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const width = canvas.width;
    const height = canvas.height;
    const dt = Math.min(0.05, (now - lastFrame) / 1000);
    lastFrame = now;

    ctx.clearRect(0, 0, width, height);

    // Lane guides
    ctx.strokeStyle = 'rgba(255,255,255,0.06)';
    ctx.lineWidth = 1;
    for (let i = 1; i < 12; i++) {
        const x = (width / 12) * i;
        ctx.beginPath();
        ctx.moveTo(x, 0);
        ctx.lineTo(x, height);
        ctx.stroke();
    }
    // Hit line
    ctx.strokeStyle = 'rgba(251,191,36,0.35)';
    ctx.beginPath();
    ctx.moveTo(0, height - 4);
    ctx.lineTo(width, height - 4);
    ctx.stroke();

    for (let i = fallingNotes.length - 1; i >= 0; i--) {
        const item = fallingNotes[i];
        item.y += (item.target ? 70 : 105) * dt * (window.devicePixelRatio || 1);
        if (item.y > height + 40) {
            fallingNotes.splice(i, 1);
            continue;
        }
        const w = width * 0.055;
        const h = item.target ? 26 : 20;
        const x = item.xNorm * (width - w);
        ctx.fillStyle = item.color;
        ctx.globalAlpha = item.target ? 0.95 : 0.85;
        ctx.beginPath();
        ctx.roundRect(x, item.y, w, h, 6);
        ctx.fill();
        ctx.globalAlpha = 1;
        ctx.fillStyle = 'rgba(0,0,0,0.65)';
        ctx.font = `600 ${Math.round(h * 0.62)}px sans-serif`;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(item.note, x + w / 2, item.y + h / 2 + 1);
    }
}

watch(
    () => props.highlightNote,
    (note) => {
        if (note) spawnFalling(note, { target: true });
    },
);

onMounted(() => {
    window.addEventListener('keydown', onKeyDown);
    window.addEventListener('keyup', onKeyUp);
    fitCanvas();
    resizeObserver = new ResizeObserver(fitCanvas);
    if (canvasRef.value) resizeObserver.observe(canvasRef.value);
    lastFrame = performance.now();
    rafId = requestAnimationFrame(drawFalling);
});

onUnmounted(() => {
    window.removeEventListener('keydown', onKeyDown);
    window.removeEventListener('keyup', onKeyUp);
    cancelAnimationFrame(rafId);
    resizeObserver?.disconnect();
    flashTimers.forEach((t) => clearTimeout(t));
    [pianoSynth, synthSynth, guitarPluck, guitarChords, violinSynth, kick, snare, hatClosed, hatOpen, clap, tom]
        .forEach((s) => s?.dispose());
});

const isMelodicStage = computed(() => ['piano', 'synth', 'violin'].includes(activeInstrument.value));
</script>

<template>
    <section class="rounded-3xl border border-white/10 bg-white/[0.04] p-5 shadow-xl backdrop-blur sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="flex items-center gap-2 font-display text-lg font-semibold text-white">
                    <Piano class="h-5 w-5 text-amber-400" />
                    Instrument Stage
                </h2>
                <p class="mt-1 text-sm text-zinc-400">Play the stage below — notes you play feed the AI Tutor Coach.</p>
            </div>
            <p v-if="highlightNote" class="rounded-full border border-amber-400/40 bg-amber-400/10 px-3 py-1 text-xs font-semibold text-amber-300">
                Lesson target: {{ highlightNote }}
            </p>
        </div>

        <!-- Instrument tabs -->
        <div class="mt-5 flex flex-wrap gap-2" role="tablist" aria-label="Instruments">
            <button
                v-for="instrument in INSTRUMENTS"
                :key="instrument.id"
                type="button"
                role="tab"
                :aria-selected="activeInstrument === instrument.id"
                class="inline-flex items-center gap-2 rounded-2xl px-4 py-2.5 text-sm font-semibold transition"
                :class="activeInstrument === instrument.id ? 'bg-violet-600 text-white shadow-lg shadow-violet-600/30' : 'border border-white/12 text-zinc-300 hover:bg-white/10'"
                @click="selectInstrument(instrument.id)"
            >
                <component :is="instrument.icon" class="h-4 w-4" />
                {{ instrument.name }}
            </button>
        </div>
        <p class="mt-2 text-xs text-zinc-500" v-html="INSTRUMENTS.find((i) => i.id === activeInstrument)?.blurb"></p>

        <!-- Falling notes guide -->
        <div class="relative mt-4 h-36 overflow-hidden rounded-2xl border border-white/10 bg-black/40">
            <canvas ref="canvasRef" class="h-full w-full" aria-hidden="true" />
            <span class="pointer-events-none absolute top-2 left-3 text-[11px] font-semibold tracking-widest text-zinc-500 uppercase">
                Falling notes — gold notes are your lesson target
            </span>
        </div>

        <!-- Melodic keyboard (Piano / Synth / Violin) -->
        <div v-if="isMelodicStage" class="relative mt-4 flex h-48 touch-none select-none" aria-label="Keyboard">
            <template v-for="key in keys" :key="key.note">
                <button
                    v-if="key.isWhite"
                    type="button"
                    class="relative flex-1 rounded-b-xl border border-zinc-300 bg-gradient-to-b from-white to-zinc-200 text-zinc-700 transition active:from-violet-200"
                    :class="{
                        'z-10 ring-4 ring-amber-400': highlightNote === key.note,
                        '!bg-violet-300': activeNotes.has(key.note),
                    }"
                    :aria-label="key.note"
                    @pointerdown.prevent="pressKey(key.note)"
                    @pointerup="activeInstrument === 'violin' ? releaseViolin(key.note) : undefined"
                    @pointerleave="activeInstrument === 'violin' ? releaseViolin(key.note) : undefined"
                >
                    <span class="absolute bottom-2 left-1/2 -translate-x-1/2 text-center">
                        <span class="block text-xs font-semibold">{{ key.label }}<span class="text-[10px] text-zinc-400">{{ key.note.replace(key.label, '') }}</span></span>
                        <span v-if="NOTE_TO_KEY[key.note]" class="mt-0.5 block rounded bg-zinc-800/80 px-1 text-[10px] font-bold text-white uppercase">{{ NOTE_TO_KEY[key.note] }}</span>
                    </span>
                </button>
            </template>
            <template v-for="(key, whiteIndex) in whiteKeys" :key="`${key.note}-black`">
                <button
                    v-if="keys[key.midi - 59] && keys[key.midi - 59].isBlack"
                    type="button"
                    class="absolute top-0 z-20 h-28 w-[3.4%] min-w-5 -translate-x-1/2 rounded-b-lg border border-black bg-gradient-to-b from-zinc-800 to-black text-white shadow-md transition active:from-violet-700"
                    :style="{ left: `${((whiteIndex + 1) / whiteKeys.length) * 100}%` }"
                    :class="{
                        'ring-4 ring-amber-400': highlightNote === keys[key.midi - 59].note,
                        '!bg-violet-500': activeNotes.has(keys[key.midi - 59].note),
                    }"
                    :aria-label="keys[key.midi - 59].note"
                    @pointerdown.prevent="pressKey(keys[key.midi - 59].note)"
                    @pointerup="activeInstrument === 'violin' ? releaseViolin(keys[key.midi - 59].note) : undefined"
                    @pointerleave="activeInstrument === 'violin' ? releaseViolin(keys[key.midi - 59].note) : undefined"
                >
                    <span class="absolute bottom-1.5 left-1/2 -translate-x-1/2 text-[9px] font-semibold text-zinc-300">{{ keys[key.midi - 59].label.replace('#', '♯') }}</span>
                </button>
            </template>
        </div>

        <!-- Acoustic guitar -->
        <div v-else-if="activeInstrument === 'guitar'" class="mt-4">
            <div class="rounded-2xl border border-amber-900/60 bg-gradient-to-b from-amber-950/70 to-amber-900/30 p-4">
                <div class="space-y-2.5">
                    <button
                        v-for="string in GUITAR_STRINGS"
                        :key="string.note"
                        type="button"
                        class="group flex w-full items-center gap-3"
                        @click="pluckString(string.note)"
                    >
                        <span class="w-32 shrink-0 text-left text-xs font-semibold text-amber-200/90">{{ string.label }}</span>
                        <span
                            class="block flex-1 rounded-full bg-gradient-to-r from-zinc-400 via-zinc-200 to-zinc-400 transition group-hover:from-amber-300 group-hover:to-amber-100"
                            :class="[string.note.startsWith('E2') ? 'h-[3px]' : 'h-[2px]', activeNotes.has(string.note) ? '!from-amber-300 !to-amber-100 shadow-[0_0_14px_rgba(251,191,36,0.8)]' : '']"
                        />
                        <span class="w-10 shrink-0 text-right text-xs font-bold text-amber-100">{{ string.note }}</span>
                    </button>
                </div>
                <div class="mt-4 flex items-center justify-between">
                    <p class="text-xs text-amber-200/70">Tap a string to pluck it.</p>
                    <button type="button" class="inline-flex items-center gap-2 rounded-full bg-amber-500 px-4 py-2 text-sm font-semibold text-zinc-950 transition hover:bg-amber-400" @click="strumGuitar">
                        <Play class="h-4 w-4" /> Strum all strings
                    </button>
                </div>
            </div>

            <p class="mt-5 mb-2 text-sm font-medium text-zinc-300">One-tap chords</p>
            <div class="grid grid-cols-3 gap-2 sm:grid-cols-6">
                <button
                    v-for="chord in CHORDS"
                    :key="chord.name"
                    type="button"
                    class="rounded-2xl border py-3 text-base font-bold transition"
                    :class="activeNotes.has(chord.root) || highlightNote === chord.root ? 'border-amber-300 bg-amber-400 text-zinc-950' : 'border-white/12 bg-white/[0.05] text-white hover:bg-white/10'"
                    @click="playChord(chord)"
                >
                    {{ chord.name }}
                    <span class="block text-[10px] font-medium opacity-70">{{ chord.notes.join(' · ') }}</span>
                </button>
            </div>
        </div>

        <!-- Drum kit -->
        <div v-else class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
            <button
                v-for="pad in DRUM_PADS"
                :key="pad.id"
                type="button"
                class="flex h-28 flex-col items-center justify-center gap-1 rounded-3xl text-white shadow-lg transition active:scale-95"
                :class="[pad.color, activeNotes.has(pad.id) ? 'scale-95 ring-4 ring-white/70 brightness-125' : '']"
                @pointerdown.prevent="playPad(pad)"
            >
                <span class="text-base font-bold">{{ pad.name }}</span>
                <span class="text-xs opacity-80">{{ pad.hint }}</span>
                <span class="rounded bg-black/35 px-1.5 py-0.5 text-[10px] font-bold uppercase">{{ pad.key }}</span>
            </button>
        </div>

        <p v-if="activeInstrument === 'violin'" class="mt-3 text-xs text-zinc-500">Violin: press and hold a key to bow — release to stop the note.</p>
        <p v-else-if="isMelodicStage" class="mt-3 text-xs text-zinc-500">Tip: play with your computer keyboard — A W S E D F T G Y H U J K…</p>
    </section>
</template>
