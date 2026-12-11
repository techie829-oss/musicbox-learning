# Learmy AI Music Studio

An AI-assisted music practice platform: a Vue 3 + Tone.js studio (piano,
synth, guitar, violin, drums), a trending-songs library with sargam and
chord views, rhythm-pattern training, a microphone pitch tuner, and an
institute dashboard with leads CRM, batches, homework and parent reports.

Currently deployed in **single-institution mode** (`LEARMY_SINGLE_INSTITUTE=true`):
one academy owns the public homepage, demo leads and student records.
See `docs/SINGLE-TO-SAAS.md` for the conversion path to multi-tenant SaaS,
and `docs/LEARMY-ADVANCED-PLAN.md` for the product research and roadmap.

## Structure

```
learmy-app/          Laravel 13 + Vue 3 application (the product)
docs/                Product research, roadmap, SaaS conversion checklist
_reference-repos/    Local reference clones (not committed)
```

## Run locally

```bash
cd learmy-app
composer install
cp .env.example .env        # set APP_KEY via `php artisan key:generate`
php artisan migrate --seed  # includes songs, patterns, demo academy
npm install
npm run build               # or `npm run dev` for HMR
php artisan serve           # see note below
```

> On Lerd-managed machines (Podman), `php artisan serve` binds inside the
> container and is not reachable from the host. Use the Lerd site instead:
> `lerd link learmy` + `lerd secure`, then open `https://learmy.test`.

## Demo accounts (local seed only)

| Role      | Email               | Password     |
|-----------|---------------------|--------------|
| Institute | demo@learmy.test    | password123  |
| Student   | student@learmy.test | password123  |
| Parent    | parent@learmy.test  | password123  |

## Key pages

- `/` — academy homepage (single-institution mode) with demo booking form
- `/studio` — practice studio (instruments, songs, rhythm trainer, mic tuner, AI coach)
- `/songs/{slug}` — SEO song pages (chords, sargam, rhythm pattern)
- `/institute/login` — academy dashboard (leads CRM, batches, students, homework, reports)
- `/account/login` — student / parent login
