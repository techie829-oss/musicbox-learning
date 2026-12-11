# Learmy AI Music Studio — Advanced Product Blueprint

_Date: 2026-12-11 · Status: research-based plan, current MVP is v0.1_

## 1. Sach: current MVP kahan khara hai

| Hai abhi (v0.1) | Nahi hai — jo product vs toy farq hai |
|---|---|
| 5 instruments (synth sounds), metronome, mic pitch tuner, 3 fixed lessons, leads API | **Songs library nahi** — log jo gana chahte hain wo hai hi nahi |
| Lesson scoring jab user khud lesson chune | **Rhythm/copy-pattern trainer nahi** — sirf metronome click hai |
| Single-user, koi account/progress save nahi | **Retention loop nahi** — streak, history, parent report kuch nahi |
| Demo booking form (leads DB mein save) | **Institute ke liye kuch nahi** — dashboard, batches, CRM, homework sab missing |
| Share karne ko kuch nahi | **Viral loop nahi** — koi share card, challenge, referral nahi |
| Gemini-ready coach endpoint | AI sirf text tips deta hai — audio sun ke nahi samajhta |

**Conclusion:** technology ka skeleton sahi hai (Tone.js + pitchy + Laravel), lekin asal value teen cheezon mein hai jo abhi missing hain: **(1) trending songs, (2) rhythm/pattern copying, (3) institutes + parents ke liye system.**

## 2. Research findings (numbers ke saath)

- **Market tez barh raha hai:** online music education ~USD 2.6B (2026) → USD 5.7B (2031), CAGR ~17% (Knowledge Sourcing / ResearchAndMarkets). Piano online segment ka ~38.75% hai; ukulele sab se tez barhta segment hai (CAGR 15.4%) — Mordor Intelligence.
- **Winners song-first hain, theory-first nahi:** Simply Piano ke 50M+ Google Play downloads, Flowkey ke 15M+ users, Skoove 3M+ players — sab ka pitch ek hi hai: *"Play the music you love"* — pehle din se pasandeeda gana (Flowkey, Mordor report).
- **India mein paid market asal hai:** private piano/keyboard classes aam tor pe **₹400–₹1,000/hr** ya **₹1,500–₹6,000/month**; structured 1:1 online **₹2,700–₹5,000/month** (Jam&Play fee guide 2026, UrbanPro/Artium data). Artium Academy ne March 2025 mein 252-lesson programme launch kiya — India mein bade players aa chuke hain.
- **Chord-from-audio jeet raha hai:** Moises ka Chord Finder — song upload karo, chords audio ke saath sync mil jate hain (pehle stems alag karke accuracy barhatay hain). Chordify ulta model rakhta hai: *"Give us the chords, we'll give you the songs"* + community setlists. Matlab log **gana pehle, theory baad mein** chahte hain.
- **Audio→notes ab free/open hai:** Spotify ka **Basic Pitch** — open-source, polyphonic, instrument-agnostic audio-to-MIDI (GitHub: spotify/basic-pitch). Iska matlab: user ki recording/gana upload → notes/chords nikalna ab research project nahi raha.
- **Viral pattern:** TikTok/Reels pe piano/guitar viral hone ka formula hook hai — **10–15 second ka mashhoor tukra** (aksar sped-up version, key badli hui), phir "seekho isey" tutorials (Songscription blog). Teachers bina ads ke YouTube/TikTok/Reels se students late hain (musicteacher.com guide).
- **Retention = gamification:** Duolingo evidence — streak wager se day-14 retention mein ~14% boost; streaks/leagues/quests industry standard hain, lekin sirf points kaafi nahi — asal progress dikhna chahiye warna burnout (StriveCloud analysis).

## 3. Product vision

> **India ka song-first AI music practice platform** — students apna pasandeeda (trending) gana seekhen western chords + sargam dono notation mein, rhythm patterns copy karke practice karen, parents ko weekly progress mile, aur institutes ko leads → demo → admission → progress report ka poora system mile.

Yeh Learmy ko Simply Piano (sirf piano, sirf western) aur Moises (sirf tool, koi teaching nahi) ke beech ki khaali jagah deta hai — **India-specific: sargam + Bollywood/trending songs + institutes.**

## 4. Six pillars (existing code reuse ke saath)

### A. Trending Songs Library — "gana pehle"
- Songs database: title, artist/movie, language, **chord progression**, **rhythm pattern**, BPM, difficulty, melody notes (existing Tutor lesson format), **sargam + western + chord-boxes triple view** (India differentiator — koi global app ye teeno nahi deta).
- Har song ki apni SEO page (`/songs/{slug}`: chords, pattern, sargam) — "song name chords guitar" searches Google/YouTube se free traffic late hain.
- **Trending chart + demand data:** log jo songs search karen wo log hota hai → city/language-wise "Trending in India" — ye data hi moat hai (weekly viral songs manually + AI-assisted curation; **original audio copy nahi**, apni simplified arrangement).
- Existing reuse: `AiTutorCoach` lessons = song data; `InstrumentStage` guitar chords/piano keys = song playback.

### B. Rhythm & Copy-Pattern Engine — "pattern copy karo"
- **Strumming/groove patterns library:** basic down-strums, D-DU-UDU-UDU pop pattern, folk pattern, 8-beat (keherwa-style), lo-fi pattern, piano chord arpeggio patterns — har pattern 16-step grid pe (existing `BeatVisualizer` ko step-sequencer mein upgrade).
- **Copy mode:** pattern demo bajta hai → user mic/on-screen taps se copy karta hai → onset timing score (sach wala rhythm score, abhi sirf note intervals hain).
- Har trending song ke saath uska asal **playing pattern + rhythm** attached — "viral song ka pattern seekho" hi content hook hai.

### C. AI Ear Coach — "mic sun ke samjhe"
- Abhi: pitchy se single-note pitch (done).
- Agla: **mic chord detection** (FFT chroma + triad template matching — JS mein feasible, guitar students ke liye killer feature: "C chord bajao" → sahi/ghalt foran).
- Phir: **audio upload → Basic Pitch sidecar (Python service) → notes/chords → auto-practice lesson**. Gemini coach pehle se endpoint mein ready hai (key lagate hi live).

### D. Practice OS — "roz practice, sab ko pata chale"
- Accounts + **streak/XP/daily mission** (Duolingo model), practice minutes auto-log (studio events already emit hote hain), weekly **parent report** (WhatsApp-ready text/short PDF), certificates.
- Teachers ko bhi dikhe: student ne is hafte kitni practice ki — yehi institutes ko retain karta hai.

### E. Viral Loop — "har practice ek post bane"
- Lesson/song khatam → **auto share card (PNG)**: grade, song, streak, Learmy branding.
- **7-day song challenge**, city leaderboards, referral (dost ko free month).
- Content engine institutes/tutors ke liye: weekly reels calendar — "ye trending hook 15 second mein seekho" format.

### F. Institute SaaS — asli revenue yahan hai
- **Institute dashboard:** leads CRM (existing `/api/leads` extend: status pipeline New → Demo Booked → Converted → Student), batches/students, tutor accounts, **homework assign karo (song/pattern)**, progress reports parents ko.
- **White-label:** institute ka logo/colour/name — "XYZ Music Academy powered by Learmy".
- Payments baad mein (Razorpay), pehle manual/UPI.

## 5. Monetization (India fees ke hisaab se)

| Plan | Price (illustrative) | Logic |
|---|---|---|
| Free | ₹0 | Studio + 3 lessons + demo booking — hook |
| Student Premium | ₹299/month ya ₹999/6 months | ₹2,700–5,000/month wali 1:1 class ka "practice companion" — replacement nahi, dost |
| Parent Plan | Premium + weekly reports | Parents hi India mein pay karte hain |
| Institute Starter | ₹999/month (1 batch, ~20 students) | Ek admission ki fees bhi poori cost nikal deti hai |
| Institute Growth | ₹2,499/month (5 batches + white-label) | 10 institutes = ₹24,990 MRR sirf is tier se |
| Tutor Solo | ₹499/month | Single teachers bhi market hain |

## 6. Phased roadmap

| Phase | Kya banta hai | Kyun pehle |
|---|---|---|
| **1 — Song-first core** (next) | Songs DB + library UI + har song ki SEO page, **rhythm pattern trainer** (step grid + copy mode), practice log + streak, share card (PNG), trending list | Bina songs ke koi retention/viral nahi; pattern trainer = "viral song seekho" hook |
| **2 — Institute system** | Dashboard, leads CRM pipeline, batches/homework, parent weekly reports, white-label, Razorpay payments | Yahan se paisa aata hai; Phase 1 ka data demo mein dikhane ke kaam aata hai |
| **3 — AI ear upgrade** | Mic chord detection, Basic Pitch sidecar (upload → notes → lesson), Gemini live coaching, adaptive difficulty | Moat + premium pricing; tech ab open-source se ready hai |

## 7. Go-to-market (research-backed)

1. **Free demo funnel** (already built) → 10 pilot institutes free → case study ("30 demos mein 11 admissions").
2. **Reels/Shorts content:** trending hook (10–15 sec) + "pattern copy karo" format; tutors ko creator affiliate (20% commission).
3. **SEO:** har trending song ki chords/sargam page — long-tail searches ("XYZ song guitar chords sargam") = free compounding traffic.
4. Parents/community: WhatsApp reports + school workshops.

## 8. KPIs

Activation (2 min mein pehla gana baja?) · D7 retention · Demo booking conversion % · Share-card rate · Institutes activated & students/batch.

## 9. Risks / legal dhyaan

- **Copyright:** apps mein original audio/lyrics copy **nahi** — apni simplified arrangements, chord facts, aur public-domain/traditional material. Viral songs ke liye arrangement + takedown-ready process rakho.
- YouTube/audio scraping ToS ke khilaf hai — demand data ke liye search trends dekho, audio copy mat karo.
- Mic sirf HTTPS/localhost pe (fix ho chuka hai — `lerd secure`).
- Marketing mein accuracy ke daway zyada na karo; pehle pilot institutes se real numbers lo.

## 10. Existing code → reuse map

| Abhi hai | Advanced mein kya banega |
|---|---|
| `BeatVisualizer` (metronome boxes) | Pattern step-sequencer + copy-mode scoring (Pillar B) |
| `InstrumentStage` (5 instruments) | Song playback surface — har song isi stage pe baje/sikhe (A) |
| `AiMicTuner` (pitchy) | Mic chord detection + Basic Pitch lessons (C) |
| `AiTutorCoach` (3 lessons + report card) | Songs library engine + share card + certificates (A, E) |
| `/api/leads` + `/api/ai-feedback` | Institute CRM pipeline + Gemini live coach (F, C) |
| `studio.blade.php` + routes | Song SEO pages `/songs/{slug}` (A) |

## Sources

- Online music education market $2.6B→$5.7B, CAGR 17% — https://www.knowledge-sourcing.com/report/online-music-education-market
- Piano 38.75% share, Simply Piano 50M+ downloads, Skoove 3M players — https://www.mordorintelligence.com/industry-reports/online-music-education-market
- Flowkey 15M+ users, "Play the music you love" — https://www.flowkey.com/en
- India piano class fees ₹400–1,000/hr, ₹2,700–5,000/month structured — https://www.jamandplay.com/blog/keyboard-piano-class-fees-in-india
- Moises Chord Finder (upload → synced chords) — https://moises.ai/features/chord-finder/
- Chordify song-first model — https://chordify.net/
- Spotify Basic Pitch (open-source audio→MIDI) — https://github.com/spotify/basic-pitch
- TikTok hook learning (10–15 sec) — https://www.songscription.ai/blog/learn-tiktok-songs-on-piano
- Teachers ka social promotion — https://musicteacher.com/resources/how-to-promote-music-lessons-on-youtube-and-social-media
- Duolingo gamification/retention evidence — https://www.strivecloud.io/blog/gamification-examples-boost-user-retention-duolingo
