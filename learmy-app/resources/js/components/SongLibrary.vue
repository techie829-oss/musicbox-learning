<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Flame, GraduationCap, Music2, Play, Search } from 'lucide-vue-next';
import { fetchSongs } from '../lib/api.js';

const props = defineProps({
    selectedSlug: { type: String, default: null },
});

const emit = defineEmits(['select-song']);

const songs = ref([]);
const loading = ref(true);
const error = ref('');
const query = ref('');
const category = ref('all');

const categories = computed(() => {
    const set = new Set(songs.value.map((s) => s.category).filter(Boolean));
    return ['all', ...set];
});

const trending = computed(() => songs.value.filter((s) => s.trend_rank).slice(0, 3));

let searchTimer = null;
async function load() {
    loading.value = true;
    error.value = '';
    try {
        songs.value = await fetchSongs({ q: query.value.trim(), category: category.value });
    } catch {
        error.value = 'Could not load the song library. Check that the API server is running, then retry.';
        songs.value = [];
    } finally {
        loading.value = false;
    }
}

watch(query, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(load, 300);
});
watch(category, load);

function learn(song) {
    emit('select-song', song);
}

onMounted(load);
</script>

<template>
    <section class="rounded-3xl border border-white/10 bg-white/[0.04] p-5 shadow-xl backdrop-blur sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="flex items-center gap-2 font-display text-lg font-semibold text-white">
                    <Music2 class="h-5 w-5 text-amber-400" />
                    Song Library — learn a song you love
                </h2>
                <p class="mt-1 text-sm text-zinc-400">Trending practice songs with chords, sargam/melody and the rhythm pattern to copy.</p>
            </div>
            <label class="relative block w-full max-w-xs">
                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-zinc-500" />
                <input
                    v-model="query"
                    type="search"
                    placeholder="Search songs, artists…"
                    class="w-full rounded-full border border-white/12 bg-black/30 py-2.5 pr-4 pl-9 text-sm text-white placeholder:text-zinc-500 focus:border-violet-400 focus:outline-none"
                />
            </label>
        </div>

        <div v-if="trending.length && category === 'all' && !query" class="mt-4 flex flex-wrap gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-400/15 px-3 py-1.5 text-xs font-bold text-amber-300">
                <Flame class="h-3.5 w-3.5" /> Trending now
            </span>
            <span
                v-for="song in trending"
                :key="song.slug"
                class="inline-flex items-center gap-1.5 rounded-full border border-white/12 px-3 py-1.5 text-xs font-medium text-zinc-200"
            >
                #{{ song.trend_rank }} {{ song.title }}
            </span>
        </div>

        <div class="mt-4 flex flex-wrap gap-2" role="group" aria-label="Song categories">
            <button
                v-for="cat in categories"
                :key="cat"
                type="button"
                class="rounded-full px-3.5 py-1.5 text-xs font-semibold capitalize transition"
                :class="category === cat ? 'bg-violet-600 text-white' : 'border border-white/12 text-zinc-300 hover:bg-white/10'"
                :aria-pressed="category === cat"
                @click="category = cat"
            >
                {{ cat === 'all' ? 'All songs' : cat.replace(/-/g, ' ') }}
            </button>
        </div>

        <p v-if="loading" class="mt-6 text-sm text-zinc-400">Loading songs…</p>
        <p v-else-if="error" class="mt-6 rounded-xl border border-rose-400/40 bg-rose-400/10 px-4 py-3 text-sm text-rose-200">
            {{ error }}
            <button type="button" class="ml-2 font-semibold underline" @click="load">Retry</button>
        </p>
        <p v-else-if="!songs.length" class="mt-6 text-sm text-zinc-400">No songs match your search yet.</p>

        <div v-else class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <article
                v-for="song in songs"
                :key="song.slug"
                class="flex flex-col rounded-2xl border p-4 transition"
                :class="selectedSlug === song.slug ? 'border-violet-400 bg-violet-500/10' : 'border-white/10 bg-black/25 hover:bg-white/[0.05]'"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="font-semibold text-white">{{ song.title }}</h3>
                        <p class="mt-0.5 text-xs text-zinc-400">
                            {{ song.artist || 'Traditional' }}<span v-if="song.movie"> · {{ song.movie }}</span>
                        </p>
                    </div>
                    <span
                        v-if="song.trend_rank"
                        class="inline-flex shrink-0 items-center gap-1 rounded-full bg-amber-400/15 px-2 py-1 text-[11px] font-bold text-amber-300"
                    >
                        <Flame class="h-3 w-3" /> #{{ song.trend_rank }}
                    </span>
                </div>

                <div class="mt-3 flex flex-wrap gap-1.5 text-[11px] font-semibold">
                    <span class="rounded-full bg-white/[0.07] px-2 py-1 text-zinc-300">{{ song.bpm }} BPM · {{ song.time_signature }}</span>
                    <span class="rounded-full bg-white/[0.07] px-2 py-1 capitalize text-zinc-300">{{ song.difficulty }}</span>
                    <span v-if="song.language" class="rounded-full bg-white/[0.07] px-2 py-1 text-zinc-300">{{ song.language }}</span>
                    <span class="rounded-full bg-white/[0.07] px-2 py-1 text-zinc-400">{{ song.weekly_plays ?? 0 }} plays</span>
                </div>

                <div v-if="song.chords?.length" class="mt-3 flex flex-wrap gap-1">
                    <span v-for="chord in song.chords" :key="chord.name" class="rounded-md bg-violet-500/20 px-1.5 py-0.5 text-[11px] font-bold text-violet-200">
                        {{ chord.name }}
                    </span>
                </div>
                <p v-if="song.rhythm_pattern" class="mt-2 text-xs text-zinc-500">Pattern: <span class="font-medium text-zinc-300">{{ song.rhythm_pattern.name }}</span></p>

                <div class="mt-4 flex items-center gap-2 pt-1 mt-auto">
                    <button
                        type="button"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-full px-4 py-2.5 text-sm font-semibold text-white transition"
                        :class="selectedSlug === song.slug ? 'bg-fuchsia-600 hover:bg-fuchsia-500' : 'bg-violet-600 hover:bg-violet-500'"
                        @click="learn(song)"
                    >
                        <Play class="h-4 w-4" />
                        {{ selectedSlug === song.slug ? 'Loaded in AI Coach' : 'Learn this song' }}
                    </button>
                    <a
                        :href="`/songs/${song.slug}`"
                        class="inline-flex items-center gap-1.5 rounded-full border border-white/15 px-3.5 py-2.5 text-sm font-medium text-zinc-200 transition hover:bg-white/10"
                        :aria-label="`Chords and sargam page for ${song.title}`"
                    >
                        <GraduationCap class="h-4 w-4" /> Chords
                    </a>
                </div>
            </article>
        </div>
    </section>
</template>
