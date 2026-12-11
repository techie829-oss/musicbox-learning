<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import * as Tone from 'tone';
import { Metronome, Minus, Play, Plus, Square, Timer } from 'lucide-vue-next';

const props = defineProps({
    bpm: { type: Number, default: 112 },
    timeSignature: { type: String, default: '4/4' },
});

const emit = defineEmits(['update:bpm', 'update:timeSignature', 'beat']);

const isPlaying = ref(false);
const currentBeat = ref(-1);
const tapFlash = ref(false);
const tapTimes = ref([]);

let clickSynth = null;
let scheduleId = null;
let beatCounter = 0;

const TIME_SIGNATURES = {
    '4/4': { beats: [1, 2, 3, 4], accents: [1], interval: '4n', label: 'Four-four' },
    '3/4': { beats: [1, 2, 3], accents: [1], interval: '4n', label: 'Three-four (waltz)' },
    '6/8': { beats: [1, 2, 3, 4, 5, 6], accents: [1, 4], interval: '8n', label: 'Six-eight (compound)' },
};

const config = computed(() => TIME_SIGNATURES[props.timeSignature] ?? TIME_SIGNATURES['4/4']);

function setBpm(value) {
    const clamped = Math.min(180, Math.max(60, Math.round(value)));
    emit('update:bpm', clamped);
    Tone.getTransport().bpm.value = clamped;
}

function setTimeSignature(sig) {
    emit('update:timeSignature', sig);
    if (isPlaying.value) restartSchedule();
}

function ensureClickSynth() {
    if (!clickSynth) {
        clickSynth = new Tone.Synth({
            oscillator: { type: 'sine' },
            envelope: { attack: 0.001, decay: 0.08, sustain: 0, release: 0.05 },
        }).toDestination();
        clickSynth.volume.value = -10;
    }
    return clickSynth;
}

function startSchedule() {
    const transport = Tone.getTransport();
    transport.bpm.value = props.bpm;
    beatCounter = 0;
    const { beats, accents, interval } = config.value;

    // Tone's Transport schedules ahead of time (look-ahead); Tone.Draw.syncs
    // the visual beat to the audible click — same idea as cwilso/metronome's
    // notesInQueue rendering loop, handled by the framework here.
    scheduleId = transport.scheduleRepeat((time) => {
        const beatIndex = beatCounter % beats.length;
        const beatNumber = beats[beatIndex];
        const accent = accents.includes(beatNumber);
        const synth = ensureClickSynth();
        synth.triggerAttackRelease(accent ? 'A5' : 'E5', '32n', time, accent ? 0.9 : 0.5);
        Tone.getDraw().schedule(() => {
            currentBeat.value = beatIndex;
            emit('beat', { beat: beatNumber, index: beatIndex, accent, bpm: props.bpm, timeSignature: props.timeSignature });
        }, time);
        beatCounter += 1;
    }, interval);
    transport.start();
}

function stopSchedule() {
    const transport = Tone.getTransport();
    if (scheduleId !== null) {
        transport.clear(scheduleId);
        scheduleId = null;
    }
    transport.stop();
    currentBeat.value = -1;
}

function restartSchedule() {
    stopSchedule();
    startSchedule();
}

async function togglePlay() {
    await Tone.start();
    if (isPlaying.value) {
        stopSchedule();
        isPlaying.value = false;
    } else {
        startSchedule();
        isPlaying.value = true;
    }
}

let tapTimeout = null;
function tapTempo() {
    const now = performance.now();
    tapTimes.value = [...tapTimes.value.filter((t) => now - t < 2000), now];

    tapFlash.value = true;
    clearTimeout(tapTimeout);
    tapTimeout = setTimeout(() => (tapFlash.value = false), 150);

    if (tapTimes.value.length >= 2) {
        const intervals = [];
        for (let i = 1; i < tapTimes.value.length; i++) {
            intervals.push(tapTimes.value[i] - tapTimes.value[i - 1]);
        }
        const avg = intervals.reduce((a, b) => a + b, 0) / intervals.length;
        setBpm(Math.round(60000 / avg));
    }
}

watch(
    () => props.bpm,
    (bpm) => {
        Tone.getTransport().bpm.value = bpm;
    },
);

onUnmounted(() => {
    stopSchedule();
    clickSynth?.dispose();
    clearTimeout(tapTimeout);
});
</script>

<template>
    <section class="rounded-3xl border border-white/10 bg-white/[0.04] p-5 shadow-xl backdrop-blur sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="flex items-center gap-2 font-display text-lg font-semibold text-white">
                    <Metronome class="h-5 w-5 text-amber-400" />
                    Beat Visualizer
                </h2>
                <p class="mt-1 text-sm text-zinc-400">Follow the glowing beats — accent beats glow amber.</p>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-sm font-semibold text-white transition"
                    :class="isPlaying ? 'bg-rose-500 hover:bg-rose-400' : 'bg-violet-600 hover:bg-violet-500'"
                    @click="togglePlay"
                >
                    <Square v-if="isPlaying" class="h-4 w-4" />
                    <Play v-else class="h-4 w-4" />
                    {{ isPlaying ? 'Stop' : 'Start metronome' }}
                </button>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-full border border-white/15 px-4 py-2.5 text-sm font-medium transition"
                    :class="tapFlash ? 'bg-amber-400 text-zinc-950' : 'hover:bg-white/10'"
                    @click="tapTempo"
                >
                    <Timer class="h-4 w-4" />
                    Tap tempo
                </button>
            </div>
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-center gap-2 sm:gap-3" aria-live="polite">
            <div
                v-for="(beat, index) in config.beats"
                :key="beat"
                class="flex h-16 w-16 flex-col items-center justify-center rounded-2xl border text-xl font-bold transition-all duration-150 sm:h-20 sm:w-20 sm:text-2xl"
                :class="[
                    index === currentBeat
                        ? config.accents.includes(beat)
                            ? 'scale-110 border-amber-300 bg-amber-400 text-zinc-950 shadow-[0_0_36px_rgba(251,191,36,0.65)]'
                            : 'scale-110 border-violet-300 bg-violet-500 text-white shadow-[0_0_36px_rgba(139,92,246,0.7)]'
                        : 'border-white/10 bg-white/[0.04] text-zinc-500',
                ]"
            >
                {{ beat }}
                <span v-if="config.accents.includes(beat)" class="text-[10px] font-semibold tracking-widest uppercase opacity-70">accent</span>
            </div>
        </div>

        <div class="mt-6 grid gap-5 md:grid-cols-[1fr_auto] md:items-center">
            <div>
                <div class="flex items-end justify-between">
                    <label for="bpm-slider" class="text-sm text-zinc-400">Tempo</label>
                    <div class="text-3xl font-bold text-white tabular-nums">
                        {{ bpm }} <span class="text-sm font-medium text-zinc-400">BPM</span>
                    </div>
                </div>
                <div class="mt-2 flex items-center gap-3">
                    <button type="button" class="rounded-full border border-white/15 p-2 transition hover:bg-white/10" aria-label="Decrease tempo" @click="setBpm(bpm - 1)">
                        <Minus class="h-4 w-4" />
                    </button>
                    <input
                        id="bpm-slider"
                        type="range"
                        min="60"
                        max="180"
                        step="1"
                        :value="bpm"
                        class="w-full accent-violet-500"
                        @input="setBpm(Number($event.target.value))"
                    />
                    <button type="button" class="rounded-full border border-white/15 p-2 transition hover:bg-white/10" aria-label="Increase tempo" @click="setBpm(bpm + 1)">
                        <Plus class="h-4 w-4" />
                    </button>
                </div>
                <div class="mt-1 flex justify-between text-xs text-zinc-500">
                    <span>60 · slow &amp; steady</span>
                    <span>180 · presto</span>
                </div>
            </div>

            <div>
                <p class="mb-2 text-sm text-zinc-400 md:text-right">Time signature</p>
                <div class="flex gap-2" role="group" aria-label="Time signature">
                    <button
                        v-for="sig in Object.keys(TIME_SIGNATURES)"
                        :key="sig"
                        type="button"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold transition"
                        :class="timeSignature === sig ? 'bg-violet-600 text-white shadow-lg shadow-violet-600/30' : 'border border-white/15 text-zinc-300 hover:bg-white/10'"
                        :aria-pressed="timeSignature === sig"
                        @click="setTimeSignature(sig)"
                    >
                        {{ sig }}
                    </button>
                </div>
                <p class="mt-1.5 text-right text-xs text-zinc-500">{{ config.label }} · {{ config.beats.length }} beat boxes</p>
            </div>
        </div>
    </section>
</template>
