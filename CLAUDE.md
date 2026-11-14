# CLAUDE.md — SOSMaison

This file provides guidance to Claude Code when working in this repository.
Persistent working memory lives in `.claude/` (memory.md, patterns.md, active-tasks.md, sessions/). **Read `.claude/active-tasks.md` and `PROGRESS.md` first in any new session.**

## 🎯 What this project is

SOSMaison is a two-sided marketplace (web + mobile) connecting **artisans** (plumbers, electricians, gardeners, cleaners, carpenters…) with **particuliers** (customers) for home-repair missions. Full business description: `description du projet.docx` (root).

Core loop: particulier posts a mission (hourly-rate or fixed-price, with budget) → artisans submit quotes (devis) → particulier accepts one → artisan accepts/declines the assignment → work happens (hourly: timer; fixed: artisan proposes final amount, particulier confirms) → **mandatory mutual review** (the app blocks new missions/quotes until pending reviews are done) → mission closed.

## 📁 Repository layout

```
Sosmaison/
├── sos-maison-api/              # Laravel 9 / PHP 8.1 backend — Phase 1 DONE
├── sos-maison-api-web-mobile/   # Ionic Vue 8 + Capacitor 7 mobile app — IN PROGRESS
├── sos-maison-api-web/          # Customer web client — EMPTY, deferred to Phase 2
├── PROGRESS.md                  # Live durable status (update at end of every session)
├── .claude/                     # Claude working memory (iberis-hr-web convention)
└── description du projet.docx   # Business spec (French)
```

Architecture deliberately mirrors the iberis ecosystem:
- Backend conventions ← `/mnt/c/wamp64/www/iberis/biro-web` (modular Laravel, JWT)
- Mobile conventions ← `/mnt/c/wamp64/www/iberis/iberis-hr-mobile` (ApiService/JwtService pattern)

## 🚀 Commands

### Backend (`sos-maison-api`)
```bash
cd sos-maison-api
php artisan serve --port=8787       # dev server (mobile .env expects this port)
php artisan migrate:fresh --seed    # rebuild dev DB (SQLite)
```

### Mobile (`sos-maison-api-web-mobile`)
```bash
cd sos-maison-api-web-mobile
npm install
npm run dev                          # Vite dev server (test in browser first)
npx vue-tsc --noEmit -p tsconfig.json   # type-check
```

## 🔑 Environment notes (important, non-obvious)

- **Dev DB is SQLite** (`sos-maison-api/database/database.sqlite`), NOT MySQL. WAMP's MySQL runs on the Windows host and is unreachable from WSL. For deployment, flip `.env` `DB_CONNECTION=mysql` (credentials are commented out in `.env`). Distance filtering (Haversine) is computed in PHP (`MissionService::distanceKm`) — not raw SQL — precisely so it works on both engines. Keep it that way.
- Mobile `.env`: `VITE_APP_API_URL=http://127.0.0.1:8787/api/v1`.
- `npm install` on this WSL-mounted Windows drive is slow and has been interrupted before — **always verify `node_modules/vue` actually exists** before trusting a previous install.

## 🏗️ Backend architecture (sos-maison-api)

- Laravel 9, `tymon/jwt-auth` (single JWT guard `api` — artisan & particulier share one `users` table, `role` column), `artem-schander/l5-modular` v2.1.
- Modules: `app/Modules/Common` (auth, profiles, service categories, notification stubs) and `app/Modules/Marketplace` (missions, quotes, assignments, reviews, messages).
- **Response envelope** (differs from biro-web's always-200 legacy!): `{status: 'success'|'error', message, data, errors}` with **real HTTP codes**. Validation via FormRequest classes, not inline `Validator::make`.
- No `{lang}` URL prefix, no hashids — both deliberately deferred (biro-web has them; we skipped for Phase 1).
- Middleware: `role:artisan|particulier` (`EnsureRole`), `review.gate` (`EnsureNoPendingMandatoryReview`, returns 409) on mission creation + quote submission.
- Mission state machine: `open → assigned → accepted → in_progress → completed → reviewed` (hourly) and `open → assigned → accepted → pending_completion → completed → reviewed` (fixed-price). Declined assignments revert to `open` for reassignment.
- Routes: all under `api/v1` prefix, defined per-module in `app/Modules/{Common,Marketplace}/routes/api.php`.

## 📱 Mobile architecture (sos-maison-api-web-mobile)

- Ionic Vue 8 + Capacitor 7 + Vite + Pinia. No Firebase / social login / leaflet in Phase 1 (deliberately trimmed).
- `src/core/services/ApiService.ts` — static axios wrapper typed on `ApiEnvelope<T>`; request interceptor injects `Bearer` token; 401 response destroys token. Simplified vs iberis-hr-mobile: **no encryption, no request dedup, no dual client-token**.
- `src/core/services/JwtService.ts` — `@capacitor/preferences` on native / localStorage on web.
- `src/core/apis/*.apis.ts` — one file per backend domain (auth, mission, quote, review, message, profile, notification, serviceCategory).
- Pinia stores: `auth`, `missionsStore`, `quotesStore`, `reviewGateStore`, `toastStore`.
- Router guards via `meta: { guest | auth | role: 'artisan'|'particulier' }`.
- Messaging is embedded in `MissionDetailView.vue` (no separate chat screen); the hourly timer also lives there.

## 🚨 Phase discipline

**Phase 1 (current)**: core loop only — accounts, mission posting, quotes, accept/assign, hourly timer / fixed-price confirm, mandatory mutual review, mission-scoped messaging, artisan availability toggle, category + distance (rayon d'intervention) filtering.

**Phase 2 (do NOT build unless asked)**: push/FCM, Facebook/social login, WhatsApp integration, SMS (Twilio), map UI with artisan geolocation, photo upload in reviews, admin back-office, subscriptions, the `sos-maison-api-web` web client.

## 📝 Session workflow (iberis convention)

1. Start: read `.claude/active-tasks.md` + `PROGRESS.md`.
2. During: new reusable code patterns → `.claude/patterns.md`; architectural decisions with rationale → `.claude/memory.md`.
3. End: update `.claude/active-tasks.md` (done/in-progress/next), append a session block to `.claude/memory.md`, and refresh `PROGRESS.md` (the durable cross-session status — keep it truthful, it goes stale fast).
