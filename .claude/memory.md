# 📝 MÉMOIRE PERSISTANTE - SOSMAISON

## 🎯 SESSION ACTUELLE (2026-11-14 - Setup .claude + audit mobile)

### Contexte de session
Mise en place de la structure `.claude/` (convention iberis-hr-web), audit du code existant contre `description du projet.docx`, et correction des erreurs TypeScript du mobile.

### ✅ RÉALISATIONS ACCOMPLIES
- ✅ **Structure `.claude/` créée** — memory.md, patterns.md, active-tasks.md, sessions/ (miroir de iberis-hr-web)
- ✅ **CLAUDE.md racine créé** — architecture, commandes, conventions, discipline Phase 1/Phase 2
- ✅ **`node_modules` mobile réinstallé** — l'install précédente était interrompue (le dossier avait disparu); `npm install` relancé proprement (17 deps, OK)
- ✅ **tsconfig fix** — `moduleResolution: "Node"` → `"Bundler"` (TS5107 deprecation, et Node10 masquait les vrais imports)
- ✅ **`src/env.d.ts` créé** — types `vite/client` + `VITE_APP_API_URL` (fix TS2339 sur `import.meta.env`)
- ✅ **`router/index.ts` typé** — `routes: RouteRecordRaw[]` (fix TS2322 sur le redirect record)
- ✅ **`npx vue-tsc --noEmit` passe à 0 erreur**
- ✅ **PROGRESS.md rafraîchi** — l'ancien disait "src/ pas commencé" alors que les 13 vues + stores + apis existent

### 🔍 AUDIT vs description du projet (2026-11-14)

**Couvert par le code actuel (Phase 1)** :
- Comptes artisan/particulier (register/login JWT, rôle unique sur users)
- Mission horaire ou forfaitaire avec budget — `PostMissionView`, `CreateMissionRequest`
- Devis (quotes), acceptation par le particulier, accept/decline artisan, réassignation
- Compteur horaire (timer dans `MissionDetailView` + start/end backend, `final_amount` auto)
- Forfait : artisan `submit-amount` → particulier `confirm-amount`
- Avis mutuels OBLIGATOIRES — `review.gate` backend (409) + `reviewGateStore` + redirect router mobile
- Messagerie par mission (embarquée dans `MissionDetailView`)
- Disponibilité artisan (`availability_status`), taux horaire, préférence horaire/forfait, rayon d'intervention (filtre Haversine)
- Recherche missions par domaine (catégories artisan) + distance

**Volontairement reporté en Phase 2 (ne PAS construire sans demande)** :
- Login Facebook/social, notifications push (FCM), WhatsApp, SMS promo
- Carte/géolocalisation des artisans (map UI)
- Photo dans les avis
- Client web `sos-maison-api-web` (dossier vide, délibéré)
- Back-office admin, abonnements

**Trous identifiés (vrais "missed items")** :
- ❌ Pas de suite de tests PHPUnit/Pest — vérification = script curl smoke uniquement
- ❌ `notification.apis.ts` existe côté mobile mais AUCUNE vue/route notifications (backend stub présent : GET notifications, POST read)
- ❌ Mobile jamais vérifié end-to-end dans le navigateur (ni build prod) — l'utilisateur fait le build lui-même
- ❌ Pas de messagerie "hors mission" (le particulier contacte un artisan avant mission dans la description) — à décider si Phase 1.5

### 🏗️ DÉCISIONS ARCHITECTURALES (héritées des sessions précédentes — NE PAS re-dériver)

#### Enveloppe de réponse API
- **Décision** : `{status: 'success'|'error', message, data, errors}` avec vrais codes HTTP
- **Raison** : rupture assumée avec le schéma legacy biro-web "toujours 200"
- **Impact** : le mobile switch sur le code HTTP, pas sur `response.data.status.code`

#### Un seul guard JWT, pas de dual-token
- **Décision** : artisan et particulier partagent la table `users` + colonne `role`; un seul token
- **Raison** : simplification vs iberis-hr-mobile (qui a un split client-token)
- **Impact** : `EnsureRole` middleware backend + `meta.role` router mobile

#### SQLite en dev, MySQL en prod
- **Décision** : dev DB = SQLite car MySQL de WAMP (Windows) inaccessible depuis WSL
- **Impact** : Haversine calculé en PHP (`MissionService::distanceKm`), jamais en SQL trig — portable sur les 2 moteurs. Ne pas "optimiser" en SQL brut.

#### Pas de hashids, pas de préfixe {lang}
- **Décision** : les deux sont explicitement différés (biro-web les a)
- **Impact** : IDs numériques dans les URLs API pour l'instant

### 🎯 TODO PROCHAINE SESSION
1. **Vérifier le loop complet en navigateur** (l'utilisateur lance build/dev lui-même) : post mission → quote → accept → timer/forfait → reviews → gate débloqué
2. **Formaliser les tests** : porter le smoke script curl en `tests/Feature/*` (Pest ou PHPUnit)
3. **Décider du sort des notifications in-app** : soit brancher une vue sur `notification.apis.ts`, soit retirer le fichier jusqu'à Phase 2
4. **Capacitor packaging** seulement après validation navigateur

---

## 📚 HISTORIQUE SESSIONS

### Session 2026-11-14 (plus tôt) - Backend complet + scaffold mobile
- ✅ Backend Laravel 9 complet et vérifié bout-en-bout par script curl (machine à états, review gate, reassignation, messages, ratings recalculés)
- ✅ Scaffold mobile : config files + src/ complet (13 vues, 6 stores, 8 fichiers apis, ApiService/JwtService)
- ❌ npm install interrompu (repris dans la session suivante)

### Session 2026-11-17 - Messagerie temps réel (Reverb) + appel vocal WebRTC
- ✅ Diagnostiqué le "Reverb ne démarre pas" de la session précédente : faux problème, juste un délai de bind du port (~2-3s) non attendu lors du test précédent. Confirmé par handshake WebSocket brut (101 Switching Protocols).
- ✅ `EchoService.ts` (connect/disconnect/getSocketId), branché dans `auth.ts` (reconnecte à chaque login/switch-role pour rafraîchir le JWT d'auth) et `main.ts` (reconnecte au boot si session persistée). `X-Socket-ID` ajouté aux requêtes API pour que `->toOthers()` exclue bien l'émetteur.
- ✅ Messagerie temps réel vérifiée bout-en-bout (2 sessions navigateur isolées, message apparaît instantanément sans reload, dans les deux sens).
- ✅ Appel vocal WebRTC (voix seule) : `CallService.ts`, signalisation via whisper Echo sur le canal de messagerie existant (`private-mission.{id}`), zéro endpoint backend ajouté. Vérifié bout-en-bout en navigateur (getUserMedia stubbé — `http://<ip>` n'est pas un secure context, limitation de l'environnement de test uniquement).
- ✅ **Piège découvert** : plusieurs process `npm run dev` lancés par erreur en parallèle (tentatives successives) ont cassé le HMR (état React/Vue incohérent, warnings "property accessed during render but not defined"). Leçon : toujours vérifier/tuer les process node existants avant d'en lancer un nouveau (`Get-CimInstance Win32_Process -Filter "name='node.exe'"` côté Windows) plutôt que d'empiler des instances.
- ✅ **Piège réseau WSL↔Windows** : `127.0.0.1`/`localhost` depuis WSL n'atteint PAS de manière fiable un serveur bindé en loopback côté Windows sur cette machine (la "localhost forwarding" de WSL2 ne fonctionne pas ici). Solution : lancer `npm run dev -- --host 0.0.0.0` et accéder via l'IP de l'adaptateur `vEthernet (WSL (Hyper-V firewall))` (visible via `ipconfig` côté Windows, ex. `172.22.16.1`) plutôt que `127.0.0.1`/`localhost`.
- ✅ `php artisan test` 25/25, `vue-tsc` 0 erreur, `npm run build` OK, APK rebuild + installé sur device réel (lancement sans crash confirmé par logcat).
- ❌ Pas testé sur device réel : le micro réel et la permission runtime Android pour l'appel vocal (coupure ADB/USB en fin de session) — seule la signalisation a été vérifiée, en navigateur.
- ✅ Commité et pushé sur `origin/master` sur demande explicite de l'utilisateur (3 commits : upgrade Laravel/Reverb, feature messagerie+appel, docs).

### Session 2026-11-17 (suite) - Sync mission temps réel + refonte UI + diagnostic cross-device
- ✅ **Fausse alerte résolue** : "Accepter/Refuser retourne erreur serveur" rapporté par l'utilisateur juste après le push — en fait j'avais arrêté les serveurs dev pour un "handoff propre" pendant que l'utilisateur testait encore. Confirmé par l'historique console (`ERR_CONNECTION_REFUSED`). **Leçon : ne jamais arrêter les serveurs dev en fin de session sans être sûr que l'utilisateur a fini de tester.**
- ✅ Refonte UI de la carte messagerie/appel sur `MissionDetailView.vue` (bannière "Appeler" trop vide/isolée → icône compacte ; chat sans conteneur → zone scrollable bornée avec auto-scroll et état vide).
- ✅ **Sync mission temps réel + notif sonore** (demande explicite, suite logique de la messagerie temps réel) : nouvel event `MissionUpdated` diffusé après chaque mutation de mission dans les 4 services concernés (`MissionAssignmentService`, `MissionService`, `QuoteService`), écouté côté mobile pour mettre à jour l'état local + toast contextuel + son synthétisé (Web Audio, pas de fichier audio). Clarifié au passage : seul le particulier peut arrêter le compteur, par design (`MissionService::end`, `assertOwner`). Vérifié bout-en-bout navigateur↔navigateur.
- ⚠️ **`php artisan serve` très lent dans cet environnement** (WSL + disque Windows monté en 9p) : 2-10s par requête même à froid, pas une régression de cette session — caractéristique connue de l'environnement (pas de FPM/opcache partagé, chaque accès fichier traverse le montage 9p), aggravée par plusieurs onglets/requêtes concurrentes (serveur mono-thread). Toujours restart propre un seul process à la fois, jamais en accumuler plusieurs.
- Session fermée par l'utilisateur après ce diagnostic ("close this session and open new one") — rien d'autre tenté après.

### Session 2026-11-17 (suite, suite) - Root cause du bug cross-device trouvée et corrigée
- ✅ **Méthode de diagnostic clé — à retenir pour la suite** : pour voir les VRAIS logs console/réseau d'un WebView Capacitor sur un device réel (logcat ne les affiche pas, ou pas fiablement), connecter Chrome DevTools Protocol directement : `adb shell cat /proc/net/unix | grep devtools` → trouve le socket abstrait `webview_devtools_remote_<pid>` → `adb forward tcp:PORT localabstract:webview_devtools_remote_<pid>` → `GET http://127.0.0.1:PORT/json` (côté Windows, pas WSL) donne le `webSocketDebuggerUrl` → s'y connecter avec un simple script Node (WebSocket global natif depuis Node 22+, pas besoin de dépendance) et parler le protocole CDP brut (`Network.enable`, `Page.navigate`, `Runtime.evaluate`, etc.). Ça a permis de voir immédiatement : `WebSocket connection to 'wss://127.0.0.1:8080/...' failed: WebSocket opening handshake timed out` — l'info qui manquait pour tout débloquer.
- ✅ **ROOT CAUSE trouvée** : `pusher-js` (utilisé par `laravel-echo`) a une fonction interne `shouldUseTLS()` qui checke `location.protocol === 'https:'` **AVANT** de regarder notre option `forceTLS` — si la page est en https, il force `wss://` point final, peu importe ce qu'on configure. Capacitor sert TOUJOURS l'app en `https://localhost` (nécessaire pour `getUserMedia`/Geolocation — on ne peut pas juste désactiver ça). Résultat : le téléphone essayait toujours `wss://` contre un Reverb qui ne parlait que `ws://` en clair → échec silencieux, timeout sans erreur UI visible. Le navigateur de dev (servi en `http://`) choisissait correctement `ws://` et marchait — d'où le "ça marche en navigateur mais jamais sur le téléphone".
- ✅ **Fix appliqué** : cert auto-signé généré (`openssl`, SAN pour 127.0.0.1/localhost/10.0.2.2), Reverb configuré en TLS (`config/reverb.php` + `REVERB_TLS_CERT/KEY` dans `.env`), cert bundlé comme resource Android (`res/raw/`) et ajouté comme **trust-anchor** dans `network_security_config.xml` (confiance automatique, zéro manip utilisateur sur le device). `vite.config.ts` du mobile sert aussi en HTTPS avec le même cert (avec repli HTTP si le cert n'existe pas localement) pour que le navigateur de dev continue à fonctionner avec le Reverb maintenant TLS-only.
- ✅ **Vérifié sur le vrai device** (via la méthode CDP ci-dessus) : connexion WSS réussie, `/broadcasting/auth` → 200, abonnement au canal privé réussi, et un message poussé depuis curl **apparaît en live sur l'écran du téléphone sans aucun refresh**. Bug cross-device résolu pour la messagerie.
- ❌ **Pas encore refait pour l'appel vocal spécifiquement** — même mécanisme donc ça devrait marcher, mais interrompu avant de le confirmer explicitement.
- ✅ **Compromis découvert et contourné** : une fois Reverb en TLS-only, le navigateur Playwright/Chrome managé par le harness ne peut plus s'y connecter du tout (refuse les certs auto-signés, pas de flag `--ignore-certificate-errors` disponible dessus). Contournement : lancer un **second Chrome totalement indépendant** (`/opt/google/chrome/chrome --headless=new --remote-debugging-port=N --ignore-certificate-errors --user-data-dir=<tmp>`) et le piloter via le même genre de script CDP brut. Fonctionne bien, mais un cran plus de travail que le navigateur géré par défaut.
- ✅ Cert et clé privée **gitignorés** des deux côtés (`sos-maison-api/storage/certs/`, `android/app/src/main/res/raw/reverb_cert.crt`) — machine-spécifiques, régénérer localement (instructions dans `.env.example`), ne jamais committer une clé privée même pour un cert dev auto-signé.
- Session fermée par l'utilisateur ("start new session plz") juste après la vérification messagerie réussie — appel vocal cross-device à confirmer explicitement la prochaine fois, et décider si/quand committer ce fix (pas fait cette fois, l'utilisateur n'a pas dit "go ahead" pour ce round).

### Session 2026-11-18 - Appel vocal cross-device CONFIRMÉ + sonnerie (interrompue) + 2 pièges d'environnement
- ✅ **Appel vocal web↔téléphone enfin confirmé bout-en-bout** sur mission #9 : navigateur (Chrome indépendant, `--ignore-certificate-errors --use-fake-ui-for-media-stream --use-fake-device-for-media-stream`, piloté en CDP brut depuis **Node côté Windows**, pas WSL — voir piège ci-dessous) appelle le vrai téléphone. Séquence complète confirmée par captures d'écran des deux côtés : offer → téléphone affiche "Appel entrant" (Accepter/Refuser) → accepté → les deux côtés affichent "En appel"/Raccrocher simultanément.
- ⚠️ **Piège découvert : les ports forwardés via `adb forward`/`adb reverse` (et les instances Chrome `--remote-debugging-port`) ne sont accessibles QUE depuis le côté Windows, pas depuis WSL** (`curl 127.0.0.1:PORT` depuis WSL → `ECONNREFUSED`, alors que ça marche depuis `cmd.exe`). **Solution : exécuter les scripts Node de pilotage CDP via `cmd.exe /c "node C:\...\script.mjs"` (Node Windows existe à `C:\Program Files\nodejs\node.exe`), jamais le Node de WSL, dès qu'il s'agit de parler à un port forwardé par adb ou à Chrome lancé côté Windows.**
- ⚠️ **Piège découvert : `adb` n'est pas dans le PATH de WSL** — utiliser le binaire Windows directement via `cmd.exe /c "C:\Users\<user>\AppData\Local\Android\Sdk\platform-tools\adb.exe ..."` (trouvé via `cmd.exe /c "dir /s /b C:\Users\*adb.exe"`).
- ⚠️ **Piège découvert (sévère, à vérifier à chaque reprise de session) : le file-watcher de vite semble peu fiable sur ce disque monté WSL** — après avoir édité `notifySound.ts`/`MissionDetailView.vue`, le serveur vite dev (lancé ~20min avant) n'a jamais affiché la moindre ligne de log HMR, et continuait à servir le bundle d'avant les modifs (confirmé en monkey-patchant `AudioContext` pour compter les oscillateurs créés : 0, alors que l'UI de l'état d'appel elle-même avait changé — donc du JS ancien tournait). **Réflexe à adopter : après toute édition de fichier source pendant qu'un process vite dev tourne depuis un moment, tuer et relancer vite plutôt que de faire confiance au HMR.**
- ✅ **Nouvelle feature demandée (sonnerie d'appel, pour l'appelant ET l'appelé)** : ajoutée dans `notifySound.ts` (`startIncomingRingtone`/`startOutgoingRingback`/`stopRingtone`, même pattern Web Audio synthétisé que le chime existant) + câblée dans `MissionDetailView.vue` via `watch(callState, ...)`. `vue-tsc` 0 erreur. **Pas encore vérifiée en conditions réelles** — le test a été relancé juste au moment où la session a été coupée (après avoir identifié et corrigé le piège vite ci-dessus), donc rien de confirmé dans un sens ou l'autre pour l'instant.
- ✅ **Nouveau cycle complet build Android exécuté** (`npm run build` + `npx cap sync android` + `build_debug.bat` + `adb install -r`) pour que le téléphone ait le code de la sonnerie — mais fait pendant la même confusion de cache vite, à revérifier que c'était bien le bon code au moment du build (le build Android utilise `dist/`, généré par `npm run build`, indépendant du serveur dev — donc normalement fiable, contrairement au test navigateur).
- ⚠️ **Confusion évitée de justesse** : au premier essai de lancer un Chrome de test isolé (`--user-data-dir=C:\temp\chrome-artisan-test`), la liste des onglets a d'abord affiché des pages "Connexion à un compte Google"/"Se connecter à Chrome" — panique initiale de croire qu'on s'était attaché au Chrome personnel réel de l'utilisateur. Vérifié ensuite via `Get-CimInstance Win32_Process` que c'était bien un PID distinct avec le bon `--user-data-dir` : c'était juste le premier-lancement standard de Chrome sur un profil neuf (écrans d'accueil + extensions poussées par policy), pas une vraie session personnelle. **Retenir : toujours vérifier la command line du PID réel avant de conclure à une fuite de données, mais aussi ne pas assumer qu'un nouveau `--user-data-dir` est forcément une fenêtre "propre" visuellement au premier lancement.**
- ⚠️ **Message utilisateur ambigu non clarifié** : "artisan can listen appel" reçu pendant le debug de la sonnerie, sens pas clair (l'artisan entend-il l'appel normalement ? demande-t-il que ce soit le cas ?) — à clarifier en priorité à la reprise, ne pas deviner.
- Session fermée par l'utilisateur ("stop here and open new session") en plein milieu du test de la sonnerie, juste après avoir tué vite pour corriger le piège de cache — rien de plus tenté après le nettoyage de fin de session.

### Session 2026-11-18 (suite) - Ringback confirmé réel, feature "appel global" ajoutée, découverte que l'utilisateur teste en parallèle sur son téléphone
- ✅ **Ringback (sonnerie côté appelant) confirmé réellement fonctionnel**, pas juste "le code s'exécute" : monkey-patch de `AudioContext.prototype.createOscillator` sur la page du navigateur artisan fraîchement rechargée (après avoir tué/relancé vite proprement, cf. piège de la session précédente) → `osc: 2, ctx: 1` juste après un clic sur "Appeler". C'est une preuve directe de génération audio, pas une simple observation d'état UI.
- ⚠️ **Découverte en cours de route : l'utilisateur testait l'app directement sur son téléphone physique EN PARALLÈLE de mes propres scripts CDP/adb** pendant une bonne partie de ce diagnostic. Ça explique plusieurs observations déroutantes (des logs `Preferences.get/remove/set` mystérieux, un écran capturé qui montrait soudain le launcher Android au lieu de l'app). **Signal qui aurait dû alerter plus tôt : des captures d'écran qui ne correspondent à aucune action que j'ai initiée.** Les messages utilisateur reçus pendant ce round ("artisan can listen appel", "l'utilisateur veut accepter sans ouvrir l'app comme Messenger", "rien ne s'affiche hors de l'app") sont en fait ses propres observations de test manuel, pas des questions abstraites.
- ✅ **Nouvelle feature substantielle ajoutée suite à ces retours, avec clarification de scope via `AskUserQuestion`** (choix : overlay global tant que l'app est ouverte, PAS du vrai push/FCM qui serait Phase 2) : refonte de l'architecture d'appel pour qu'il sonne depuis N'IMPORTE QUEL écran de l'app, pas seulement la page de la mission concernée, et qu'il ne raccroche plus automatiquement si on quitte cette page.
  - Nouveau `src/core/services/CallManager.ts` : singleton (`Map<missionId, CallSession>` + état `reactive()` séparé, **volontairement hors de tout store Pinia** — mélanger des instances de classe avec des champs `private` TypeScript et le proxy deep-reactive de Pinia est un piège connu, les méthodes de la classe accédées via le proxy peuvent planter sur l'accès aux champs privés). `ensureCallSession()` idempotent, `syncActiveCallSessions(role)` qui fetch `/missions/mine` (particulier) ou `/quotes/mine` filtré `accepted` (artisan) et enregistre une session par mission active.
  - Branché dans `auth.ts` (login/logout), `main.ts` (boot), `missionsStore.ts`/`quotesStore.ts` (chaque fetch de liste ré-enregistre aussi les sessions actives trouvées, filet de sécurité).
  - Nouveau `src/components/GlobalCallOverlay.vue` monté dans `App.vue` — bannière fixe visible partout, et c'est maintenant CE composant qui possède le `watch()` de la sonnerie (retiré de `MissionDetailView.vue`, sinon elle ne sonnerait que si cette page précise était montée — contraire au but de la feature).
  - `MissionDetailView.vue` : `callState` passe de `ref` local à `computed` sur l'état partagé ; **au démontage, ne raccroche plus et ne quitte plus le channel Echo entier** (seulement `stopListening` sur les 2 events spécifiques messagerie, pas le channel complet) — sinon ça aurait tué les listeners d'appel globaux puisqu'ils partagent le même channel Echo par mission.
  - `vue-tsc` 0 erreur, `npm run build` OK — **cette fois vérifié explicitement que le nouveau code est bien dans `dist/` avant de synchroniser Android** (`grep -rl "global-call-overlay" dist/assets/*.js`), après m'être fait avoir une fois déjà ce round par un build qui ne contenait pas les changements.
  - APK rebuild + réinstallé sur le device réel, relancé, aucun crash (`logcat` vérifié).
  - ❌ **Rien de tout ça n'a été testé fonctionnellement** — ni la sonnerie finale sur le téléphone, ni l'overlay global, ni la survie de l'appel à la navigation. Coupé juste après l'install + check logcat, sur demande explicite de fermeture de session.
- ⚠️ **Piège USB/ADB réel rencontré (pas un faux négatif logiciel cette fois)** : en plein diagnostic audio côté téléphone, `curl`/`fetch` vers un port forwardé par `adb forward` s'est mis à bloquer indéfiniment (jamais de réponse, jamais d'erreur immédiate). Confirmé réel via `tasklist | findstr curl` côté Windows montrant plusieurs process `curl.exe` zombies accumulés. Résolu par `taskkill /F /IM curl.exe` + `adb forward --remove-all` + nouveau forward sur un port différent. **Si un script CDP/curl reste bloqué sans aucune réponse (ni erreur ni timeout rapide), suspecter l'USB avant de re-déboguer le code applicatif.**
- Session interrompue par l'utilisateur ("save this session and open new one") juste après l'install+vérif-crash de l'APK — nettoyage de fin de session fait immédiatement après (scripts CDP supprimés, process backend/vite/reverb tués, Chrome de test fermé).

### Session 2026-12-15 — 6 features "quick win", Playwright cassé toute la session, bug de traduction de catégorie trouvé+corrigé
- Contexte : après un brainstorm de features utiles aux deux côtés (artisan + particulier), l'utilisateur a dit "go ahead" sur 6 items jugés faciles : favoris, rebook, photo de mission, stats artisan, modèles de devis, badges. Tout implémenté backend+mobile, 32/32 tests, `vue-tsc` propre.
- ⚠️ **Playwright/Chrome totalement cassé cette session** (crash SIGTRAP puis SIGSEGV au lancement, sur `mcp__playwright__*` ET `mcp__plugin_playwright_playwright__*`) — vidage du profil Chrome MCP tenté, sans effet. Ressources système vérifiées OK (pas de saturation mémoire/disque, pas de zombies). Conclu : problème d'environnement, pas de code. Bascule complète sur vérification par device réel.
- ✅ **Bug réel trouvé en testant sur le device réel (pas un faux négatif)** : la réécriture des 36 catégories (session précédente) réutilisait volontairement 5 anciens slugs (`plomberie`, `electricite`, etc.) pour préserver les données de test existantes — mais les anciennes clés i18n pour CES MÊMES slugs (`categories.electricite` = "Electrical" en EN) étaient encore présentes dans `fr.json`/`en.json`/`ar.json`, et `useCategoryName()` priorise toujours une clé i18n existante sur le nom backend. Résultat : "Électricien" s'affichait "Electrical" en prod. **Piège généralisable : toute réutilisation de slug lors d'un reseed de données doit s'accompagner d'une vérification des clés i18n associées à l'ancien jeu de données, pas seulement d'un grep sur le code.** Corrigé en supprimant le bloc `categories` obsolète des 3 fichiers (vérifié que seuls 2 fichiers y font référence dynamiquement, tous deux avec garde `te()`).
- ⚠️ **adb absent du `PATH`** dans ce shell en reprenant la session (environnement WSL apparemment réinitialisé) — retrouvé à `/mnt/c/Users/iyedg/AppData/Local/Android/Sdk/platform-tools/adb.exe`. **Piège : c'est un binaire Windows — `adb pull` vers un chemin `/mnt/c/...` échoue silencieusement avec "No such file or directory" côté résolution Windows.** Toujours `pull` vers un chemin Linux pur (scratchpad) d'abord.
- Travail committé (1 commit, 32 fichiers, suite verte) mais **pas pushé** — l'utilisateur n'a pas demandé de push.
- Standing order de l'utilisateur (donnée lors d'une session précédente, rappelée ici) : dès qu'une conversation dépasse ~40k (contexte), s'arrêter à un point propre (tests verts, docs à jour, commit fait) et recommander explicitement d'ouvrir une nouvelle session plutôt que de continuer indéfiniment dans le même fil.

### Session 2026-12-19 — "Intéressé, discutons" (mobile), décision d'architecture sur le schéma `messages`, TLS workaround reconfirmé
- Contexte : brainstorm de features de connexion artisan↔particulier (la session a d'abord donné 5 nouvelles idées sans regarder la mémoire — **toujours commencer par relire `project_sosmaison_connection_features_backlog` en mémoire longue durée avant de rebrainstormer depuis zéro**, 4 des 5 items de l'ancienne liste étaient déjà faits). L'utilisateur a choisi la 2e idée de la nouvelle liste : un tap "Intéressé, discutons" pour qu'un artisan ouvre le chat avant le devis complet.
- **Décision d'architecture clé** : `messages` n'a pas de colonne pour distinguer plusieurs artisans sur une même mission → impossible de threader plusieurs conversations "intéressé" simultanées sans réécrire le schéma. Choix délibéré : un seul artisan "en conversation" à la fois pré-assignation (premier arrivé gagne), implémenté en élargissant `Mission::participantIds()` pour retomber sur `interested_artisan_id` quand `assigned_artisan_id` est vide — ce seul changement suffit à débloquer la messagerie REST **et** l'auth du channel Reverb (`routes/channels.php`), les deux dépendant déjà de `participantIds()`. Si une future demande veut vraiment plusieurs conversations parallèles par mission, il faudra ajouter une colonne de thread sur `messages` — pas fait ici, hors scope.
- ✅ **Vérifié en live** (Playwright `mcp__plugin_playwright_playwright__*`, 3 contextes isolés) — a de nouveau fallu le contournement TLS déjà documenté (`sos-maison-api/storage/certs/reverb.{crt,key}` déplacés, `.env` basculé en HTTP, vite Windows relancé avec `--host 0.0.0.0`, accès depuis WSL via l'IP de gateway `172.22.16.1` plutôt que `localhost`) — **confirme que ce contournement reste fiable et reproductible d'une session à l'autre**, pas un bricolage ponctuel. Remis en état exact après coup (diff textuel des lignes `REVERB_*` vérifié, pas juste "ça a l'air pareil").
- ⚠️ **Mots de passe de comptes de test à nouveau réinitialisés via tinker** (`artisan1_*`, `artisan2_*`, `artisanfar_debug`, `particulier@test.com` → `password123`) — confirme le pattern déjà noté : les mots de passe seedés sont perdus/inconnus d'une session à l'autre, toujours prévoir ce reset avant un test live plutôt que de deviner.
- ⚠️ **Piège à surveiller à l'avenir** : un artisan de test (`artisan1_1794679386@test.com`, id 2) avait un avis obligatoire en attente (`review.gate`), ce qui l'aurait bloqué sur CE test précis — vérifié via `ReviewService::hasPendingMandatoryReview()` en tinker avant de choisir quel compte utiliser plutôt que de découvrir le blocage en plein test navigateur.
- Pas committé — l'utilisateur n'a pas demandé de commit ce tour-ci.

### Session 2026-12-19 (suite 2) — 3 features restantes du backlog en une passe, piège "serveur dev périmé" reconfirmé
- L'utilisateur a répondu "1 2 3 all" (texte libre, pas une des options proposées) à une question à choix multiple sur quelle feature construire ensuite — interprété comme "construis les 3 features restantes listées, pas juste une". **Piège de communication à retenir : quand la réponse à un AskUserQuestion ne correspond à aucune option proposée et reste ambiguë, mieux vaut la reformuler/confirmer que de deviner silencieusement** — ici le risque était faible (3 features utiles de toute façon), mais la prochaine fois une réponse aussi étrange mérite un aller-retour rapide plutôt qu'une interprétation a posteriori.
- ⚠️ **Piège réel reconfirmé (déjà documenté plusieurs fois dans ce projet, voir sessions 2026-12-16/18)** : `php artisan serve` tournait depuis le tout début de cette session, avant toutes les migrations/modifs de `$fillable` d'aujourd'hui. Résultat : un test manuel via `curl` montrait `invited_artisan_id` silencieusement absent de la réponse, alors que **les tests PHPUnit automatisés passaient très bien** (ils rebootent Laravel à chaque appel de test, donc jamais touchés par ce piège). Reconnu immédiatement grâce à la mémoire existante, résolu par un simple redémarrage du serveur. **Leçon reconfirmée : quand un comportement HTTP réel contredit des tests automatisés qui passent sur le même code, suspecter un process `artisan serve` obsolète avant de re-déboguer le code.**
- ✅ Nouveau fichier de test dédié `tests/Feature/MissionConnectionFeaturesTest.php` plutôt que d'ajouter à `QuickWinFeaturesTest.php` (qui date d'une session différente, nom plus très exact pour ce nouveau lot) — 6 tests, suite complète 45/45.
- ✅ Piège Eloquent mineur rencontré en écrivant un test : `Mission::update(['created_at' => ...])` échoue silencieusement (pas dans `$fillable`) — utiliser `forceFill(['created_at' => ...])->save()` pour backdater un timestamp en test, comme `MissionExpiryService`'s test le fait déjà pour `assigned_at` (qui, lui, EST fillable, d'où la différence).
- Pas committé — l'utilisateur n'a pas demandé de commit ce tour-ci.

### Session 2026-12-19 (suite) — Distance + temps de réponse sur les devis, bug de signe réel trouvé dans le calcul "quick_responder"
- Contexte : 2e pick de la même liste de brainstorm (round 2). Réutilisation volontaire de l'existant (`Geo::distanceKm`, le calcul de `badgesFor()`) plutôt que de réinventer — exactement l'esprit demandé par l'utilisateur de départ ("any idea").
- ⚠️ **Bug réel, pas lié à la feature demandée, trouvé en vérifiant avec Tinker** : `ArtisanProfileService::badgesFor()` appelait `$quote->created_at->diffInMinutes($mission->created_at)` au lieu de `$mission->created_at->diffInMinutes($quote->created_at)` — dans cette version de Carbon, `diffInMinutes()` n'est PAS absolu par défaut (contrairement à l'hypothèse naturelle), donc le résultat était systématiquement négatif. Conséquence silencieuse : le badge "quick_responder" était attribué à quasi tout artisan ayant 3+ devis, indépendamment de sa vraie vitesse, depuis sa mise en prod — aucun test ne l'avait détecté (la suite teste l'existence du mécanisme de badges, pas la valeur précise de celui-ci). **Piège généralisable : quand on extrait/réutilise un calcul temporel existant pour un nouvel usage visible (ici, afficher la valeur brute au lieu d'un simple booléen caché), vérifier le signe avec de vraies données via Tinker avant de faire confiance au code existant — un bug de signe reste invisible tant que la sortie est juste un booléen, mais devient visible immédiatement dès qu'on affiche le nombre.** Corrigé, suite complète relancée (39/39 verts).
- ✅ **Trou de traduction comblé** : les clés ajoutées à la session précédente ("Intéressé") n'avaient été mises qu'à `fr.json`/`en.json`, pas à `ar.json` — alors que le mobile maintient bien les 3 langues en parallèle. Ajouté en même temps que les nouvelles clés de cette session. **À vérifier systématiquement désormais : toute nouvelle clé i18n doit aller dans les 3 fichiers, pas seulement fr/en.**
- ✅ Vérification live avec une version allégée du contournement TLS habituel : comme cette feature ne déclenche aucun `broadcast()`, seul le certificat auto-signé de vite (basé sur l'existence du fichier, indépendamment de `.env`) bloquait Playwright — déplacer les 2 fichiers de certs a suffi, sans toucher au `.env` du backend ni redémarrer Reverb. Plus rapide que le contournement complet quand la feature testée est purement REST.
- Pas committé — l'utilisateur n'a pas demandé de commit ce tour-ci.

### Session 2026-12-22 — Chats privés par artisan
- **Correction d'une erreur du 2026-12-19** : `messages` permettait déjà de séparer les fils (l'artisan est toujours `sender_id` ou `receiver_id`), le créneau unique "Intéressé" n'était pas une vraie contrainte de schéma. Il provoquait en plus une fuite : l'artisan assigné lisait le chat de l'artisan précédent.
- Les données visibles dépendent du lecteur : ne jamais diffuser un `Mission` complet, seulement l'état, et laisser le client re-fetch. Avant d'eager-load un profil, vérifier `$hidden`.
- **Test live sans toucher aux données, `.env` ni certs** : copier `database.sqlite`, puis lancer `serve --no-reload` et `reverb:start` avec `DB_DATABASE=<copie> REVERB_SCHEME=http REVERB_TLS_CERT= REVERB_TLS_KEY=` ; vite avec une config temporaire sans `https` et `VITE_REVERB_SCHEME=http`. Arrêter vite par le PID de son port, jamais `taskkill /IM node.exe` (tue aussi les process de l'utilisateur).

### Session 2026-12-22 (suite) — Description par photo (IA)
- La référence locale de l'API Claude était périmée (modèles, prix) : vérifier la page des modèles sur platform.claude.com avant de choisir. Modèle réglable par `.env`, sans toucher au code.
- Sur les modèles récents, ne lire le JSON que si `stopReason === 'end_turn'`.
- Ne pas injecter `Anthropic\Client` dans un constructeur : charger le SDK prend plusieurs secondes sur `/mnt/c` et ralentissait même la simple vérification de disponibilité. Le résoudre au moment de l'appel.
- `phpunit.xml` vide `ANTHROPIC_API_KEY` pour que les tests n'appellent jamais le vrai service, même avec une clé dans `.env`.
- Test live sans clé : petit serveur Python qui imite `/v1/messages`, via `ANTHROPIC_BASE_URL`. Si le navigateur Playwright MCP plante au lancement (SIGTRAP), utiliser `playwright-core` en headless avec `/opt/google/chrome/chrome`.
- **Redémarrer `artisan serve` après tout changement PHP ou de routes** : `opcache.validate_timestamps` est désactivé en CLI sur cette machine, un serveur déjà lancé garde l'ancien code.

### Session 2026-12-22 (suite) — Bascule vers Gemini + voix
- L'utilisateur a demandé pourquoi pas Gemini : raison honnête = je n'avais pas comparé. Gemini fait photo ET voix avec une clé, essai gratuit, dispo en Tunisie ; Claude aurait exigé un 2e service pour la voix. **Leçon : comparer les options et les présenter avant de choisir un fournisseur payant.**
- API Gemini actuelle = **Interactions API** (`POST /v1beta/interactions`, en-tête `x-goog-api-key` + `Api-Revision`), pas `generateContent` (legacy). Réponse : `steps[]` → `type:model_output` → `content[].text`. `generation_config.thinking_level`, `response_format.{type,mime_type,schema}`, `store:false` pour ne rien garder, `system_instruction`.
- Pas de SDK PHP officiel Gemini : simple `Http::` Laravel, testé avec `Http::fake()`/`Http::sequence()` — pas de vrai réseau en test.
- Enregistrement voix web : `useVoiceRecorder` (MediaRecorder, 32 kbit/s, 60 s max). `getUserMedia({audio})` réutilise la permission RECORD_AUDIO déjà là pour les appels. Couper le micro sur `onIonViewWillLeave` ET `onUnmounted` (Ionic garde la page en vie).
- Test live du micro en headless : flags Chrome `--use-fake-ui-for-media-stream --use-fake-device-for-media-stream` + `--unsafely-treat-insecure-origin-as-secure=<url>` (getUserMedia exige un contexte sûr).
- ⚠️ Le serveur vite de test (via cmd.exe) a planté une fois sur `memory allocation failed` côté Windows — pas un bug appli ; le relancer détaché (`setsid … < /dev/null`).

### Session 2026-12-22 (suite) — Bouton SOS (dernière feature round 3)
- Constat clé : avant le SOS, **aucune notif de nouvelle mission n'était temps-réel** — tout était en pull (liste notifs / refresh). Reverb ne servait que les updates de mission et les appels. Le SOS a donc introduit un canal par utilisateur `user.{id}` (`UrgentMissionPosted` → `.mission.sos`) : c'est le vrai cœur du SOS, et le point d'accroche futur pour FCM.
- Reach urgence = métier + 25 km (ou rayon perso si plus grand), **sans** filtre `availability_status` (une urgence doit trouver n'importe qui). Mission normale : inchangée (dispo + rayon perso).
- Piège : `Mission::create($data + [...])` ne met pas `is_urgent` sur l'instance retournée si absent de `$data` (le défaut DB ne s'applique qu'au reload) → normaliser `$data['is_urgent'] = ! empty(...)` avant create pour que la réponse et la branche SOS soient fiables.
- Mobile : `UserAlerts.ts` (re)bind sur le canal `user.{id}` à chaque nouvelle instance Echo (clé = instance), appelé après `connectEcho()` au boot ET au login. RECORD_AUDIO/WS déjà en place.
- Vérif live SOS validée bout-en-bout (Reverb http, 2 contextes) : client poste urgent → artisan reçoit toast + carte "URGENCE" en tête. FCM non fait (Firebase requis).

### Session 2026-12-23 — Suivi "en route" (live location)
- ⚠️ **Reverb `accept_client_events_from => 'members'`** (config/reverb.php) : les whispers ne sont relayés qu'entre **membres d'un canal presence**. Un `echo.private(...)` ne suffit pas pour whisper↔whisper — il faut `echo.join(...)` (presence). C'est pourquoi les appels marchent (ils joignent presence) et pourquoi `useLiveLocation` joint presence, pas private.
- Piège de test : `watchPosition` avec une position statique (Playwright `geolocation` fixe) ne se déclenche qu'une fois → les deux whispers se croisent avant que l'autre soit abonné → rien reçu. Simuler le mouvement via `context.setGeolocation(...)` répété pour vérifier le relais. Sur un vrai téléphone qui bouge, pas de souci.
- Geolocation navigateur exige un **contexte sûr** : en test http, lancer Chrome avec `--unsafely-treat-insecure-origin-as-secure=<url>` (comme getUserMedia). Le vrai téléphone (Capacitor/https) n'a pas ce souci.
- Le toggle client de la carte dépend d'un unique broadcast `.mission.updated` (comme tous les changements d'état de l'app) — parfois raté en test, se corrige au prochain fetch. Trait existant, pas nouveau.
- Décision utilisateur : les deux se voient mutuellement, uniquement pendant "en route".
