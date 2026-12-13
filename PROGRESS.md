# SOSMaison — Progress

Live status for this project. Read this first in any new session instead of re-deriving scope from scratch. Working memory: `.claude/` (active-tasks.md = plan détaillé, memory.md = décisions, patterns.md = conventions code, worker-report.md = detailed proof-of-work for the last CTO review round). Project guide: `CLAUDE.md` (root).

Last updated: 2026-12-13 (session: finished an in-progress, undocumented i18n (FR/EN/AR) migration found sitting unfinished in the working tree — see new section below. Previous entry, 2026-11-19, kept below for history).

## ⚠️ IN PROGRESS — read `.claude/active-tasks.md` first

### i18n (French/English/Arabic) — completed this session (2026-12-13), not yet committed
The working tree already had most of a multi-language feature (vue-i18n, `LocaleService`/`localeStore`, `LanguageSwitcher.vue` on both profile screens, `translations/{fr,en,ar}.json`, RTL via `<ion-app :dir>`) from an earlier, undocumented session — 12 of 16 views were migrated, 4 were untouched, and one migrated view (`ArtisanPublicProfileView.vue`) had a real bug: it called `t()`/`categoryName()` in its template without ever calling `useI18n()`/`useCategoryName()` in `<script setup>`, so it would have thrown at runtime. Fixed that, migrated the 4 remaining views (`LoginView`, `RegisterView`, `PendingReviewsView`, `SubmitReviewView`, plus `BrowseArtisansView` which turned out to also be unmigrated), and localized 3 call-related error strings in `CallService.ts` (a non-component service, so it uses `i18n.global.t(...)` directly instead of the `useI18n()` composable). Confirmed via repo-wide grep that zero hardcoded French strings remain outside `translations/`. `vue-tsc --noEmit` → 0 errors. **Not yet verified in-browser or on-device** — `npm run dev`/`npm run build` fail in this WSL shell because the installed `rolldown` native binding is Windows-only (`win32-x64-msvc`), consistent with the existing "run npm from Windows, not WSL" rule — needs a Windows-side `npm run dev` to actually click through the language switcher and eyeball the Arabic RTL layout before committing.

**Committed and pushed to `origin/master`** (commits `6b9f098` through `ec95bdf`): Laravel 9→12/PHP 8.2 upgrade, Reverb setup, real-time mission messaging + WebRTC voice calling, mission live-sync with notification sound, and a messaging/call UI cleanup — all verified end-to-end in-browser.

**Still not committed** (everything below, plus the TLS fix, the global-call feature, and this session's fixes — all in the working tree): real-time messaging/calls on Android fixed via a self-signed TLS cert on Reverb (pinned Android trust-anchor) + HTTPS dev vite server, since `pusher-js` forces `wss://` whenever the page itself is `https://` (which Capacitor always is).

**Voice call cross-device — confirmed working**, including this session: a real phone call connected end-to-end (offer→ringing→native notification→accept→answer→**in-call, both sides, real microphone**) between a browser (artisan) and the physical Infinix X6525 (particulier). First time this exact path has ever been exercised on real hardware. The connection dropped a few seconds after connecting on one attempt — plausibly the already-known STUN/NAT limitation (TURN servers were added specifically for this), not a regression; worth re-testing with both ends on the same LAN to rule out the WSL-hosted test browser's network path being the culprit.

**Ringtone sound — confirmed working on BOTH caller and callee**, including the phone. Caller side was confirmed last session; this session confirmed the callee (phone) side too, via the same `AudioContext.prototype.createOscillator` monkey-patch technique (24 oscillators created during a 3s window while ringing) — this was the one carryover item from last session that couldn't be finished then (USB/ADB drop).

**Code review this session found 3 real bugs in the global-call feature, all fixed and type-checked (`vue-tsc` 0 errors)**:
1. `CallManager.removeCallSession()` never actually closed the `RTCPeerConnection`/microphone on logout or role-switch mid-call — the mic kept streaming after "logout." Fixed: now calls `session.endCall(true)` before tearing down. Also reordered `auth.ts`'s `purgeAuth()` to clear call sessions *before* disconnecting Echo, so the hangup whisper actually reaches the peer.
2. `CallManager.ensureCallSession()`'s "first caller wins" pattern silently dropped the error-toast callback on every mission page visit (a store fetch always created the session first, with no `onError`, before the page's own call wired one up). Fixed: now re-attaches `onError` on an existing session too.
3. Accepting a call from a freshly-created `CallSession` (e.g. after the app process was restarted) had no `pendingOffer` and silently no-op'd forever. Fixed: added a `call-offer-request`/resend handshake in `CallService.ts` — a session with no offer on file now asks the caller to resend it and auto-completes the accept once it arrives, instead of dying silently.

**Also this session**: removed a duplicated call-banner UI (both `GlobalCallOverlay.vue` and `MissionDetailView.vue` were independently rendering "Appel entrant"/Accepter/Refuser at once) — `MissionDetailView.vue` now only owns the "start call" button; all ringing/calling/in-call UI feedback is owned by the global overlay everywhere, including on the mission's own page.

**Real bug found and fixed on-device**: `IncomingCallActivity` (the native full-screen "Appel entrant" screen meant to show over the lock screen) used `AppTheme.NoActionBarLaunch` — which is literally the app's *splash screen* theme (`parent="Theme.SplashScreen"`, `android:background="@drawable/splash"`), reused by mistake. On the real device this left the screen **permanently stuck showing the blue splash logo**, never showing the actual Accepter/Refuser buttons — reproduced twice, confirmed not a timing issue. Fixed by switching to the existing non-splash `AppTheme.NoActionBar` and using the real `android:showWhenLocked`/`android:turnScreenOn` manifest attributes (the previously-used `android:showOnLockScreen` was a real but unrelated/deprecated attribute — doesn't break the build, just does nothing useful here). Rebuilt and reinstalled clean; `BUILD SUCCESSFUL` confirms the new attributes are valid.

**⚠️ Known limitation, confirmed this session (important, affects the whole feature's real-world usefulness)**: the global-ring feature only works reliably while the app is **open or very recently backgrounded**. Locking the screen (not just fully closing the app) puts the WebView in the background from Android's perspective, and without a foreground service, the Echo WebSocket connection is at serious risk of being suspended within seconds-to-minutes — especially on this OEM's (Infinix/XOS) aggressive power management, independent of the battery-optimization exemption already granted (that exemption only protects against Doze, not general background throttling). If the WebSocket is dead, the call offer never arrives, so the (now-fixed) native full-screen notification never even gets triggered — there's nothing to show. **This means "rings even when the phone is locked" is not realistically achievable without either a persistent foreground service (adds a permanent "SOSMaison is running" notification, and can still be killed by sufficiently aggressive OEM battery managers) or FCM push** (the proper fix, already deferred to Phase 2 in `CLAUDE.md`). Scope this session actually delivers: rings reliably while the app is open on any screen, or backgrounded for a short window — not "rings whenever the phone is locked," which was the original ask but turns out to need FCM to do properly.

Also still open: user sent an ambiguous message mid-session (prior round) — "artisan can listen appel" — never clarified. Ask what this means before assuming anything about call audio direction/permissions.

## Scope (Phase 1 — approved 2026-11-14)

Two-sided marketplace (artisans ↔ particuliers) for home-repair jobs. Architecture mirrors `iberis/biro-web` (Laravel, JWT, modular) and `iberis/iberis-hr-mobile` (Ionic Vue + Capacitor). Phase 1 = core loop only (accounts, mission posting, quotes, accept/assign, hourly timer / fixed-price confirm, mandatory mutual review, mission-scoped messaging). Deferred to Phase 2: push/FCM, social login, WhatsApp, SMS (Twilio), map UI, photo-on-review upload, admin back-office, subscriptions, `sos-maison-api-web` (full customer web client).

## Status: API (`sos-maison-api`) — DONE, verified end-to-end + automated test suite

- Laravel 9 / PHP 8.1, `tymon/jwt-auth` (JWT guard `api`), `artem-schander/l5-modular` v2.1, modules `Common` + `Marketplace`.
- **Dev DB is SQLite** (`database/database.sqlite`) — WAMP's MySQL is unreachable from WSL. Switch `.env` `DB_CONNECTION` back to `mysql` when deploying (credentials commented out). Haversine distance filtering is in PHP (`MissionService::distanceKm`), not SQL, so it works on both engines.
- Response envelope `{status, message, data, errors}` with real HTTP codes; FormRequest validation; no `{lang}` prefix, no hashids (deferred).
- Full mission state machine verified both via curl smoke script AND now `tests/Feature/*` (PHPUnit): hourly (`open→assigned→accepted→in_progress→completed`, auto `final_amount`) and fixed (`…→pending_completion→completed`, artisan proposes / particulier confirms) → `reviewed`. Decline-then-reassign verified. Review gate (409) blocks mission creation + quote submission until pending reviews done, confirmed to lift once reviewed. Ratings recompute per review. Mission messaging is participant-only (403 otherwise).
- **`php artisan test` → 16/16 passing** (`tests/Feature/{Auth,MissionHourlyFlow,MissionFixedPriceFlow,ReviewGate,Messaging}Test.php`, sqlite `:memory:` via `phpunit.xml`).
- Bugfix this round: duplicate review submission (same mission, same author) now returns a clean 409 instead of an unhandled 500 — `ReviewService::submit()`.
- Infra gotcha fixed in the test harness only (not production code): tymon/jwt-auth caches the parsed token on a container singleton that survives across requests within one PHPUnit test method, causing the wrong user to resolve on the 2nd+ authenticated request unless both `Auth::forgetGuards()` and the `tymon.jwt` singleton's `unsetToken()` are called before every test HTTP call — see `tests/TestCase.php::call()`.

## Status: Mobile (`sos-maison-api-web-mobile`) — CODE COMPLETE, hourly flow e2e-verified in browser, fixed-price flow e2e-verified up to quote-accept (+ independently covered by backend tests)

- Full `src/` tree: `ApiService`/`JwtService` (simplified iberis pattern — no encryption/dedup/dual-token), 8 `core/apis/*.apis.ts` files, 6 Pinia stores, router with role + review-gate guards, **14 views** (auth ×2, profiles ×3, missions ×4, quotes ×1, reviews ×2, notifications ×1 — new this round) + App.vue.
- `npx vue-tsc --noEmit` → **0 errors**.
- **Browser e2e this round** (Playwright, against `npm run dev` + `php artisan serve --port=8787`): hourly mission flow fully clicked through end-to-end including radius filtering, decline/reassign, live timer, auto-computed amount, the review gate blocking **and** unblocking (confirmed via direct URL navigation attempts too), and bidirectional mission messaging. Fixed-price mission created/quoted/quote-accepted in-browser; the remaining tail (artisan accept → submit-amount → particulier confirm-amount → reviews) was finished manually by the user in their own browser rather than by me — not a coverage gap, since that exact state-machine path is asserted in `MissionFixedPriceFlowTest.php`.
- **Bug found and fixed**: `IonRouterOutlet` was crashing on every navigation (`navManager`/`viewStacks` injection not found) because the router was built with plain `vue-router`'s `createRouter` instead of `@ionic/vue-router`'s — Ionic Vue requires the latter for its internal navigation-stack wiring. Fixed in `src/router/index.ts:1`.
- Notifications: minimal list view now wired (`src/views/notifications/NotificationsView.vue`, route `/notifications`, nav links from both role home screens) — the "known loose end" from the previous session is resolved. Round 2: its `load()`/`markRead()` now follow the same try/catch → `errorMessage` → `toastStore` pattern as every other view.
- **Environment note, important**: `npm install` / `npm run dev` must run from a **native Windows shell** (`cmd`/PowerShell), not WSL — running them against the `/mnt/c`-mounted drive from WSL repeatedly caused `EACCES` errors and, once, installed a platform-mismatched native binary (`rolldown-vite`'s Linux binding missing because npm ran on Windows). WSL can still *drive* the already-running Windows dev server fine (via the WSL↔Windows vEthernet bridge IP, not `localhost`).

## Status: Mobile visual design — real design system applied, replacing default Ionic styling

Previously every screen was bare default Ionic Material (no brand color, no icons, no card
structure) — a design-review gallery surfaced this plus two real layout bugs. This round
built an actual design system and applied it to all 14 views.

- **Design tokens** (`src/theme/variables.css`): teal-green primary (`#0e9f6e`) + mint-tinted
  background (`#f3faf7`), amber secondary, per-mission-status color pairs (open/assigned/
  in_progress/completed/reviewed/cancelled), per-category color pairs (plomberie/électricité/
  jardinage/ménage/menuiserie), spacing/radius/shadow scale.
- **New shared components** (`src/components/`): `CategoryIcon.vue` (icon+color chip per
  service category, reusing the `icon` slug already seeded on `service_categories`),
  `MissionStatusBadge.vue`, `EmptyState.vue` (icon + title + subtitle + optional CTA slot),
  `BottomTabBar.vue` (role-aware: particulier gets Publier/Mes missions/Notifications/Profil,
  artisan gets Missions/Mes devis/Notifications/Profil).
- All 14 views restyled: card-based lists (mission/quote items show a category chip + status
  badge), a star-based rating picker replacing the plain numeric `<ion-select>` on the review
  screen, a chat-bubble layout for mission messaging, a full-width hero treatment for the
  hourly timer, a branded login/register screen (app mark + name + tagline, icon-labeled role
  segment), and a profile header card (avatar + name + rating/availability for artisans).
- **Two pre-existing bugs fixed as part of this pass** (found via the earlier design-review
  screenshots): the `/missions/post` toolbar title was clipped by nav buttons — fixed by
  moving all cross-page navigation into the new bottom tab bar, so toolbars only ever hold a
  title (+ back button on detail screens); and the profile screens' three actions each used a
  different button style with no hierarchy — now one primary filled action per screen plus at
  most one outline secondary.
- **One new bug found and fixed while building the tab bar**: Ionic's `<ion-tab-bar>`/
  `<ion-tab-button>` require an `<ion-tabs>` ancestor to inject `tabBarData` — used standalone
  (our flat, non-nested routing), the component threw on mount and **silently swallowed every
  tap**, so navigation never fired despite looking correct. Fixed by rebuilding `BottomTabBar.vue`
  with plain `<ion-footer>` + real `<button>` elements styled to match, with no dependency on
  `ion-tabs` internals — verified in-browser that tapping actually navigates.
- Verified clean after every step: `npx vue-tsc --noEmit` → 0 errors, `npm run build`
  (vue-tsc + vite build) → succeeds, and a dozen+ live screenshots taken off the running app
  with 0 console errors on every screen checked.

## Status: Capacitor Android packaging — platform added, debug build succeeds

- `npx cap add android` run from Windows (appId `com.sosmaison.app`), 3 plugins detected and wired correctly (`@capacitor/geolocation`, `@capacitor/network`, `@capacitor/preferences`).
- `npm run build` (vue-tsc + vite build) → `dist/` → synced into the Android project.
- `gradlew assembleDebug` → **BUILD SUCCESSFUL**, `app-debug.apk` produced (~5.1 MB) at `android/app/build/outputs/apk/debug/`.
- **Toolchain gotcha, fixed**: this machine's default `java` on PATH resolves to JDK 26, which Gradle 8.11/AGP can't parse (`Unsupported class file major version 70`). Fix: point `JAVA_HOME` at Android Studio's bundled JBR 21 (`C:\Program Files\Android\Android Studio\jbr`) instead — that's the version AGP/Gradle actually expect, and it's already on the machine since Android Studio is installed. `android/build_debug.bat` pins this for anyone building from the command line outside the IDE.
- `android/local.properties` (machine-specific `sdk.dir`) and all Gradle build output are untracked — Capacitor's own scaffolded `android/.gitignore` already handles this correctly (confirmed via `git add -n` dry-run before committing: no `local.properties`, `build/`, `.gradle/`, or `.apk` ever got staged).
- **Device test done this round**: installed and launched on a real phone (Infinix X6525, connected via USB) — `adb install -r` + `adb shell am start`, logcat showed a clean launch with no `FATAL`/`AndroidRuntime` crash. The mobile `.env` points at `http://127.0.0.1:8787`, which on-device means "the phone itself," not the dev PC — reached the backend via `adb reverse tcp:8787 tcp:8787` (USB port forward). **This forward does not persist across reconnects** — re-run it (plus a fresh `adb install -r` of the latest APK) any time the phone is unplugged/replugged.
- No AVD (virtual emulator) is configured on this machine and none was created — testing went straight to the physical device per user preference.

## Status: Version control — initialized round 2

`git init` at repo root (`/mnt/c/wamp64/www/Sosmaison`), done only after explicit user confirmation. `.gitignore` excludes `node_modules/`, `vendor/`, `.env*` (keeps `.env.example`), `database/*.sqlite`, `storage/logs/`, `storage/framework/{cache/data,sessions,views}/`, `.phpunit.result.cache`, `dist/`, `.playwright-mcp/`. One initial commit `a056ef0` (188 files, verified clean before committing — no `vendor/`/`node_modules/`/`.env`/sqlite leaked in). Also deleted `.playwright-mcp/` (77 stray test-artifact files from the Playwright browser session) before this commit.

## Status: Login/Register redesign + manual map location picker (session 2026-11-15)

- **Login/Register**: new shared `AuthField.vue` (icon-prefixed input, floating label, show/hide toggle on password fields) replaces the stock `ion-item`/`ion-input` boxes on both screens. Register's role switch is now two selectable cards (icon + title + one-line description, teal for particulier / amber for artisan) instead of a generic `ion-segment`.
- **Bug found and fixed**: the bottom tab bar's active button had no custom `:focus-visible` style, so Chromium's default 3px outline rendered as a jarring solid green box around the active icon whenever the button held programmatic focus (e.g. after a route change). Fixed with a global, deliberate focus style in `variables.css` plus `-webkit-tap-highlight-color: transparent`.
- **Header/toolbar polish**: every `ion-header`/`ion-toolbar` now shares one global treatment (`variables.css`) — surface-matched background, a soft shadow instead of a flat 1px line, bold title — rather than being restyled per view.
- **Manual map position picker** (explicit user request — a deliberate, scoped exception to the "no map UI" Phase 2 rule below, not a reversal of it): added `leaflet` + `@types/leaflet`, new `LocationPickerMap.vue` component (OpenStreetMap tiles, custom SVG pin, tap-to-set or drag-to-set), wired into `PostMissionView.vue` alongside the existing "use my GPS position" button. Verified in-browser: tapping the map moves the pin and updates the mission's `lat`/`lng`, independent of and in addition to the GPS button.
- Verified: `vue-tsc --noEmit` 0 errors, `npm run build` succeeds, Android APK rebuilt successfully with these changes. Reinstalled and confirmed working on the real device in the following session.

## Status: Cleartext-traffic bug fix + particulier↔artisan role switch + header/nav cleanup (session 2026-11-16)

- **Real bug found and fixed**: login/register failed on the real Android device even with the backend reachable and `adb reverse` confirmed working. Root cause: Android (targetSdkVersion 35) blocks all plain-HTTP traffic app-wide by default, and the project had no `network_security_config.xml` — every call to `http://127.0.0.1:8787` was silently blocked by the OS itself, not the backend or the tunnel. Invisible during in-browser dev-server testing, which isn't subject to this Android app-level policy. Fixed with `android/app/src/main/res/xml/network_security_config.xml` (cleartext permitted only for `127.0.0.1`/`localhost`/`10.0.2.2`), referenced from `AndroidManifest.xml`.
- **Particulier ↔ artisan role switch** (explicit user request): new `POST /auth/switch-role` (authenticated) flips `role`, lazily creates the missing profile row via `firstOrCreate` (no duplicate profile on a second switch back), reissues the JWT. UI: a confirm-dialog-gated button on both profile screens, redirecting to the new role's home route after switching. 2 new backend Feature tests (18/18 total green).
- **Header/nav cleanup** (user feedback on a screenshot): removed the flat `ion-header`/`ion-toolbar` (title only, no actions) from every tab-root screen (Publier, Missions disponibles, Mes missions, Mes devis, Notifications, Avis à laisser), replaced by an in-content `.page-title` heading. Screens with a real header action (profile logout, back-buttons) kept their header.
- **Capped app width on wide viewports**: `ion-app` is capped to a centered 480px column above a 560px viewport — fixes the bottom tab bar's icons spreading apart absurdly when viewed in a desktop browser; no-op on the Android app itself (always phone-width).
- Verified: `vue-tsc --noEmit` 0 errors, `npm run build` succeeds, `php artisan test` 18/18 green, role-switch flow click-tested in-browser (particulier→artisan→particulier, correct redirects and correct tab set each time), APK rebuilt and reinstalled on the real device.

## Status: White-screen fix, role switch as header pill, artisan browse, artisan portfolio (session 2026-11-16, continued)

- **Real bug found and fixed**: the app could get permanently stuck on a blank white screen on boot if the stored JWT was expired/invalidated. Cause: the router's mandatory review-gate check (`reviewGateStore.refresh()`) had no error handling in the `beforeEach` guard; a 401 there threw uncaught, `router.isReady()` never resolved, and `app.mount('#app')` in `main.ts` was never reached. Fixed by catching the failure, purging the stale session, and redirecting to `/login`; also swapped `router.isReady().then()` for `.finally()` in `main.ts` as a second line of defense against the same failure mode.
- **Role switch restyled** (user wanted something "like iberis-hr-mobile"): replaced the content-area pill + confirm dialog with a compact header pill (`ion-button color="primary"`, modeled on iberis-hr-mobile's `ViewToggleButton`), labeled with the mode you'd switch *to*, no confirmation step — one tap.
- **Artisan browsing by category/distance** (new particulier capability): new "Artisans" bottom-tab → category grid → list of nearby artisans sorted by distance, with a 5–100km radius slider. New `GET /api/v1/artisans` (`ArtisanProfileService::browse`); the Haversine distance formula was extracted out of `MissionService` into a shared `Common\Support\Geo` helper used by both.
- **Artisan portfolio + completed-work history** (explicit user request, a deliberate scoped exception to the Phase 2 "no photo upload" rule — same pattern as the earlier manual map picker): artisans can upload photos with a caption to a new `portfolio_items` table (local `storage/app/public` disk, `php artisan storage:link` run); the public artisan profile (`/artisans/{id}`, new view) shows those photos plus an auto-generated list of the artisan's completed missions (`MissionService::completedByArtisan`). The `showPublic` response is now `{ user, completed_missions }` (was a bare user object before — updated `ReviewGateTest` accordingly).
- Dev-only fix: `APP_URL` was `http://localhost` (no port) in `.env`/`.env.example`, producing broken portfolio image URLs; corrected to `http://127.0.0.1:8787` to match the actual dev backend address.
- Verified: `vue-tsc --noEmit` 0 errors, `npm run build` succeeds, `php artisan test` 23/23 green, full flow click-tested in-browser (role switch, artisan browse + distance search, portfolio photo upload/delete, public profile rendering with a real uploaded image), APK rebuilt and reinstalled on the real device after each change.

## Status: Real-time messaging (Laravel Reverb) + in-app WebRTC voice calling (session 2026-11-17)

- Picks up where the 2026-11-16 session left off: Laravel 12/PHP 8.2/Reverb backend wiring existed but Reverb's own startup had not actually been confirmed. That turned out to be a false alarm — the server just needs a couple of seconds to bind the port after launch; verified directly with a raw WebSocket handshake (`HTTP/1.1 101 Switching Protocols`, `pusher:connection_established`).
- **Frontend real-time client**: `laravel-echo` + `pusher-js` installed. New `src/core/services/EchoService.ts` manages a single Echo connection (broadcaster `reverb`), recreated on every login/role-switch so the `/broadcasting/auth` request always carries the current JWT. `ApiService.ts` now sends `X-Socket-ID` so the backend's `->toOthers()` correctly excludes the sending client's own broadcast.
- **Real-time mission messaging**: `MissionDetailView.vue` subscribes to `private-mission.{id}` and pushes incoming `message.sent` events straight into the local message list — no polling, no refetch. Verified with two isolated browser sessions (particulier + artisan): a message sent on one side appears on the other **instantly, with zero reload**, confirmed in both directions.
- **In-app voice calling (WebRTC, voice-only)**: new `src/core/services/CallService.ts`. Signaling (offer/answer/ICE candidates/hangup) rides entirely on Echo whisper (client) events over the same `private-mission.{id}` channel used for messaging — no new backend endpoint, confirmed Reverb's default `accept_client_events_from: members` already permits this for private-channel members. STUN only (`stun:stun.l.google.com:19302`); ICE candidates arriving before the remote SDP is set are queued and flushed afterward. UI lives directly in `MissionDetailView.vue` (Appeler / Appel en cours / incoming-call Accepter-Refuser / En appel-Raccrocher), gated by the same `assigned_artisan_id` condition as messaging.
  - **Verified end-to-end in-browser**: two isolated sessions, `getUserMedia` stubbed with a synthetic audio track (plain `http://<ip>` isn't a secure context, so real mic access is blocked in this dev-browser setup — not a concern for the actual Capacitor app, which serves from a trusted local scheme). Full state sequence confirmed on both sides via temporary instrumentation: `idle → calling` / `idle → ringing → in-call` / `in-call → idle` on hangup.
  - Android `RECORD_AUDIO` + `MODIFY_AUDIO_SETTINGS` permissions added to the manifest; no custom native code needed since Capacitor's `BridgeActivity` already handles the runtime mic-permission prompt for WebView `getUserMedia` once those are declared.
- Verified: `vue-tsc --noEmit` 0 errors, `npm run build` succeeds, `php artisan test` **25/25 green**, APK rebuilt and installed on the real device (launches cleanly, no crash in logcat) — but the voice call's actual audio path (real microphone, real Android runtime permission prompt) has **not yet been exercised on the physical device**, only the signaling layer in-browser.
- Known gaps carried forward: no TURN server (STUN-only may fail on real mobile networks with symmetric NAT — explicitly accepted by the user for now), and real-device voice-call testing is next up. Nothing from this round or the previous Laravel-upgrade round is committed yet — see `.claude/active-tasks.md`.

## Status: Web (`sos-maison-api-web`) — deferred to Phase 2 (deliberate, not forgotten)

## Gaps vs `description du projet.docx` (audited 2026-11-14, still accurate)
Everything in the doc is either implemented (Phase 1 core loop, artisan availability/rate/radius/categories) or deliberately Phase 2 (FB login, map, push, WhatsApp, SMS). One judgment call still open: pre-mission messaging (doc says particulier can message an artisan before any mission exists) — not yet decided for Phase 1 vs 1.5.
Note: "review photos" is no longer fully deferred — an artisan *portfolio* photo upload was added 2026-11-16 as a scoped exception (see above), same pattern as the earlier manual map picker. Photos attached directly to a *review* itself are still not implemented.

## Environment notes for whoever resumes this
- Backend: `php artisan serve --port=8787` from `/mnt/c/wamp64/www/Sosmaison/sos-maison-api` (SQLite dev DB). `php artisan test` for the suite.
- Mobile: run `npm install`/`npm run dev` from **Windows**, not WSL (see above). `.env`: `VITE_APP_API_URL=http://127.0.0.1:8787/api/v1`.
- Full detail on this round's work, including exact bug symptom/cause/fix and command-output proof: `.claude/worker-report.md`.
