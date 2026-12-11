<script setup>
import { onMounted, ref, watch } from 'vue';
import { CalendarCheck, Clock3, Flame } from 'lucide-vue-next';
import { fetchStreak } from '../lib/api.js';
import { getVisitorToken } from '../lib/practice.js';

const props = defineProps({
    refreshKey: { type: Number, default: 0 },
});

const emit = defineEmits(['update']);

const streak = ref(null);
const loading = ref(true);
const token = ref('');
const account = ref(null);

async function loadAccount() {
    try {
        const res = await fetch('/account/me', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
        if (res.ok) account.value = (await res.json()).user;
    } catch {
        account.value = null;
    }
}

async function load() {
    loading.value = true;
    token.value = getVisitorToken();
    await loadAccount();
    try {
        streak.value = await fetchStreak(getVisitorToken());
        emit('update', streak.value);
    } catch {
        streak.value = null;
    } finally {
        loading.value = false;
    }
}

watch(() => props.refreshKey, load);
onMounted(load);
</script>

<template>
    <div class="flex flex-wrap items-center gap-2.5" aria-live="polite">
        <template v-if="loading">
            <span class="rounded-full border border-white/12 px-3 py-1.5 text-xs text-zinc-400">Loading practice streak…</span>
        </template>
        <template v-else-if="streak">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-400/40 bg-amber-400/10 px-3 py-1.5 text-xs font-bold text-amber-300">
                <Flame class="h-3.5 w-3.5" />
                {{ streak.streak_days }}-day streak
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/12 px-3 py-1.5 text-xs font-medium text-zinc-300">
                <Clock3 class="h-3.5 w-3.5 text-zinc-400" />
                {{ streak.minutes_this_week }} min this week
            </span>
            <span
                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold"
                :class="streak.practiced_today ? 'border-emerald-400/40 bg-emerald-400/10 text-emerald-300' : 'border-white/12 text-zinc-400'"
            >
                <CalendarCheck class="h-3.5 w-3.5" />
                {{ streak.practiced_today ? 'Practised today' : 'Practice today to keep your streak' }}
            </span>
        </template>
        <span v-else class="rounded-full border border-white/12 px-3 py-1.5 text-xs text-zinc-400">
            Finish a lesson or pattern to start your streak
        </span>
        <span
            v-if="account"
            class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/40 bg-emerald-400/10 px-3 py-1.5 text-xs font-semibold text-emerald-300"
        >
            Account: {{ account.name }} ({{ account.role === 'parent' ? 'Parent' : 'Student' }}) — practice saves to this login
        </span>
        <template v-else>
            <p v-if="token" class="basis-full text-[11px] text-zinc-500">
                Practice token (share with your teacher): <code class="break-all text-zinc-300">{{ token }}</code>
            </p>
            <a href="/account/login" class="basis-full text-[11px] font-semibold text-violet-300 hover:underline">
                Student / Parent login — save practice to your account →
            </a>
        </template>
    </div>
</template>
