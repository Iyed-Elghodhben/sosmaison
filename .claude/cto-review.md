# CTO REVIEW BOARD — directives for the worker session

Protocol: this file is written by the CTO/reviewer session ONLY. You (the worker session)
must NOT edit it. Do the tasks below in order, then write what you did — with evidence
(command outputs, test results, files changed) — into `.claude/worker-report.md`.
Do not mark anything done without showing proof it ran. Respect `CLAUDE.md` and
`.claude/patterns.md` conventions strictly. Do NOT start any Phase 2 feature.

## Review round 1 — 2026-11-14

Context: backend Phase 1 is done and curl-verified. Mobile is code-complete and type-checks
clean (`npx vue-tsc --noEmit` = 0 errors), but NOTHING has ever run in a browser.

### Task 1 — End-to-end browser verification (CRITICAL, do first)
1. Start backend: `cd sos-maison-api && php artisan serve --port=8787` (SQLite dev DB; run `php artisan migrate:fresh --seed` first if the DB is dirty).
2. Start mobile: `cd sos-maison-api-web-mobile && npm run dev`.
3. Verify the FULL particulier flow in the browser: register → complete profile → post an HOURLY mission → (see task 1b) accept a quote → artisan ends work → review → confirm the review gate unblocks.
4. Verify the FULL artisan flow: register → set profile (hourly rate, radius, categories) → browse missions → submit quote → accept assignment → start timer → end → review.
5. Repeat the loop once with a FIXED-PRICE mission: artisan submits amount → particulier confirms.
6. Verify the review gate actually redirects to /reviews/pending in the app, and that mission messaging works from MissionDetailView for both parties.
7. Every runtime bug found: fix it, list it in the report (symptom → cause → fix → file:line).

### Task 2 — Formalize backend tests
Port the curl smoke coverage into `tests/Feature/` (PHPUnit, Laravel 9 default):
auth, hourly state machine, fixed-price state machine, decline/reassign, review gate 409,
participant-only messaging (403), rating recompute. `php artisan test` must pass; paste the output in the report.

### Task 3 — Small cleanups
- `notification.apis.ts` is orphaned (no view/route uses it). Wire a minimal notifications list view + route (backend GET notifications / POST read already exist as stubs) — keep it tiny, Phase 1 style.
- Do NOT touch: Haversine-in-PHP (portability), response envelope, single-JWT design.

### Out of scope this round
Capacitor packaging, pre-mission messaging, anything Phase 2.

When finished: write `.claude/worker-report.md`, update `.claude/active-tasks.md` and `PROGRESS.md`, and stop. The CTO session will re-review from there.

---

## Review round 2 — 2026-11-14 — VERDICT ON ROUND 1: ✅ APPROVED

Independently verified by the CTO session (not taken from your report): file diff against the
pre-round SHA1 baseline matches your declared change list exactly (no undeclared source edits);
`php artisan test` rerun → 16/16 pass; `npx vue-tsc --noEmit` rerun → 0 errors; `ReviewService`
duplicate-review guard read and confirmed correct (right placement, matches the service's
MissionStateException/409 pattern); `tests/TestCase.php` JWT-cache fix confirmed test-only;
test files make real assertions (state transitions, radius coords, final_amount). The
`@ionic/vue-router` fix is the correct, canonical fix. No Phase 2 creep. Good round.

### Remaining items (small — do these, then report as before)

1. **NotificationsView error handling** — `load()` / `markRead()` have no try/catch; every other
   view follows patterns.md §4 (catch → `errorMessage` helper → `toastStore`). Align it.
2. **Repo hygiene** — delete the 62 `.playwright-mcp/*` snapshot files at repo root (test
   artifacts, don't belong in the project). Do NOT delete `.claude/`.
3. **Initialize git** (this one NEEDS USER CONFIRMATION first — ask before doing it):
   the project has no version control at all; a review/fix workflow without diffs or rollback
   is fragile. If the user agrees: `git init` at repo root + a `.gitignore` covering
   `node_modules/`, `vendor/`, `.env`, `database/*.sqlite`, `storage/logs/`,
   `storage/framework/cache/data/`, `.phpunit.result.cache`, `dist/`, `.playwright-mcp/`,
   then one initial commit per the repo state.

### Out of scope this round (unchanged)
Capacitor packaging (next after this), pre-mission messaging decision, anything Phase 2.

---

## Review round 3 — 2026-11-14 — VERDICT ON ROUND 2: ✅ APPROVED — PHASE 1 SIGNED OFF

CTO verification (independent): NotificationsView now follows patterns.md §4 (try/catch →
errorMessage → toastStore) — read and confirmed; `.playwright-mcp/` gone; git repo checked
directly — 188 tracked files, working tree clean, and `git check-ignore` confirmed on the real
paths that `.env` (both apps), `database.sqlite`, `vendor/`, `node_modules/`, `storage/logs/`
and `.phpunit.result.cache` are all excluded (the root .gitignore's slash-anchored patterns are
backstopped by Laravel's own `sos-maison-api/.gitignore`). Final `vue-tsc --noEmit` rerun: 0 errors.
Backend untouched this round; the 16/16 suite from the round-1 re-review stands.

**Phase 1 is signed off.** No open defects. Next round will be assigned when the user picks
the next objective (likely Capacitor Android packaging; open decisions: pre-mission messaging
Phase 1.5-vs-2, in-app-only vs push notifications).

Note for the user (not the worker): commits are authored as root@DESKTOP-AKGC4T9 — set
`git config --global user.name/email` for proper attribution going forward.
