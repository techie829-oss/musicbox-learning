// Thin fetch helpers for the Learmy API (same origin as the Blade page).

async function fetchJson(url, options = {}) {
    const res = await fetch(url, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json', ...(options.headers || {}) },
        ...options,
    });
    if (!res.ok) throw new Error(`Request failed: ${res.status} ${url}`);
    return res.json();
}

export async function fetchSongs({ q = '', category = '' } = {}) {
    const params = new URLSearchParams();
    if (q) params.set('q', q);
    if (category && category !== 'all') params.set('category', category);
    const suffix = params.toString() ? `?${params}` : '';
    const data = await fetchJson(`/api/songs${suffix}`);
    return data.songs ?? [];
}

export async function fetchSongBySlug(slug) {
    const data = await fetchJson(`/api/songs/${encodeURIComponent(slug)}`);
    return data.song ?? null;
}

export async function fetchRhythmPatterns() {
    const data = await fetchJson('/api/rhythm-patterns');
    return data.patterns ?? [];
}

export async function fetchStreak(visitorToken) {
    const data = await fetchJson(`/api/practice-logs/streak?visitor_token=${encodeURIComponent(visitorToken)}`);
    return data;
}
