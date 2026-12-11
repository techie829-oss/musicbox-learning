<script setup>
import { computed, onUnmounted, ref } from 'vue';
import { Mic, MicOff, AudioLines } from 'lucide-vue-next';
import { PitchDetector } from 'pitchy';
import { freqToNote } from '../lib/music.js';

const FFT_SIZE = 2048;
const CLARITY_THRESHOLD = 0.85;

const listening = ref(false);
const error = ref('');
const referenceFreq = ref(440);
const detected = ref(null); // {label, freq, cents, clarity}
const history = ref([]); // cents history for the strip chart
const hasSignal = ref(false);

const canvasRef = ref(null);

let mediaStream = null;
let audioCtx = null;
let analyser = null;
let detector = null;
let rafId = null;
const inputBuffer = new Float32Array(FFT_SIZE);

const needleOffset = computed(() => {
    if (!detected.value) return 0;
    return Math.max(-50, Math.min(50, detected.value.cents));
});

const tuneStatus = computed(() => {
    if (!detected.value) return null;
    const { cents } = detected.value;
    if (Math.abs(cents) <= 5) return { text: 'In tune', classes: 'border-emerald-400/50 bg-emerald-400/10 text-emerald-300' };
    if (Math.abs(cents) <= 15) return { text: cents < 0 ? 'Slightly flat — tune up' : 'Slightly sharp — tune down', classes: 'border-amber-400/50 bg-amber-400/10 text-amber-300' };
    return { text: cents < 0 ? 'Flat — tune up' : 'Sharp — tune down', classes: 'border-rose-400/50 bg-rose-400/10 text-rose-300' };
});

const clarityPercent = computed(() => (detected.value ? Math.round(detected.value.clarity * 100) : 0));

function drawHistory() {
    const canvas = canvasRef.value;
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const { width, height } = canvas;
    ctx.clearRect(0, 0, width, height);

    // Centre line = perfectly in tune
    ctx.strokeStyle = 'rgba(255,255,255,0.18)';
    ctx.setLineDash([4, 4]);
    ctx.beginPath();
    ctx.moveTo(0, height / 2);
    ctx.lineTo(width, height / 2);
    ctx.stroke();
    ctx.setLineDash([]);

    if (history.value.length < 2) return;
    ctx.strokeStyle = '#a78bfa';
    ctx.lineWidth = 2;
    ctx.beginPath();
    history.value.forEach((cents, i) => {
        const x = (i / Math.max(1, history.value.length - 1)) * width;
        const y = height / 2 - (cents / 50) * (height / 2 - 4);
        if (i === 0) ctx.moveTo(x, y);
        else ctx.lineTo(x, y);
    });
    ctx.stroke();
}

function detectionLoop() {
    rafId = requestAnimationFrame(detectionLoop);
    if (!analyser || !detector) return;

    analyser.getFloatTimeDomainData(inputBuffer);
    const [freq, clarity] = detector.findPitch(inputBuffer, audioCtx.sampleRate);

    if (clarity >= CLARITY_THRESHOLD && freq > 30 && freq < 2100) {
        const note = freqToNote(freq, referenceFreq.value);
        if (note) {
            detected.value = { ...note, clarity };
            hasSignal.value = true;
            history.value = [...history.value.slice(-179), note.cents];
        }
    } else {
        hasSignal.value = false;
        if (detected.value) detected.value = { ...detected.value, clarity };
    }
    drawHistory();
}

async function startListening() {
    error.value = '';
    if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
        error.value = 'Microphone access needs a secure context — open the studio via http://localhost (php artisan serve) or HTTPS.';
        return;
    }
    try {
        mediaStream = await navigator.mediaDevices.getUserMedia({
            audio: { echoCancellation: false, noiseSuppression: false, autoGainControl: false },
        });
        audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        await audioCtx.resume();

        const source = audioCtx.createMediaStreamSource(mediaStream);
        analyser = audioCtx.createAnalyser();
        analyser.fftSize = FFT_SIZE;
        source.connect(analyser);

        detector = PitchDetector.forFloat32Array(FFT_SIZE);
        listening.value = true;
        detectionLoop();
    } catch (e) {
        listening.value = false;
        if (e?.name === 'NotAllowedError') {
            error.value = 'Microphone permission denied. Allow microphone access in your browser, then try again.';
        } else if (e?.name === 'NotFoundError') {
            error.value = 'No microphone found on this device.';
        } else {
            error.value = `Could not start the microphone: ${e?.message || e}`;
        }
    }
}

async function stopListening() {
    listening.value = false;
    cancelAnimationFrame(rafId);
    mediaStream?.getTracks().forEach((track) => track.stop());
    mediaStream = null;
    if (audioCtx) await audioCtx.close().catch(() => {});
    audioCtx = null;
    analyser = null;
    detector = null;
    detected.value = null;
    hasSignal.value = false;
    history.value = [];
    drawHistory();
}

onUnmounted(() => {
    cancelAnimationFrame(rafId);
    mediaStream?.getTracks().forEach((track) => track.stop());
    audioCtx?.close().catch(() => {});
});
</script>

<template>
    <section class="flex h-full flex-col rounded-3xl border border-white/10 bg-white/[0.04] p-5 shadow-xl backdrop-blur sm:p-6">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="flex items-center gap-2 font-display text-lg font-semibold text-white">
                    <Mic class="h-5 w-5 text-amber-400" />
                    AI Mic Tuner
                </h2>
                <p class="mt-1 text-sm text-zinc-400">Play a real instrument — pitchy tracks every note live.</p>
            </div>
            <button
                type="button"
                class="inline-flex shrink-0 items-center gap-2 rounded-full px-4 py-2.5 text-sm font-semibold text-white transition"
                :class="listening ? 'bg-rose-500 hover:bg-rose-400' : 'bg-violet-600 hover:bg-violet-500'"
                @click="listening ? stopListening() : startListening()"
            >
                <MicOff v-if="listening" class="h-4 w-4" />
                <Mic v-else class="h-4 w-4" />
                {{ listening ? 'Stop' : 'Start mic' }}
            </button>
        </div>

        <p v-if="error" class="mt-4 rounded-xl border border-rose-400/40 bg-rose-400/10 px-3 py-2 text-sm text-rose-200" role="alert">
            {{ error }}
        </p>

        <div class="mt-5 text-center">
            <p class="text-[11px] font-semibold tracking-widest text-zinc-500 uppercase">Detected note</p>
            <p class="mt-1 text-6xl font-black tabular-nums" :class="hasSignal ? 'text-white' : 'text-zinc-600'">
                {{ detected?.label ?? '—' }}
            </p>
            <p class="mt-1 text-sm text-zinc-400 tabular-nums">
                {{ detected ? `${detected.freq.toFixed(1)} Hz · ${detected.cents >= 0 ? '+' : ''}${detected.cents} cents` : 'Sing or play a note after starting the mic' }}
            </p>
            <p v-if="tuneStatus" class="mx-auto mt-3 w-fit rounded-full border px-3 py-1 text-xs font-semibold" :class="tuneStatus.classes">
                {{ tuneStatus.text }}
            </p>
        </div>

        <!-- Needle gauge: -50 cents (flat) ... 0 ... +50 cents (sharp) -->
        <div class="relative mt-6 h-10" aria-hidden="true">
            <div class="absolute inset-x-0 top-1/2 h-1.5 -translate-y-1/2 rounded-full bg-gradient-to-r from-rose-500 via-emerald-400 to-rose-500 opacity-70" />
            <div class="absolute top-0 left-1/2 h-full w-0.5 -translate-x-1/2 bg-emerald-300" />
            <div
                class="absolute top-1/2 h-7 w-1.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-white shadow-[0_0_14px_rgba(255,255,255,0.9)] transition-all duration-100"
                :style="{ left: `${50 + needleOffset}%` }"
            />
            <span class="absolute bottom-0 left-0 text-[10px] font-semibold text-rose-300">♭ flat</span>
            <span class="absolute bottom-0 left-1/2 -translate-x-1/2 text-[10px] font-semibold text-emerald-300">in tune</span>
            <span class="absolute right-0 bottom-0 text-[10px] font-semibold text-rose-300">sharp ♯</span>
        </div>

        <div class="mt-2">
            <div class="flex justify-between text-xs text-zinc-500">
                <span>Pitch clarity</span>
                <span class="tabular-nums">{{ clarityPercent }}%</span>
            </div>
            <div class="mt-1 h-2 overflow-hidden rounded-full bg-white/10">
                <div class="h-full rounded-full bg-violet-500 transition-all duration-100" :style="{ width: `${clarityPercent}%` }" />
            </div>
        </div>

        <canvas ref="canvasRef" width="640" height="96" class="mt-4 h-20 w-full rounded-xl border border-white/10 bg-black/40" aria-label="Pitch history chart" />

        <div class="mt-4 flex items-center justify-between gap-3 text-sm text-zinc-400">
            <label for="a4-calibration" class="flex items-center gap-1.5">
                <AudioLines class="h-4 w-4 text-zinc-500" />
                A4 calibration
            </label>
            <span class="flex items-center gap-2">
                <input id="a4-calibration" v-model.number="referenceFreq" type="range" min="435" max="445" step="1" class="w-28 accent-violet-500" />
                <span class="w-16 tabular-nums">{{ referenceFreq }} Hz</span>
            </span>
        </div>
    </section>
</template>
