# 🎯 TÂCHES ACTIVES - SOSMAISON

## État actuel : Design system mobile appliqué sur les 14 vues + 3 nouvelles (artisans/). Testé sur device Android réel (Infinix X6525, sans crash). Login/Register repensés + sélecteur de position manuel sur carte (Leaflet) ajoutés. Bug réseau cleartext corrigé (network_security_config), bug white-screen sur token expiré corrigé, switch de rôle particulier↔artisan en pill header (style iberis-hr-mobile), recherche d'artisans par catégorie/distance ajoutée, portfolio photo artisan (upload local) + historique missions terminées ajoutés sur le profil public.

#### Recherche d'artisans + portfolio + switch de rôle en pill header (session 2026-11-16, suite)
- [x] **Bug trouvé+corrigé (réel)** : login/register cassaient sur device réel — Android bloque le trafic HTTP en clair par défaut (targetSdkVersion 35), pas de `network_security_config.xml` dans le projet. Corrigé (cleartext autorisé pour 127.0.0.1/localhost/10.0.2.2 uniquement).
- [x] **Bug trouvé+corrigé (réel)** : écran blanc permanent au démarrage si le token stocké est expiré/invalide — `reviewGateStore.refresh()` dans le guard de route n'avait aucun try/catch, l'erreur 401 non interceptée empêchait `router.isReady()` de se résoudre, donc `app.mount()` n'était jamais appelé. Corrigé (catch → purge l'auth → redirige vers /login) + `router.isReady().finally()` au lieu de `.then()` en filet de sécurité.
- [x] **Switch de rôle particulier↔artisan** : `POST /auth/switch-role` (crée le profil manquant en lazy, réémet le JWT). UI repensée en pill compacte dans le header (`color="primary"`, inspirée du `ViewToggleButton` d'iberis-hr-mobile) — plus de dialogue de confirmation, bascule en un tap.
- [x] **Recherche d'artisans par catégorie/distance** : nouvel onglet "Artisans" (particulier) → grille de catégories → liste d'artisans triés par distance avec rayon ajustable (slider 5–100km). Nouvel endpoint `GET /api/v1/artisans` (`ArtisanProfileService::browse`), formule Haversine extraite dans `Common\Support\Geo` (partagée avec `MissionService`).
- [x] **Profil public artisan** (`/artisans/{id}`, nouvelle vue) : affiche catégories, tarif, position, **portfolio photo** (upload local, `storage/app/public/portfolio`, `php artisan storage:link` fait) et **missions terminées** (auto, via `MissionService::completedByArtisan`). Réponse restructurée en `{user, completed_missions}`.
- [x] **Portfolio artisan** : upload/suppression de photos avec légende depuis le profil artisan (`role:artisan` uniquement), `POST/DELETE /api/v1/profile/artisan/portfolio`. Table `portfolio_items`.
- [x] **Nettoyage header/nav** : suppression des `ion-header` plats sur les écrans racines des onglets (titre in-content à la place), app plafonnée à 480px sur viewport large (desktop/tablette — no-op sur l'app Android).
- [x] Vérifié : `vue-tsc --noEmit` 0 erreur, `npm run build` réussit, `php artisan test` 23/23 vert, parcours complet testé en navigateur (switch de rôle, recherche d'artisans, upload/suppression de photo portfolio, profil public), APK rebuild + réinstallé sur le device réel à chaque étape.
- [x] `APP_URL` corrigé de `http://localhost` à `http://127.0.0.1:8787` dans `.env` ET `.env.example` (nécessaire pour que `image_url` du portfolio pointe vers la bonne adresse en dev).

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

#### Review round 3 (CTO) — ✅ Phase 1 signée, aucun défaut ouvert
- [x] Vérifié indépendamment par le CTO : NotificationsView, .playwright-mcp/ supprimé, git propre (188 fichiers, .env/vendor/node_modules/sqlite/logs tous ignorés), vue-tsc 0 erreur
- Décisions utilisateur (2026-11-15) : messagerie pré-mission → **différée Phase 2** ; notifications → **in-app uniquement pour l'instant** (pas de push FCM)

#### Capacitor Android (session 2026-11-15)
- [x] `npm run build` (vue-tsc + vite build) → `dist/`
- [x] `npx cap add android` (appId `com.sosmaison.app`) — 3 plugins détectés (geolocation, network, preferences)
- [x] `gradlew assembleDebug` → **BUILD SUCCESSFUL**, `app-debug.apk` produit
  - Piège résolu : `JAVA_HOME` par défaut = JDK 26 (incompatible Gradle 8.11) → utiliser le JBR 21 fourni avec Android Studio (`android/build_debug.bat` le fixe pour la CLI)
- [x] Commité : `android/` (54 fichiers ; `local.properties`, `build/`, `.gradle/` correctement ignorés par le `.gitignore` propre à Capacitor)
- [ ] **Pas encore fait** : lancer sur un émulateur/device réel (`npx cap open android` depuis Android Studio) — seul `assembleDebug` a été vérifié ce round

#### Design system mobile (session 2026-11-15)
- [x] Tokens (`theme/variables.css`) : primaire teal-green, fond mint, paires couleur par statut mission + par catégorie de service
- [x] 4 composants partagés : `CategoryIcon`, `MissionStatusBadge`, `EmptyState`, `BottomTabBar` (role-aware)
- [x] 14 vues restylées : listes en cartes, badges statut, timer en hero plein écran, étoiles pour la note d'avis, chat en bulles, header de profil (avatar + note/disponibilité artisan)
- [x] Bug corrigé : titre toolbar `/missions/post` coupé par les boutons nav → nav déplacée dans la bottom tab bar
- [x] Bug corrigé : hiérarchie de boutons incohérente sur les profils → une action primaire + une secondaire outline max
- [x] **Bug trouvé+corrigé** : `ion-tab-bar`/`ion-tab-button` nécessitent un ancêtre `ion-tabs` (injection `tabBarData`) — utilisés seuls (notre routing plat), ils avalaient silencieusement tous les clics, aucune navigation ne partait. Réécrit avec `ion-footer` + `<button>` natifs stylés identiques, zéro dépendance aux internals `ion-tabs` → navigation vérifiée en navigateur
- [x] Vérifié : `vue-tsc --noEmit` 0 erreur, `npm run build` (vite) réussit, captures d'écran en direct sans erreur console sur chaque vue testée

#### Test device réel + redesign login/register + carte manuelle (session 2026-11-15, suite)
- [x] **Test sur device réel** : Infinix X6525 (physique, USB) — `adb install` OK, app lancée (`am start`), aucun crash dans logcat, écran capturé en direct. Backend joint via `adb reverse tcp:8787 tcp:8787` (le `.env` mobile pointe sur `127.0.0.1:8787`, qui sur device = le device lui-même, pas le PC — ce port-forward doit être refait à chaque reconnexion USB, il ne persiste pas).
- [x] 2 comptes de test créés directement via l'API (`particulier@test.com` / `artisan@test.com`, mdp `password123`) — aucun seeder d'utilisateurs n'existait avant.
- [x] Login/Register repensés : nouveau composant partagé `AuthField.vue` (champ à icône + label + toggle afficher/masquer le mot de passe), hero de marque avec glow radial sur Login, sélecteur de rôle en 2 cartes (icône + titre + sous-titre, teal pour particulier / ambre pour artisan) sur Register au lieu du segment générique.
- [x] **Bug trouvé+corrigé** : le focus par défaut du navigateur sur les boutons de la bottom tab bar s'affichait comme un carré vert plein autour de l'icône active (aucun style `:focus-visible` custom défini) — ajouté un style de focus global sobre (`box-shadow` à la place de l'`outline` par défaut) dans `variables.css`.
- [x] Header/toolbar uniformisé globalement (`variables.css`) : fond aligné sur `--app-surface`, ombre douce au lieu d'un simple filet, titre en gras — au lieu d'être restylé vue par vue.
- [x] **Sélecteur de position manuel sur la carte** (demande explicite — dérogation ciblée à la règle Phase 2 "pas de map UI", voir note ci-dessous) : `leaflet` + `@types/leaflet` installés, nouveau composant `LocationPickerMap.vue` (tuiles OpenStreetMap, pin SVG custom, tap ou glisser-déposer pour définir `lat/lng`), branché dans `PostMissionView.vue` en complément du bouton GPS existant. Vérifié bout-en-bout en navigateur : un clic sur la carte déplace le pin et met à jour `form.lat/lng` (coordonnées différentes du centre par défaut confirmées).
- [x] Vérifié : `vue-tsc --noEmit` 0 erreur, `npm run build` réussit, APK Android rebuild (`BUILD SUCCESSFUL`) avec ces changements.
- [x] APK réinstallé sur le device réel, backend joint via `adb reverse`, confirmé fonctionnel par l'utilisateur.

#### Bug réseau + switch de rôle + nettoyage header/nav (session 2026-11-16)
- [x] **Bug trouvé+corrigé (réel, pas d'infra)** : login/register impossibles sur le device réel malgré backend + `adb reverse` fonctionnels. Cause : Android (targetSdkVersion 35) bloque tout trafic HTTP en clair par défaut, et le projet n'avait aucun `network_security_config.xml` → tous les appels vers `http://127.0.0.1:8787` étaient bloqués silencieusement par l'OS (invisible en test navigateur, qui n'est pas soumis à cette politique). Corrigé : `android/app/src/main/res/xml/network_security_config.xml` (cleartext autorisé uniquement pour `127.0.0.1`/`localhost`/`10.0.2.2`) + référencé dans `AndroidManifest.xml`.
- [x] **Switch de rôle particulier ↔ artisan** (demande explicite utilisateur) : `POST /auth/switch-role` (nouveau, `AuthService::switchRole` + route authentifiée) — bascule `role`, crée paresseusement le profil manquant (`firstOrCreate`, pas de duplication si on refait l'aller-retour), réémet le JWT. Bouton + confirmation (`alertController`) sur les deux vues de profil, redirige vers le home du nouveau rôle. 2 nouveaux tests Feature (18/18 verts au total).
- [x] **Nettoyage header/nav** (retour utilisateur sur capture d'écran) : suppression du `ion-header`/`ion-toolbar` plat (titre seul, aucune action) sur les écrans racines des onglets (Publier, Missions disponibles, Mes missions, Mes devis, Notifications, Avis à laisser) → remplacé par un titre in-content (`.page-title`). Gardé sur les écrans avec vraie action (profils : logout ; détail mission / avis / catégories : back-button).
- [x] **Largeur plafonnée sur viewport large** : `ion-app` capé à 480px centré au-delà de 560px de large (navigateur desktop/tablette uniquement — no-op sur l'app Android, toujours en largeur téléphone) ; corrige l'espacement aberrant de la bottom tab bar observé en navigateur desktop large.
- [x] Vérifié : `vue-tsc --noEmit` 0 erreur, `npm run build` réussit, `php artisan test` 18/18 vert, parcours switch-role testé en navigateur (particulier→artisan→particulier, bonnes redirections et bons onglets), APK rebuild + réinstallé sur le device réel.

#### Portfolio multi-photo par projet (session 2026-11-16, suite)
- [x] Restructuré en modèle projet-centrique : `portfolio_projects` (légende) hasMany `portfolio_items` (juste la photo). `POST /profile/artisan/portfolio` accepte désormais `photos[]` (jusqu'à 10) + une légende commune. Suppression d'un projet entier (`DELETE /portfolio/{id}`) ou d'une seule photo (`DELETE /portfolio/items/{id}`).
- [x] UI artisan (`ArtisanProfileView.vue`) : sélection multiple de fichiers (`<input type="file" multiple>`), affichage groupé par projet avec légende + grille de photos + bouton supprimer par photo + bouton supprimer le projet entier.
- [x] Profil public (`ArtisanPublicProfileView.vue`) : "Réalisations" affiche maintenant chaque projet avec sa légende et toutes ses photos groupées.
- [x] Vérifié : `php artisan test` 25/25 vert, `vue-tsc --noEmit` 0 erreur, upload de 2 photos + légende testé en navigateur, suppression du projet entier ET suppression d'une seule photo testées séparément, APK rebuild + réinstallé sur le device réel.
- Note : les anciennes entrées une-photo-une-légende n'ont pas été migrées en place (recréées à neuf) — aucune donnée de prod n'existe encore, acceptable.

### 🔄 EN ATTENTE

(aucun point bloquant actuellement)
- [ ] **Fixed-price flow** : l'utilisateur termine manuellement la fin du parcours forfait dans son propre navigateur (artisan accept → submit-amount → particulier confirm-amount → avis) — couvert indépendamment par `MissionFixedPriceFlowTest.php`, donc pas un trou de test, juste un trou de clic-navigateur-par-moi

### 📋 PROCHAINES PRIORITÉS (Phase 1, pas Phase 2)

- [ ] (iOS packaging si besoin, nécessite macOS — pas tenté)

### 🚫 Phase 2 (NE PAS COMMENCER SANS DEMANDE)
Push FCM, login Facebook, WhatsApp, SMS, photos dans avis, client web `sos-maison-api-web`, back-office admin, abonnements.
**Note** : le point "map UI géolocalisation" initialement listé ici est partiellement entamé — un sélecteur de position manuel (`LocationPickerMap.vue`, Leaflet/OSM) a été ajouté sur `PostMissionView` suite à une demande explicite de l'utilisateur. Ce qui reste Phase 2 et n'est toujours PAS fait : afficher les artisans sur une carte, recherche géographique par carte interactive côté artisan/browse.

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

# Android (depuis Windows, dans sos-maison-api-web-mobile)
npm run build && npx cap sync android
cd android && build_debug.bat          # assembleDebug avec le bon JAVA_HOME (JBR 21, pas le JDK 26 par défaut)
npx cap open android                   # ouvrir dans Android Studio pour tester sur émulateur/device
```
⚠️ Pour déployer sur le vrai host : repasser `.env` backend en `DB_CONNECTION=mysql` (credentials commentés).
