# 🎯 TÂCHES ACTIVES - SOSMAISON

## État actuel : REVIEW ROUND 2 TERMINÉ — en attente de re-review CTO. Git initialisé (commit a056ef0).

### ✅ TÂCHES COMPLÉTÉES

#### Backend `sos-maison-api` — Phase 1 (session 2026-11-14)
- [x] Laravel 9 + JWT (tymon) + l5-modular, modules Common & Marketplace
- [x] Auth (register/login/refresh/me/logout), profils artisan & particulier, catégories de service
- [x] Machine à états mission complète (horaire + forfait), devis, assignation, decline/reassign
- [x] Review gate obligatoire (middleware 409), recalcul ratings artisan
- [x] Messagerie par mission (participants uniquement, 403 sinon)
- [x] Vérifié bout-en-bout par script curl (smoke_test2.sh, scratchpad — non committé)

#### Mobile `sos-maison-api-web-mobile` — scaffold + code (sessions 2026-11-14)
- [x] Config complète (package.json, vite, capacitor, tsconfig, .env)
- [x] ApiService/JwtService (pattern iberis simplifié), 8 fichiers apis, 6 stores Pinia
- [x] 14 vues : auth (2), profils (3), missions (4), quotes (1), reviews (2), notifications (1) + App.vue
- [x] Router avec guards rôle + review gate
- [x] npm install propre + `vue-tsc --noEmit` = 0 erreur

#### Review round 1 (session 2026-11-14) — voir `.claude/worker-report.md` pour le détail complet
- [x] **Task 1** : vérification e2e navigateur complète (parcours horaire intégralement cliqué : radius filter, decline/reassign, timer live, review gate bloquant+débloquant dans les deux sens, messagerie bidirectionnelle ; parcours forfait créé/devis/accepté, fin terminée manuellement par l'utilisateur)
  - Bug trouvé+corrigé : `IonRouterOutlet` crashait (router construit avec `vue-router` au lieu de `@ionic/vue-router`) → `src/router/index.ts:1`
- [x] **Task 2** : `tests/Feature/` créé (5 fichiers, 16 tests), `php artisan test` vert
  - Bug trouvé+corrigé : double avis sur une mission renvoyait 500 (contrainte DB non gérée) → `ReviewService.php` + 409 propre
  - Piège d'infra découvert+corrigé : tymon/jwt-auth cache le token sur un singleton conteneur, pas nettoyé par `forgetGuards()` seul → `tests/TestCase.php::call()`
- [x] **Task 3** : vue Notifications minimale + route + liens nav (branchée sur `notification.apis.ts` et les endpoints stub existants)

#### Review round 2 (session 2026-11-14) — voir `.claude/worker-report.md` pour le détail complet
- [x] **Item 1** : `NotificationsView.vue` — `load()`/`markRead()` alignés sur patterns.md §4 (try/catch → `errorMessage` → `toastStore`)
- [x] **Item 2** : `.playwright-mcp/` (77 fichiers d'artefacts de test) supprimé à la racine ; `.claude/` vérifié intact
- [x] **Item 3** : git initialisé avec accord explicite de l'utilisateur — `.gitignore` (node_modules/, vendor/, .env*, sqlite, logs, dist/, .playwright-mcp/) + commit initial `a056ef0` (188 fichiers, vendor/node_modules/.env correctement exclus, vérifié avant commit)
- [x] Vérification finale : `php artisan test` 16/16 vert, `vue-tsc --noEmit` 0 erreur (re-exécutés après les 3 items)

### 🔄 EN ATTENTE

- [ ] **Re-review CTO** du round 2
- [ ] **Fixed-price flow** : l'utilisateur termine manuellement la fin du parcours forfait dans son propre navigateur (artisan accept → submit-amount → particulier confirm-amount → avis) — couvert indépendamment par `MissionFixedPriceFlowTest.php`, donc pas un trou de test, juste un trou de clic-navigateur-par-moi

### 📋 PROCHAINES PRIORITÉS (Phase 1, pas Phase 2)

- [ ] Décision notifications push vs in-app uniquement pour la suite (actuellement in-app only, backend stub pour FCM)
- [ ] Messagerie pré-mission (le doc dit "particulier peut envoyer un message à un artisan" hors mission) — décider Phase 1.5 ou 2
- [ ] Capacitor : `npx cap add android` + test device APRÈS validation navigateur complète (forfait compris)

### 🚫 Phase 2 (NE PAS COMMENCER SANS DEMANDE)
Push FCM, login Facebook, WhatsApp, SMS, map UI géolocalisation, photos dans avis, client web `sos-maison-api-web`, back-office admin, abonnements

### 🔧 ENVIRONNEMENT DE DÉVELOPPEMENT
```bash
# Backend (WSL) — DB = SQLite en dev (MySQL WAMP inaccessible depuis WSL)
cd /mnt/c/wamp64/www/Sosmaison/sos-maison-api
php artisan serve --port=8787
php artisan test                    # 16 tests, DB sqlite :memory: (phpunit.xml)

# Mobile — IMPORTANT : npm install/npm run dev doivent tourner côté WINDOWS (cmd/powershell),
# pas depuis WSL — /mnt/c via WSL cause des EACCES et des binaires natifs incompatibles (ex: rolldown-vite).
cd C:\wamp64\www\Sosmaison\sos-maison-api-web-mobile   (depuis un terminal Windows)
npm install
npm run dev
npx vue-tsc --noEmit -p tsconfig.json
```
⚠️ Pour déployer sur le vrai host : repasser `.env` backend en `DB_CONNECTION=mysql` (credentials commentés).
