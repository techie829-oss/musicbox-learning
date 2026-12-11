# Single Institution → SaaS Conversion Checklist

Learmy currently runs in **single-institution mode** (`LEARMY_SINGLE_INSTITUTE=true`):
one academy owns the public homepage, branding, demo leads and student records.
The database is already multi-tenant (every institute-owned table has
`institute_id`, every dashboard query is scoped), so converting to SaaS is a
configuration + routing change, **not** a data migration.

## What single-institution mode does today

| Area | Single mode (`true`) | SaaS mode (`false`) |
|---|---|---|
| `GET /` | Academy landing page (`institute-home`) with demo form | Studio app (platform homepage needs building) |
| `POST /api/leads` | Auto-assigned to the primary institute | Unassigned → institute claims it in CRM |
| Institute registration | Blocked (redirect to login) | Open (`/institute/register`) |
| Student registration institute | Forced to primary institute | Student selects institute |
| Studio branding | Primary institute name/logo/tagline | Default Learmy branding |
| `GET /api/institute` | `single_mode: true` + primary profile | `single_mode: false` |

Primary institute resolution: `Institute::primary()` — `LEARMY_PRIMARY_INSTITUTE_SLUG`
env wins, otherwise the oldest active institute.

## Conversion steps (SaaS launch)

1. **Flip the flag:** set `LEARMY_SINGLE_INSTITUTE=false` in production `.env`, `php artisan config:clear`.
2. **Platform homepage:** replace the `/` fallback (currently the Studio) with a SaaS
   marketing page (features, pricing, register CTA) — reuse `institute-home.blade.php` sections.
3. **Per-institute domains (the real work):** route by subdomain
   (`suracademy.learmy.com`) or custom domain → resolve institute in middleware,
   inject as the request's institute, and make `Institute::primary()` honor it.
   Dashboard/lead/student queries already scope by `institute_id`, so this is
   mostly host-resolution + branding injection; Studio branding API should
   return the host-resolved institute instead of the global primary.
4. **Onboarding:** keep `/institute/register`, add plan limits (starter/growth)
   enforcement + Razorpay subscriptions per institute (plan column exists).
5. **Lead sources:** decide claim model — country-wide lead pool with claim
   (current SaaS behaviour) vs. direct assignment by institute subdomain
   (recommended: subdomain visitors auto-assign, platform visitors claim).
6. **Data isolation audit:** re-run `InstituteDashboardTest` +
   `SingleInstituteModeTest::test_saas_mode_restores_multi_institute_behaviour`
   against a production-like seed; verify every dashboard query uses
   `where('institute_id', ...)`.
7. **Parent/student accounts:** unchanged — they already carry `institute_id`
   and link to institute-scoped student records.

## Rollback

Set `LEARMY_SINGLE_INSTITUTE=true` again — no data changes needed; the primary
institute keeps serving its homepage and leads.
