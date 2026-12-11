// Anonymous practice tracking: a visitor token in localStorage identifies
// the learner until real accounts arrive (Phase 2).

const TOKEN_KEY = 'learmy_visitor_token';

export function getVisitorToken() {
    try {
        let token = localStorage.getItem(TOKEN_KEY);
        if (!token) {
            token = typeof crypto !== 'undefined' && crypto.randomUUID
                ? crypto.randomUUID()
                : `v-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;
            localStorage.setItem(TOKEN_KEY, token);
        }
        return token;
    } catch {
        return 'anonymous';
    }
}

/**
 * Best-effort practice log. Never throws into the UI.
 * payload: {activity_type, song_id?, rhythm_pattern_id?, accuracy?, rhythm_score?, duration_seconds?}
 */
export async function logPractice(payload) {
    try {
        const res = await fetch('/api/practice-logs', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ visitor_token: getVisitorToken(), ...payload }),
        });
        return res.ok ? await res.json() : null;
    } catch {
        return null;
    }
}
