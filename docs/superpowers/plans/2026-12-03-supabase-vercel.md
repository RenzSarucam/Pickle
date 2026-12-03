# Supabase and Vercel implementation plan

> **For agentic workers:** Use executing-plans for native implementation and one final independent review.

**Goal:** Verify PostgreSQL compatibility and prepare the existing Laravel/Livewire application for Supabase and Vercel without losing local data or disclosing secrets.

**Spec:** `docs/SUPABASE_SETUP.md` and the user's chosen Supabase + Vercel deployment. The user explicitly requested continuation after successful read-only connection checks and confirmed their Vercel account is ready.

**Architecture:** Preserve Laravel/Livewire and the control-row locking model. Use Supabase transaction pooling with native one-shot parameters (named prepares disabled), persistent S3-compatible uploads, and an authenticated HTTP reconciliation endpoint. Deploy with the official Vercel Container Runtime (beta) using FrankenPHP and external database/session/cache storage.

**Constraints:** Existing `.env` and data are preserved. Never run tests against Supabase. Disposable local PostgreSQL targets use localhost port 55432 and randomly named `pickle_<16 hex>_test` databases. No migrations during image build/startup. No demo seed data or default passwords. Passwords/keys stay in ignored environment files. No repository push or public deployment without an authenticated target.

## Task 1: PostgreSQL integration

- [x] Test database isolation rejects cloud and non-test PostgreSQL targets without connecting.
- [x] Extend test bootstrap, worker guards, and concurrency assertions for local PostgreSQL alongside MySQL.
- [x] Provision a workspace-local PostgreSQL test service; migrate a fresh isolated database.
- [x] Run the full unit/feature/concurrency suite against PostgreSQL; fix incompatibilities with regression tests. Preserve SQLite regression coverage.

## Task 2: Serverless deployment

- [x] Test authenticated reconciliation rejects absent/incorrect secrets and expires overdue sessions for authorized calls.
- [x] Add protected POST reconciliation route with constant-time bearer-secret comparison and no CSRF requirement for this endpoint alone.
- [x] Add persistent upload configuration without changing default local behavior. Test player and branding uploads use the configured disk and render its URLs.
- [x] Add locked dependency for Laravel's S3 adapter and configure Supabase-compatible storage (private bucket, signed display URLs).
- [x] Add Dockerfile, Caddy config, startup script, Vercel config, and upload exclusions. Install all required extensions, build assets, set temporary writable storage, trust hosting proxy for HTTPS, retain database sessions/cache. Include shared temporary Livewire uploads so different instances can finish upload requests.
- [x] Build/test the container where the local Docker daemon is available; otherwise record the concrete unavailable check.

## Task 3: Supabase preparation and handoff

- [x] Verify existing Supabase application tables before migration; use a confirmed session-mode or direct connection for migrations.
- [x] Apply normal additive application migrations after local compatibility tests pass; do not import local/demo records.
- [x] Prepare private deployment environment and step-by-step instructions for storage keys, admin provisioning, and every-minute protected scheduler.
- [x] Run final SQLite/PostgreSQL suites, build, format/syntax checks; one fresh reviewer; fix important findings.
- [ ] Report exact verified state, local file handoff, and remaining user dashboard/account steps. Do not claim public deployment without a working URL.

## Review focus

Isolation bypass through DB_URL/cached config; PostgreSQL boolean, sequence, and lock semantics; concurrent report consistency; missing/incorrect scheduler bearer secret; uploads spanning container instances; private secrets included in build context; runtime schema mutation; missing production app key.

## Rulings and progress

- Work in the existing `build/pickle-geng` branch and shared workspace. The user has ongoing native execution approval; do not interrupt for another implementation-method selection.
- Vercel's official container support supersedes the older community PHP runtime proposal. It is beta; actual deployment verification remains required.
- Ruling: native one-shot parameters replace emulation after the initial PostgreSQL suite proved boolean writes fail with emulated bindings. The corrected suite passed 82 tests / 371 assertions and a read-only boolean probe passed on Supabase.
- Ruling: sort report game rows by game number. PostgreSQL physical row order changed after updates; the existing concurrent report test caught it and passes after the fix.
- Review: addressed two P2 findings with explicit stale S3 temporary-upload cleanup (RED then GREEN) and vendor pagination templates copied into the asset stage. No other correctness issues reported. Cloud storage and actual Vercel integration remain unverified.
- Supabase migration completed after verified empty public-schema preflight; control row 1, staff 0, players 0. No local or demo data imported.

- Final evidence: PostgreSQL 83 tests / 375 assertions; SQLite 80 passed, 1 skipped / 338 assertions; Vite, Pint, Composer validation, and Debian container build passed. Container HTTP checks passed with read-only root and temporary writable storage. Private environment copy verified without printing secrets.
- Pending user actions: private Supabase Storage bucket and S3 keys (user requested guidance; Storage > New bucket instructions sent), initial administrator, authenticated Vercel repository import/environment setup, and every-minute scheduler after a deployment URL exists.
