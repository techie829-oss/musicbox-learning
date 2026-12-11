<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import * as Tone from 'tone';
import {
    BookOpen, CalendarCheck, CheckCircle2, GraduationCap, Music2, Play, RotateCcw, Share2, Sparkles, Square, Trophy, XCircle,
} from 'lucide-vue-next';
import { noteToMidi } from '../lib/music.js';
import { logPractice } from '../lib/practice.js';

const props = defineProps({
    lastPlayed: { type: Object, default: null },
    bpm: { type: Number, default: 112 },
    timeSignature: { type: String, default: '4/4' },
    instrument: { type: String, default: 'Piano' },
    // Normalised song lesson from the Song Library:
    // {id, songId, title, subtitle, description, notes:[{note,label,sargam,beats}]}
    songLesson: { type: Object, default: null },
    streakDays: { type: Number, default: 0 },
});

const emit = defineEmits(['target-change', 'practice-logged']);

function n(note, label, sargam = null, beats = 1) {
    return { note, label, sargam, beats };
}

const LESSONS = [
    {
        id: 'c-major-scale',
        title: 'C Major Scale',
        subtitle: 'The building block of almost every Western melody',
        description: 'Play C D E F G A B C — one note per beat. Use the piano (or synth) keys on the Instrument Stage.',
        notes: [
            n('C4', 'C', 'Sa'), n('D4', 'D', 'Re'), n('E4', 'E', 'Ga'), n('F4', 'F', 'Ma'),
            n('G4', 'G', 'Pa'), n('A4', 'A', 'Dha'), n('B4', 'B', 'Ni'), n('C5', 'C', 'Sa'),
        ],
    },
    {
        id: 'sargam',
        title: 'Indian Sargam · Sa-Re-Ga-Ma',
        subtitle: 'The solfège of Indian classical music, in Bilawal (C major)',
        description: 'Sa Re Ga Ma Pa Dha Ni Sa — the same pitches as the C major scale, sung and played by their sargam names.',
        notes: [
            n('C4', 'Sa', 'Sa'), n('D4', 'Re', 'Re'), n('E4', 'Ga', 'Ga'), n('F4', 'Ma', 'Ma'),
            n('G4', 'Pa', 'Pa'), n('A4', 'Dha', 'Dha'), n('B4', 'Ni', 'Ni'), n('C5', 'Sa', 'Sa'),
        ],
    },
    {
        id: 'ode-to-joy',
        title: 'Ode to Joy',
        subtitle: 'Beethoven — your first full melody',
        description: 'E E F G · G F E D · C C D E · E D D — a gentle, famous tune. Last D rings for two beats.',
        notes: [
            n('E4', 'E'), n('E4', 'E'), n('F4', 'F'), n('G4', 'G'),
            n('G4', 'G'), n('F4', 'F'), n('E4', 'E'), n('D4', 'D'),
            n('C4', 'C'), n('C4', 'C'), n('D4', 'D'), n('E4', 'E'),
            n('E4', 'E'), n('D4', 'D'), n('D4', 'D', null, 2),
        ],
    },
];

const selectedLessonId = ref('c-major-scale');
const customLesson = ref(null);
const lesson = computed(() => customLesson.value ?? LESSONS.find((l) => l.id === selectedLessonId.value) ?? LESSONS[0]);
const lessonStartedAt = ref(null);
const loggedThisRun = ref(false);

const started = ref(false);
const finished = ref(false);
const stepIndex = ref(0);
const attempts = ref(0);
const correctCount = ref(0);
const rhythmScores = ref([]);
const feedback = ref({ type: 'info', text: 'Start a lesson, press “Listen” to hear it, then play the glowing target note on the Instrument Stage.' });
const lastCorrectAt = ref(null);
const lastHandledTime = ref(0);

const expected = computed(() => lesson.value.notes[stepIndex.value] ?? null);
const accuracy = computed(() => (attempts.value ? Math.round((correctCount.value / attempts.value) * 100) : 100));
const rhythmScore = computed(() =>
    rhythmScores.value.length ? Math.round(rhythmScores.value.reduce((a, b) => a + b, 0) / rhythmScores.value.length) : null,
);
const progress = computed(() => Math.round((stepIndex.value / lesson.value.notes.length) * 100) || 0);

// --- AI report card ---------------------------------------------------------
const report = ref(null);
const reportLoading = ref(false);
const reportError = ref('');

function localGrade(acc, rhythm) {
    const score = acc * 0.65 + (rhythm ?? acc) * 0.35;
    if (score >= 90) return 'A+';
    if (score >= 80) return 'A';
    if (score >= 70) return 'B';
    if (score >= 55) return 'C';
    if (score >= 40) return 'D';
    return 'Needs Practice';
}

function localReport() {
    const acc = accuracy.value;
    const rhythm = rhythmScore.value ?? acc;
    const tips = [];
    if (acc < 85) tips.push(`Replay “${lesson.value.title}” at 60 BPM and name each note before playing it.`);
    if (rhythm < 85) tips.push('Practise with the metronome and land notes on the glowing beat boxes.');
    tips.push('Practise in short 5-minute loops, then play through without stopping.');
    return {
        headline: acc >= 85 && rhythm >= 85 ? 'Outstanding performance — lesson mastered!' : 'Solid progress — a little focused practice will polish this lesson.',
        strengths: [`Played ${correctCount.value} of ${lesson.value.notes.length} lesson notes correctly.`],
        focus_areas: rhythm < 60 ? ['Rhythm drifted — slow down with the metronome.'] : [],
        tips,
        next_practice: `Repeat “${lesson.value.title}” tomorrow at a slightly higher BPM.`,
        grade: localGrade(acc, rhythm),
        accuracy: acc,
        rhythm_score: rhythm,
        source: 'local-fallback',
    };
}

async function requestReport() {
    reportLoading.value = true;
    reportError.value = '';
    try {
        const res = await fetch('/api/ai-feedback', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({
                lesson: lesson.value.title,
                instrument: props.instrument,
                accuracy: accuracy.value,
                rhythm_score: rhythmScore.value ?? accuracy.value,
                correct_notes: correctCount.value,
                total_notes: lesson.value.notes.length,
                time_signature: props.timeSignature,
                bpm: props.bpm,
            }),
        });
        if (!res.ok) throw new Error(`Server responded ${res.status}`);
        report.value = await res.json();
    } catch {
        report.value = localReport();
        reportError.value = 'AI coach is unreachable right now — showing your instant coach report instead.';
    } finally {
        reportLoading.value = false;
    }
}

// --- Share card (downloadable PNG for WhatsApp / Instagram) ------------------
function downloadShareCard() {
    if (!report.value) return;
    const canvas = document.createElement('canvas');
    canvas.width = 1080;
    canvas.height = 1080;
    const ctx = canvas.getContext('2d');

    const gradient = ctx.createLinearGradient(0, 0, 1080, 1080);
    gradient.addColorStop(0, '#17102e');
    gradient.addColorStop(0.55, '#2a1259');
    gradient.addColorStop(1, '#4a1042');
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, 1080, 1080);

    ctx.fillStyle = 'rgba(251,191,36,0.16)';
    ctx.beginPath();
    ctx.arc(940, 130, 260, 0, Math.PI * 2);
    ctx.fill();
    ctx.fillStyle = 'rgba(217,70,239,0.14)';
    ctx.beginPath();
    ctx.arc(120, 960, 300, 0, Math.PI * 2);
    ctx.fill();

    ctx.fillStyle = '#c4b5fd';
    ctx.font = '700 34px sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText('LEARMY AI MUSIC STUDIO', 540, 110);

    ctx.fillStyle = '#ffffff';
    ctx.font = '800 64px sans-serif';
    const title = lesson.value.title.length > 34 ? `${lesson.value.title.slice(0, 33)}…` : lesson.value.title;
    ctx.fillText(title, 540, 220);

    // Grade badge
    ctx.beginPath();
    ctx.arc(540, 460, 150, 0, Math.PI * 2);
    ctx.fillStyle = 'rgba(251,191,36,0.15)';
    ctx.fill();
    ctx.lineWidth = 10;
    ctx.strokeStyle = '#fbbf24';
    ctx.stroke();
    ctx.fillStyle = '#fbbf24';
    ctx.font = '900 110px sans-serif';
    ctx.fillText(report.value.grade, 540, 485);
    ctx.font = '600 30px sans-serif';
    ctx.fillStyle = '#fde68a';
    ctx.fillText('GRADE', 540, 545);

    // Score bars
    const bar = (label, value, y, color) => {
        ctx.textAlign = 'left';
        ctx.fillStyle = '#d4d4d8';
        ctx.font = '600 34px sans-serif';
        ctx.fillText(label, 160, y - 18);
        ctx.fillStyle = 'rgba(255,255,255,0.14)';
        ctx.beginPath();
        ctx.roundRect(160, y, 760, 34, 17);
        ctx.fill();
        ctx.fillStyle = color;
        ctx.beginPath();
        ctx.roundRect(160, y, Math.max(34, (760 * Math.min(100, value)) / 100), 17);
        ctx.fill();
        ctx.textAlign = 'right';
        ctx.fillStyle = '#ffffff';
        ctx.font = '800 40px sans-serif';
        ctx.fillText(`${Math.round(value)}%`, 920, y - 18);
        ctx.textAlign = 'center';
    };
    bar('Note accuracy', report.value.accuracy, 700, '#8b5cf6');
    bar('Rhythm', report.value.rhythm_score, 830, '#d946ef');

    ctx.fillStyle = '#e9d5ff';
    ctx.font = '700 36px sans-serif';
    const streak =
        props.streakDays > 0 ? `${props.streakDays}-day practice streak` : 'I practised with Learmy AI today';
    ctx.fillText(streak, 540, 975);

    ctx.fillStyle = 'rgba(255,255,255,0.65)';
    ctx.font = '500 28px sans-serif';
    ctx.fillText('learmy.test/studio — learn the song you love', 540, 1030);

    canvas.toBlob((blob) => {
        if (!blob) return;
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `learmy-${lesson.value.id || 'lesson'}-report-card.png`;
        a.click();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    }, 'image/png');
}

// --- Demo-class booking -----------------------------------------------------
const leadForm = ref({ name: '', email: '', phone: '', preferred_time: 'Weekday evening' });
const leadSubmitting = ref(false);
const leadSuccess = ref('');
const leadError = ref('');

async function submitLead() {
    leadSubmitting.value = true;
    leadSuccess.value = '';
    leadError.value = '';
    try {
        const res = await fetch('/api/leads', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({
                name: leadForm.value.name,
                email: leadForm.value.email || undefined,
                phone: leadForm.value.phone || undefined,
                instrument: props.instrument,
                lesson: lesson.value.title,
                preferred_time: leadForm.value.preferred_time,
                source: 'ai-report-card',
            }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const messages = data.errors ? Object.values(data.errors).flat().join(' ') : data.message;
            throw new Error(messages || `Server responded ${res.status}`);
        }
        leadSuccess.value = data.message || 'Demo class booked — we will contact you shortly.';
    } catch (e) {
        leadError.value = e.message || 'Could not book the demo class. Please try again.';
    } finally {
        leadSubmitting.value = false;
    }
}

// --- Lesson flow --------------------------------------------------------------
function resetLesson() {
    stepIndex.value = 0;
    attempts.value = 0;
    correctCount.value = 0;
    rhythmScores.value = [];
    lastCorrectAt.value = null;
    finished.value = false;
    report.value = null;
    reportError.value = '';
    leadSuccess.value = '';
    leadError.value = '';
    feedback.value = { type: 'info', text: `Now play ${expected.value.label} (${expected.value.note}) on the Instrument Stage.` };
}

function startLesson() {
    resetLesson();
    started.value = true;
    lessonStartedAt.value = Date.now();
    loggedThisRun.value = false;
}

function stopLesson() {
    started.value = false;
    finished.value = false;
    emit('target-change', null);
}

function finishLesson() {
    finished.value = true;
    started.value = false;
    emit('target-change', null);
    feedback.value = { type: 'good', text: 'Lesson complete — here is your AI Performance Report Card.' };
    requestReport();
    if (!loggedThisRun.value) {
        loggedThisRun.value = true;
        const duration = lessonStartedAt.value ? Math.max(1, Math.round((Date.now() - lessonStartedAt.value) / 1000)) : 0;
        logPractice({
            activity_type: lesson.value.songId ? 'song' : 'lesson',
            song_id: lesson.value.songId ?? null,
            accuracy: accuracy.value,
            rhythm_score: rhythmScore.value ?? accuracy.value,
            duration_seconds: duration,
        }).then((res) => {
            if (res) emit('practice-logged', res.streak);
        });
    }
}

watch(selectedLessonId, () => {
    stopLesson();
    stopDemo();
    resetLesson();
    started.value = false;
});

function selectBuiltIn(id) {
    customLesson.value = null;
    selectedLessonId.value = id;
    // If the same built-in lesson was already selected, reset manually.
    if (selectedLessonId.value === id) {
        stopLesson();
        stopDemo();
        resetLesson();
        started.value = false;
    }
}

watch(
    () => props.songLesson,
    (song) => {
        if (!song) return;
        customLesson.value = song;
        stopDemo();
        stopLesson();
        resetLesson();
        started.value = true;
        lessonStartedAt.value = Date.now();
        loggedThisRun.value = false;
        feedback.value = { type: 'info', text: `"${song.title}" loaded — play ${song.notes[0]?.label ?? ''} (${song.notes[0]?.note ?? ''}) on the Instrument Stage.` };
    },
);

watch(expected, (note) => {
    if (started.value && !finished.value) emit('target-change', note?.note ?? null);
}, { immediate: true });

watch(
    () => props.lastPlayed,
    (played) => {
        if (!played || !started.value || finished.value || !played.time || played.time === lastHandledTime.value) return;
        lastHandledTime.value = played.time;

        // Ignore non-pitch events (drum pads) — lessons are melodic.
        if (noteToMidi(played.note) === null) {
            feedback.value = { type: 'info', text: 'Drum pads are not scored in melodic lessons — switch to Piano, Synth, Guitar or Violin.' };
            return;
        }

        attempts.value += 1;
        const target = expected.value;
        if (!target) return;

        if (played.note === target.note) {
            const now = played.time;
            if (lastCorrectAt.value !== null) {
                const expectedMs = (60 / props.bpm) * target.beats * 1000;
                const actualMs = now - lastCorrectAt.value;
                const deviation = Math.abs(actualMs - expectedMs) / expectedMs;
                rhythmScores.value = [...rhythmScores.value, Math.max(0, Math.round(100 - deviation * 100))];
            }
            lastCorrectAt.value = now;
            correctCount.value += 1;
            stepIndex.value += 1;
            if (stepIndex.value >= lesson.value.notes.length) {
                finishLesson();
            } else {
                const next = lesson.value.notes[stepIndex.value];
                feedback.value = { type: 'good', text: `Perfect — ${target.label}! Next: ${next.label} (${next.note}).` };
            }
        } else {
            feedback.value = { type: 'bad', text: `That was ${played.note} — we need ${target.label} (${target.note}). Try again.` };
        }
    },
);

// --- Demo playback ------------------------------------------------------------
const demoPlaying = ref(false);
const demoIndex = ref(null);
let demoSynth = null;
let demoToken = 0;

async function playDemo() {
    await Tone.start();
    if (!demoSynth) {
        demoSynth = new Tone.PolySynth(Tone.Synth, {
            oscillator: { type: 'triangle' },
            envelope: { attack: 0.01, decay: 0.3, sustain: 0.2, release: 0.9 },
        }).toDestination();
        demoSynth.volume.value = -8;
    }
    const token = ++demoToken;
    demoPlaying.value = true;
    for (let i = 0; i < lesson.value.notes.length; i++) {
        if (token !== demoToken) break;
        const item = lesson.value.notes[i];
        demoIndex.value = i;
        demoSynth.triggerAttackRelease(item.note, '8n');
        const waitMs = (60 / props.bpm) * item.beats * 1000;
        await new Promise((resolve) => setTimeout(resolve, waitMs));
    }
    if (token === demoToken) {
        demoPlaying.value = false;
        demoIndex.value = null;
    }
}

function stopDemo() {
    demoToken += 1;
    demoPlaying.value = false;
    demoIndex.value = null;
}

onUnmounted(() => {
    stopDemo();
    demoSynth?.dispose();
});
</script>

<template>
    <section class="flex h-full flex-col rounded-3xl border border-white/10 bg-white/[0.04] p-5 shadow-xl backdrop-blur sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="flex items-center gap-2 font-display text-lg font-semibold text-white">
                    <GraduationCap class="h-5 w-5 text-amber-400" />
                    AI Tutor Coach
                </h2>
                <p class="mt-1 text-sm text-zinc-400">Step-by-step lessons with live accuracy &amp; rhythm scoring.</p>
            </div>
            <div class="flex gap-2">
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-full border border-white/15 px-4 py-2 text-sm font-medium transition hover:bg-white/10"
                    @click="demoPlaying ? stopDemo() : playDemo()"
                >
                    <Square v-if="demoPlaying" class="h-4 w-4" />
                    <Play v-else class="h-4 w-4" />
                    {{ demoPlaying ? 'Stop demo' : 'Listen to demo' }}
                </button>
                <button
                    v-if="!started"
                    type="button"
                    class="inline-flex items-center gap-2 rounded-full bg-violet-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-violet-500"
                    @click="startLesson"
                >
                    <BookOpen class="h-4 w-4" />
                    {{ finished ? 'Practise again' : 'Start lesson' }}
                </button>
                <button
                    v-else
                    type="button"
                    class="inline-flex items-center gap-2 rounded-full bg-rose-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-rose-400"
                    @click="stopLesson"
                >
                    <Square class="h-4 w-4" /> Stop lesson
                </button>
            </div>
        </div>

        <!-- Lesson picker -->
        <div class="mt-5 grid gap-2 sm:grid-cols-3" role="group" aria-label="Lessons">
            <button
                v-if="customLesson"
                type="button"
                class="rounded-2xl border p-3 text-left transition"
                :class="customLesson ? 'border-fuchsia-400 bg-fuchsia-500/15' : 'border-white/10 bg-white/[0.03] hover:bg-white/[0.07]'"
                :aria-pressed="!!customLesson"
                @click="customLesson = customLesson; stopLesson(); stopDemo(); resetLesson(); started = false;"
            >
                <span class="flex items-center gap-1.5 text-sm font-semibold text-white"><Music2 class="h-4 w-4 text-fuchsia-300" /> {{ customLesson.title }}</span>
                <span class="mt-0.5 block text-xs text-zinc-400">{{ customLesson.subtitle }} · from Song Library</span>
            </button>
            <button
                v-for="item in LESSONS"
                :key="item.id"
                type="button"
                class="rounded-2xl border p-3 text-left transition"
                :class="!customLesson && selectedLessonId === item.id ? 'border-violet-400 bg-violet-500/15' : 'border-white/10 bg-white/[0.03] hover:bg-white/[0.07]'"
                :aria-pressed="!customLesson && selectedLessonId === item.id"
                @click="selectBuiltIn(item.id)"
            >
                <span class="block text-sm font-semibold text-white">{{ item.title }}</span>
                <span class="mt-0.5 block text-xs text-zinc-400">{{ item.subtitle }}</span>
            </button>
        </div>
        <p class="mt-3 text-sm text-zinc-400">{{ lesson.description }}</p>

        <!-- Target + progress -->
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-white/10 bg-black/30 px-4 py-3">
            <div>
                <p class="text-[11px] font-semibold tracking-widest text-zinc-500 uppercase">Play next</p>
                <p class="font-display text-xl font-bold text-white">
                    <template v-if="expected && (started || demoPlaying)">
                        {{ demoPlaying && demoIndex !== null ? lesson.notes[demoIndex].label : expected.label }}
                        <span class="text-sm font-medium text-zinc-400">({{ demoPlaying && demoIndex !== null ? lesson.notes[demoIndex].note : expected.note }})</span>
                    </template>
                    <template v-else>—</template>
                </p>
            </div>
            <div class="flex items-center gap-4 text-center">
                <div>
                    <p class="text-lg font-bold text-white tabular-nums">{{ accuracy }}%</p>
                    <p class="text-[10px] tracking-widest text-zinc-500 uppercase">Accuracy</p>
                </div>
                <div>
                    <p class="text-lg font-bold text-white tabular-nums">{{ rhythmScore ?? '—' }}%</p>
                    <p class="text-[10px] tracking-widest text-zinc-500 uppercase">Rhythm</p>
                </div>
                <div>
                    <p class="text-lg font-bold text-white tabular-nums">{{ bpm }}</p>
                    <p class="text-[10px] tracking-widest text-zinc-500 uppercase">BPM · {{ timeSignature }}</p>
                </div>
            </div>
        </div>

        <div class="mt-3 h-2 overflow-hidden rounded-full bg-white/10">
            <div class="h-full rounded-full bg-gradient-to-r from-violet-500 to-fuchsia-500 transition-all duration-300" :style="{ width: `${finished ? 100 : progress}%` }" />
        </div>

        <!-- Note sequence chips -->
        <div class="mt-4 flex flex-wrap gap-1.5" aria-label="Lesson notes">
            <span
                v-for="(item, index) in lesson.notes"
                :key="index"
                class="min-w-9 rounded-lg px-2 py-1.5 text-center text-sm font-semibold transition"
                :class="[
                    demoPlaying && demoIndex === index
                        ? 'bg-fuchsia-500 text-white shadow-[0_0_18px_rgba(217,70,239,0.6)]'
                        : finished || index < stepIndex
                          ? 'bg-emerald-500/25 text-emerald-300'
                          : started && index === stepIndex
                            ? 'animate-pulse bg-amber-400 text-zinc-950 shadow-[0_0_18px_rgba(251,191,36,0.55)]'
                            : 'bg-white/[0.06] text-zinc-400',
                ]"
                :title="item.note"
            >
                {{ item.label }}
                <span v-if="item.sargam && item.sargam !== item.label" class="block text-[9px] font-medium opacity-70">{{ item.sargam }}</span>
            </span>
        </div>

        <p
            class="mt-4 flex items-start gap-2 rounded-xl border px-3 py-2.5 text-sm"
            :class="feedback.type === 'good' ? 'border-emerald-400/40 bg-emerald-400/10 text-emerald-200' : feedback.type === 'bad' ? 'border-rose-400/40 bg-rose-400/10 text-rose-200' : 'border-white/10 bg-white/[0.04] text-zinc-300'"
            role="status"
        >
            <CheckCircle2 v-if="feedback.type === 'good'" class="mt-0.5 h-4 w-4 shrink-0" />
            <XCircle v-else-if="feedback.type === 'bad'" class="mt-0.5 h-4 w-4 shrink-0" />
            <Sparkles v-else class="mt-0.5 h-4 w-4 shrink-0 text-violet-300" />
            <span>{{ feedback.text }}</span>
        </p>

        <!-- AI Performance Report Card -->
        <div v-if="finished && report" class="mt-5 rounded-2xl border border-violet-400/30 bg-gradient-to-b from-violet-500/10 to-transparent p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="flex items-center gap-2 font-semibold text-white">
                    <Trophy class="h-5 w-5 text-amber-400" />
                    AI Performance Report Card
                </h3>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 px-2.5 py-1 text-[11px] font-semibold text-zinc-300">
                    <Sparkles class="h-3 w-3 text-violet-300" />
                    {{ report.source === 'gemini' ? 'Gemini AI coach' : report.source === 'coach-engine' ? 'Learmy coach engine' : 'Instant coach report' }}
                </span>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-5">
                <div class="flex h-24 w-24 shrink-0 flex-col items-center justify-center rounded-full border-4 border-amber-400 bg-amber-400/10">
                    <span class="text-2xl font-black text-amber-300">{{ report.grade }}</span>
                    <span class="text-[9px] font-semibold tracking-widest text-amber-200/70 uppercase">Grade</span>
                </div>
                <div class="min-w-44 flex-1 space-y-2.5">
                    <div>
                        <div class="flex justify-between text-xs text-zinc-400"><span>Note accuracy</span><span class="tabular-nums">{{ report.accuracy }}%</span></div>
                        <div class="mt-1 h-2 rounded-full bg-white/10"><div class="h-full rounded-full bg-violet-500" :style="{ width: `${report.accuracy}%` }" /></div>
                    </div>
                    <div>
                        <div class="flex justify-between text-xs text-zinc-400"><span>Rhythm</span><span class="tabular-nums">{{ report.rhythm_score }}%</span></div>
                        <div class="mt-1 h-2 rounded-full bg-white/10"><div class="h-full rounded-full bg-fuchsia-500" :style="{ width: `${report.rhythm_score}%` }" /></div>
                    </div>
                    <p class="text-xs text-zinc-500">{{ correctCount }} / {{ lesson.notes.length }} lesson notes · {{ instrument }} · {{ bpm }} BPM · {{ timeSignature }}</p>
                </div>
            </div>

            <p class="mt-4 font-medium text-white">{{ report.headline }}</p>
            <p v-if="reportError" class="mt-1 text-xs text-amber-300">{{ reportError }}</p>
            <div v-if="reportLoading" class="mt-2 text-sm text-zinc-400">Asking your AI coach…</div>

            <div v-if="report.strengths?.length" class="mt-3">
                <p class="text-xs font-semibold tracking-widest text-emerald-300 uppercase">Strengths</p>
                <ul class="mt-1 list-disc space-y-1 pl-5 text-sm text-zinc-300">
                    <li v-for="(item, i) in report.strengths" :key="`s-${i}`">{{ item }}</li>
                </ul>
            </div>
            <div v-if="report.focus_areas?.length" class="mt-3">
                <p class="text-xs font-semibold tracking-widest text-rose-300 uppercase">Focus areas</p>
                <ul class="mt-1 list-disc space-y-1 pl-5 text-sm text-zinc-300">
                    <li v-for="(item, i) in report.focus_areas" :key="`f-${i}`">{{ item }}</li>
                </ul>
            </div>
            <div v-if="report.tips?.length" class="mt-3">
                <p class="text-xs font-semibold tracking-widest text-violet-300 uppercase">Coach tips</p>
                <ul class="mt-1 list-disc space-y-1 pl-5 text-sm text-zinc-300">
                    <li v-for="(item, i) in report.tips" :key="`t-${i}`">{{ item }}</li>
                </ul>
            </div>
            <p v-if="report.next_practice" class="mt-3 rounded-xl bg-white/[0.05] px-3 py-2 text-sm text-zinc-300">
                <span class="font-semibold text-white">Next practice:</span> {{ report.next_practice }}
            </p>

            <div class="mt-4 flex flex-wrap gap-2">
                <button type="button" class="inline-flex items-center gap-2 rounded-full bg-gradient-to-r from-violet-600 to-fuchsia-600 px-4 py-2 text-sm font-semibold text-white transition hover:brightness-110" @click="downloadShareCard">
                    <Share2 class="h-4 w-4" /> Download share card
                </button>
                <button type="button" class="inline-flex items-center gap-2 rounded-full border border-white/15 px-4 py-2 text-sm font-medium transition hover:bg-white/10" @click="startLesson">
                    <RotateCcw class="h-4 w-4" /> Practise again
                </button>
                <button type="button" class="inline-flex items-center gap-2 rounded-full border border-white/15 px-4 py-2 text-sm font-medium transition hover:bg-white/10" :disabled="reportLoading" @click="requestReport">
                    <Sparkles class="h-4 w-4" /> {{ reportLoading ? 'Asking coach…' : 'Re-ask AI coach' }}
                </button>
            </div>

            <!-- Book Free Demo Class -->
            <form class="mt-5 border-t border-white/10 pt-4" @submit.prevent="submitLead">
                <h4 class="flex items-center gap-2 font-semibold text-white">
                    <CalendarCheck class="h-5 w-5 text-emerald-400" />
                    Book a Free Demo Class
                </h4>
                <p class="mt-1 text-sm text-zinc-400">A Learmy tutor will build your personal practice plan. No card required.</p>

                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    <input v-model="leadForm.name" required type="text" placeholder="Your name *" class="rounded-xl border border-white/12 bg-black/30 px-3 py-2.5 text-sm text-white placeholder:text-zinc-500 focus:border-violet-400 focus:outline-none" />
                    <input v-model="leadForm.phone" type="tel" placeholder="Phone (or email below)" class="rounded-xl border border-white/12 bg-black/30 px-3 py-2.5 text-sm text-white placeholder:text-zinc-500 focus:border-violet-400 focus:outline-none" />
                    <input v-model="leadForm.email" type="email" placeholder="Email (or phone above)" class="rounded-xl border border-white/12 bg-black/30 px-3 py-2.5 text-sm text-white placeholder:text-zinc-500 focus:border-violet-400 focus:outline-none" />
                    <select v-model="leadForm.preferred_time" class="rounded-xl border border-white/12 bg-black/30 px-3 py-2.5 text-sm text-white focus:border-violet-400 focus:outline-none">
                        <option>Weekday evening</option>
                        <option>Weekday morning</option>
                        <option>Weekend</option>
                        <option>Flexible</option>
                    </select>
                </div>

                <p v-if="leadError" class="mt-2 text-sm text-rose-300" role="alert">{{ leadError }}</p>
                <p v-if="leadSuccess" class="mt-2 flex items-center gap-2 text-sm font-medium text-emerald-300" role="status">
                    <CheckCircle2 class="h-4 w-4" /> {{ leadSuccess }}
                </p>

                <button
                    type="submit"
                    :disabled="leadSubmitting"
                    class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-full bg-gradient-to-r from-violet-600 to-fuchsia-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-violet-600/30 transition hover:brightness-110 disabled:opacity-60 sm:w-auto"
                >
                    <CalendarCheck class="h-4 w-4" />
                    {{ leadSubmitting ? 'Booking…' : 'Book Free Demo Class' }}
                </button>
            </form>
        </div>
    </section>
</template>
