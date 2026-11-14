# Worker Report — Review round 1 (2026-11-14)

Protocol followed: did not edit `.claude/cto-review.md`. No Phase 2 work started. `patterns.md` conventions (response envelope, PHP Haversine, single JWT guard) untouched except where explicitly noted as a bugfix.

## Task 1 — End-to-end browser verification: DONE (hourly fully; fixed-price mostly, user finished the tail manually)

Ran via Playwright against `npm run dev` (Windows-side, port 5191, reached through the WSL vEthernet IP since `localhost` doesn't cross the WSL/Windows boundary here) and `php artisan serve --port=8787`.

**Hourly mission — fully verified, every step clicked through in the real app:**
register particulier + 2 artisans (one in-radius, one out-of-radius) → artisan profile (rate/radius/lat-lng via a stubbed `navigator.geolocation`, real geolocation is blocked on this plain-HTTP non-localhost origin by browser security, not an app bug) → categories → particulier posts hourly mission → **radius filter confirmed**: in-radius artisan sees it, out-of-radius artisan doesn't → artisan quotes → particulier accepts → **decline-then-reassign confirmed** (artisan declines, mission reopens, re-quotes, re-accepts) → artisan accepts assignment → starts timer (live countdown rendered, e.g. `00:01:53`) → particulier ends → `final_amount` auto-computed, status `completed` → **review gate confirmed in the UI in both directions**: both `POST /missions` (particulier) and direct navigation to `/missions/browse` (artisan) were blocked/redirected to `/reviews/pending` until each side's own review was submitted, then unblocked → messaging exchanged both directions inside `MissionDetailView`, visible to both parties → terminal `reviewed` state confirmed.

**Fixed-price mission — created, quoted, quote accepted by particulier (status `assigned`) in-browser; user took over manually for the remaining steps (artisan accept → submit-amount → particulier confirm-amount → reviews) after instructing me to stop automating.** The fixed-price state machine itself (submit-amount/confirm-amount) is independently covered by `tests/Feature/MissionFixedPriceFlowTest.php` (Task 2), so this isn't an unverified code path — only the UI click-path for that tail wasn't driven by me.

### Bugs found and fixed

**Bug 1 — `IonRouterOutlet` crash on every page load (CRITICAL, blocked all browser testing until fixed)**
- Symptom: console showed `[Vue warn]: injection "navManager" not found` / `injection "viewStacks" not found` at `<IonRouterOutlet>`, followed by `TypeError: Cannot read properties of undefined (reading 'getCurrentRouteInfo')`. App still rendered (Vue error boundary absorbed it) but Ionic's internal navigation stack was broken.
- Cause: `src/router/index.ts` built the router with plain `vue-router`'s `createRouter`/`createWebHistory`. Ionic Vue's `<IonRouterOutlet>` depends on navigation-manager context (`navManager`, `viewStacks`) that is only wired up when the router comes from `@ionic/vue-router`'s `createRouter` (a thin wrapper around vue-router that adds Ionic's view-stack integration) — official Ionic Vue requirement, not something our route guards/meta logic needed to know about.
- Fix: `src/router/index.ts:1` — changed `import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'` to `import { createRouter, createWebHistory } from '@ionic/vue-router'` (keeping `RouteRecordRaw` import from `vue-router` since that type isn't re-exported). No other router logic changed.
- Verified: console errors gone after fix (confirmed via `browser_console_messages`, 0 errors/warnings on reload), and all subsequent navigation/page-transition testing worked cleanly for the rest of the session.

**Bug 2 — duplicate review submission crashes with a raw 500 instead of a clean 409 (found while writing Task 2 tests, fixed since it's a one-line, same-pattern fix — not Phase 2)**
- Symptom: `POST /missions/{id}/reviews` a second time (same mission, same author) hit the DB's `unique(mission_id, author_id)` constraint and bubbled up as an unhandled `QueryException` → 500, leaking a stack trace instead of the app's normal `{status:'error', message, errors}` envelope.
- Cause: `ReviewService::submit()` (`app/Modules/Marketplace/Services/ReviewService.php`) called `Review::create()` directly with no pre-check for an existing review by that author on that mission.
- Fix: `app/Modules/Marketplace/Services/ReviewService.php:23-25` — added `if ($mission->reviews()->where('author_id', $author->id)->exists()) { throw new MissionStateException('You have already reviewed this mission.'); }` before the `Review::create()` call, matching every other business-rule violation in this service (409, not 500).
- Verified: `tests/Feature/ReviewGateTest.php::test_second_review_on_same_mission_by_same_author_is_rejected` now asserts 409 and passes.

### Note on test environment vs. app code
Two things that look like bugs but aren't:
1. Browser geolocation (`navigator.geolocation.getCurrentPosition`) fails with "Only secure origins are allowed" when the app is served over plain HTTP on a non-`localhost` address (our WSL↔Windows bridge IP). This is standard browser security, not an app defect — I stubbed it via Playwright's `addInitScript` for testing purposes only; no app code changed.
2. `npm install` run from WSL against the Windows-mounted `/mnt/c` drive repeatedly stalled/corrupted (`EACCES` on file renames) — a known WSL2 DrvFs filesystem-bridge issue, not a dependency problem. Resolved by having the user run `npm install`/`npm run dev` from a native Windows shell instead (reached from WSL via `cmd.exe` interop for the dev server, so Playwright could still drive it).

## Task 2 — Formalize backend tests: DONE, `php artisan test` green (16/16)

Added `phpunit.xml` sqlite `:memory:` config (was commented out by default) and 5 new Feature test files covering exactly the smoke-script surface from the earlier curl session, plus one real bug found along the way (see below).

```
Tests\Unit\ExampleTest
  ✓ that true is true

Tests\Feature\AuthTest
  ✓ particulier can register and receive a token
  ✓ artisan can register and receive a token
  ✓ login with valid credentials returns token
  ✓ login with invalid credentials is rejected
  ✓ unauthenticated request to protected route returns 401 json
  ✓ me returns authenticated user

Tests\Feature\MessagingTest
  ✓ participants can exchange messages once assigned
  ✓ non participant cannot read or send messages

Tests\Feature\MissionFixedPriceFlowTest
  ✓ full fixed price mission lifecycle
  ✓ particulier cannot confirm amount before artisan proposes it

Tests\Feature\MissionHourlyFlowTest
  ✓ full hourly mission lifecycle with decline and reassign
  ✓ artisan cannot submit quote on non open mission

Tests\Feature\ReviewGateTest
  ✓ review gate blocks mission creation and quote submission until reviewed
  ✓ second review on same mission by same author is rejected
  ✓ artisan rating recomputes after each review

Tests:  16 passed
Time:   12.74s
```

### Bug found while building the test harness (infrastructure, not app code)

**tymon/jwt-auth resolves the wrong user across sequential requests within one PHPUnit test method**
- Symptom: a test that logs in as user A then immediately makes an authenticated request as user B (different bearer token) gets user A's identity back. Concretely: `EnsureRole` middleware debug logging showed the correct bearer token (JWT `sub` claim matching the new user) arriving on the request, but `$request->user()` still resolved to whichever user had authenticated *first* in that test method.
- Root cause (traced with temporary debug logging, since removed): two separate long-lived caches, not one.
  1. `Tymon\JWTAuth\JWTGuard::$user` — set once per guard instance and never cleared by `setRequest()`. `Illuminate\Auth\AuthManager::forgetGuards()` fixes this one (forces a fresh `JWTGuard`).
  2. `Tymon\JWTAuth\JWT::$token` — cached on the `tymon.jwt` **singleton** bound in the container (shared across *all* guards, not torn down by `forgetGuards()`). `JWT::getToken()` only re-parses the Authorization header when `$token === null`; after the first successful parse it never does again for the lifetime of that singleton. Laravel's HTTP test client reuses the same application container across every `$this->postJson()`/`getJson()` call within a test method (it isn't a real new process per request), so this singleton survives and silently serves the first user's token forever.
- Fix: `tests/TestCase.php:22-28` — overrode `call()` (the common entry point under `postJson`/`getJson`/`putJson`) to call both `$this->app['auth']->forgetGuards()` **and** `$this->app['tymon.jwt']->unsetToken()` before every request.
- Scope: test-harness only. No production code touched — this is purely how the PHPUnit HTTP test client exercises the app, not a bug in the running API (a real browser/mobile client never reuses one container across requests the way the test client does).

## Task 3 — Notifications view: DONE

- `src/views/notifications/NotificationsView.vue` (new) — list view calling `notification.apis.ts`'s `listNotifications()`/`markNotificationRead()`, pull-to-refresh, tap-to-mark-read. Deliberately tiny per the brief: no push, no badges, no polling.
- Route added: `src/router/index.ts` — `{ path: '/notifications', name: 'notifications', component: ..., meta: { auth: true } }`.
- Nav links added from both role homes: `src/views/missions/BrowseMissionsView.vue` and `src/views/missions/PostMissionView.vue` toolbar `ion-buttons`.
- `npx vue-tsc --noEmit -p tsconfig.json` → exit code 0, no output (0 errors), confirmed after all Task 3 changes.

## Files changed this round

**Backend (`sos-maison-api`):**
- `app/Modules/Marketplace/Services/ReviewService.php` — duplicate-review guard (Bug 2 fix)
- `phpunit.xml` — enabled sqlite `:memory:` for tests
- `tests/TestCase.php` — rewritten: `call()` override (JWT cache fix), `registerAndLogin()`, `seedCategory()` helpers
- `tests/Feature/ExampleTest.php` — deleted (tested a web route `/` that doesn't exist in this API-only app)
- `tests/Feature/AuthTest.php` — new
- `tests/Feature/MissionHourlyFlowTest.php` — new
- `tests/Feature/MissionFixedPriceFlowTest.php` — new
- `tests/Feature/ReviewGateTest.php` — new
- `tests/Feature/MessagingTest.php` — new

**Mobile (`sos-maison-api-web-mobile`):**
- `src/router/index.ts` — switched to `@ionic/vue-router`'s `createRouter`/`createWebHistory` (Bug 1 fix); added `/notifications` route
- `src/views/notifications/NotificationsView.vue` — new
- `src/views/missions/BrowseMissionsView.vue` — added Notifications nav link
- `src/views/missions/PostMissionView.vue` — added Notifications nav link

No changes to: response envelope, PHP-side Haversine (`MissionService::distanceKm`), single-JWT-guard design, or anything Phase 2.

---

# Worker Report — Review round 2 (2026-11-14)

Round 1 verdict read from `.claude/cto-review.md`: ✅ APPROVED. Executed the three remaining items in order; did not edit `.claude/cto-review.md`.

## Item 1 — NotificationsView error handling: DONE

`src/views/notifications/NotificationsView.vue` — `load()` and `markRead()` now follow patterns.md §4 exactly: wrapped in `try/catch`, caught errors go through `errorMessage(e)` into `useToastStore().show(..., 'danger')`, same shape as every other view (e.g. `PostMissionView.vue`). No behavior change on the happy path.

Proof — `npx vue-tsc --noEmit -p tsconfig.json` after the change:
```
exit=0
```

## Item 2 — Repo hygiene: DONE

Deleted `/mnt/c/wamp64/www/Sosmaison/.playwright-mcp/` (77 files — snapshot/console-log/page-yml test artifacts from the round-1 browser session). `.claude/` confirmed untouched before and after:
```
active-tasks.md  cto-baseline-round1.sha1  cto-review.md  memory.md  patterns.md  sessions  settings.local.json  worker-report.md
```

## Item 3 — git init: DONE (user confirmed first, per instruction)

Asked the user via an explicit yes/no confirmation before touching anything; they approved. Then:

1. Confirmed no pre-existing repo: `git status` → `fatal: not a git repository`.
2. Wrote `.gitignore` at repo root covering everything specified (`node_modules/`, `vendor/`, `.env`, `database/*.sqlite`, `storage/logs/`, `storage/framework/cache/data/`, `.phpunit.result.cache`, `dist/`, `.playwright-mcp/`) plus a couple of directly-related additions in the same spirit: `.env.*` (with `!.env.example` kept trackable) since multiple env files exist across the two sub-projects, and `storage/framework/{sessions,views}/` alongside the explicitly-named `cache/data/` (same Laravel directory family, same reason to exclude).
3. `git init` at `/mnt/c/wamp64/www/Sosmaison`.
4. `git add -A` then inspected `git status` in full before committing — confirmed `vendor/`, `node_modules/`, `.env`, and the sqlite db were all correctly excluded; 188 files staged.
5. One initial commit (`a056ef0`): "Initial commit: SOSMaison Phase 1 (backend + mobile)".

Proof:
```
$ git log --oneline
a056ef0 Initial commit: SOSMaison Phase 1 (backend + mobile)

$ git status
On branch master
nothing to commit, working tree clean
```

## Final verification (both suites rerun after all round-2 changes)

```
Tests:  16 passed
Time:   12.81s
```
```
$ npx vue-tsc --noEmit -p tsconfig.json; echo "exit=$?"
exit=0
```

## Files changed this round
- `sos-maison-api-web-mobile/src/views/notifications/NotificationsView.vue` — error handling (Item 1)
- `.playwright-mcp/` — deleted (Item 2)
- `.gitignore` — new (Item 3)
- `.git/` — initialized, one commit `a056ef0` (Item 3)

No changes to: response envelope, PHP-side Haversine, single-JWT-guard design, Capacitor packaging, pre-mission messaging, or anything Phase 2.
