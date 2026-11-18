# 🎯 TÂCHES ACTIVES - SOSMAISON

## État actuel : Design system mobile appliqué sur les 14 vues + 3 nouvelles (artisans/). Testé sur device Android réel (Infinix X6525, sans crash). Login/Register repensés + sélecteur de position manuel sur carte (Leaflet) ajoutés. Bug réseau cleartext corrigé (network_security_config), bug white-screen sur token expiré corrigé, switch de rôle particulier↔artisan en pill header (style iberis-hr-mobile), recherche d'artisans par catégorie/distance ajoutée, portfolio photo artisan (upload local) + historique missions terminées ajoutés sur le profil public. Messagerie temps réel (Reverb) + appel vocal WebRTC implémentés et vérifiés bout-en-bout en navigateur. Sync mission (compteur/statut) + notif sonore ajoutés, vérifiés navigateur↔navigateur. **Root cause du bug cross-device (téléphone) trouvée et corrigée (TLS sur Reverb) — messagerie temps réel ET appel vocal confirmés fonctionnels bout-en-bout entre navigateur et vrai téléphone (mission #9). Sonnerie d'appel (appelant + appelé) codée mais PAS ENCORE vérifiée en vrai (audio) — voir section ci-dessous.**

## ⚠️ EN COURS — reprendre ici en priorité (session 2026-11-18)

**Appel vocal web↔téléphone : CONFIRMÉ FONCTIONNEL bout-en-bout.** Navigateur (artisan, Chrome indépendant `--ignore-certificate-errors`) a appelé le vrai téléphone (particulier, Infinix X6525, APK réinstallé) sur Mission #9 : séquence complète offer→ringing ("Appel entrant" avec Accepter/Refuser affiché sur le téléphone)→accept→answer→in-call ("En appel"/Raccrocher affiché **des deux côtés simultanément**, capture d'écran confirmée sur le téléphone ET le navigateur). C'est la première confirmation réelle sur device physique (avant, seul le build+lancement sans crash était vérifié).

**Nouvelle demande utilisateur traitée cette session : sonnerie sonore pour l'appel (pas juste le chime de notif mission existant).**
- [x] `src/core/helpers/notifySound.ts` : ajout de `startIncomingRingtone()` (sonnerie double-burst ~480/440Hz répétée toutes les 2s, côté appelé/`ringing`) et `startOutgoingRingback()` (tonalité simple 425Hz répétée toutes les 3s, côté appelant/`calling`), plus `stopRingtone()`. Même pattern Web Audio synthétisé que `playNotificationSound()` (pas d'asset audio).
- [x] `MissionDetailView.vue` : `watch(callState, ...)` démarre/arrête la bonne sonnerie selon l'état (`calling`→ringback, `ringing`→ringtone, sinon stop), + `stopRingtone()` au `onUnmounted`.
- [x] `vue-tsc --noEmit` 0 erreur.
- [ ] **PAS VÉRIFIÉ EN CONDITIONS RÉELLES** : testé une fois via CDP + monkey-patch de `AudioContext` pour compter les oscillateurs créés, résultat 0 — mais la cause identifiée est que le **serveur vite dev tournait depuis avant mes modifications et n'avait pas rechargé les fichiers modifiés** (watcher de fichiers vite peu fiable sur ce disque monté WSL, aucune ligne de log HMR après le démarrage initial malgré les edits). Vite a été tué pour forcer un rechargement propre juste au moment où la session a été coupée — **le test du son n'a donc commencé qu'après la correction, jamais conclu**.
- [ ] **Prochaine étape exacte** : relancer `npm run dev -- --host 0.0.0.0 --port 5190` **après avoir vérifié qu'aucun ancien process vite ne tourne déjà** (sinon même piège de cache obsolète), recharger la page mission (navigateur), recliquer "Appeler", vérifier que `window.__oscCount` (si repatché) ou simplement l'écoute audio réelle confirme la sonnerie. Pour le téléphone : il faut un nouveau `npm run build` + `npx cap sync android` + `build_debug.bat` + `adb install -r` (déjà fait une fois cette session avec le code son — mais potentiellement AVANT que tout soit stable, à revérifier) avant que le téléphone ait le bon code, car l'APK est un bundle figé, pas du live-reload.
- [ ] **Risque à vérifier séparément, signalé par l'utilisateur sans confirmation obtenue** : message reçu "artisan can listen appel" pendant le debug — pas investigué, sens exact ambigu (l'artisan entend-il l'appel normalement ? ou demande-t-il que l'artisan PUISSE écouter ?). À clarifier avec l'utilisateur en priorité à la reprise.

## ✅ RÉSOLU (session 2026-11-17, suite — pour mémoire, section précédente)

**Root cause trouvée et corrigée** : le téléphone ne se connectait jamais à Reverb (confirmé : aucun appel `/broadcasting/auth` jamais émis). Cause réelle, isolée via Chrome DevTools Protocol connecté directement au WebView du téléphone (`adb forward` sur le socket abstrait `webview_devtools_remote_<pid>`, trouvable via `adb shell cat /proc/net/unix | grep devtools`) : **`pusher-js` force `wss://` dès que la page elle-même est servie en `https://`, quel que soit notre `forceTLS: false`** (`pusher.js` : `function shouldUseTLS(opts) { if (runtime.getProtocol() === 'https:') return true; ... }` — le check du protocole de la page passe AVANT de regarder notre option). Capacitor sert toujours l'app en `https://localhost` (nécessaire pour `getUserMedia`/Geolocation), donc le téléphone essayait TOUJOURS `wss://127.0.0.1:8080` contre un Reverb qui ne parlait que `ws://` en clair → timeout silencieux, jamais d'erreur bloquante visible côté UI. En navigateur ça marchait car la page de dev était en `http://` (donc `ws://` correctement choisi) — **c'est pour ça que ça marchait en navigateur↔navigateur mais jamais avec le téléphone**.

### Corrigé (vérifié) :
- [x] Cert self-signé généré pour `127.0.0.1`/`localhost`/`10.0.2.2` (`sos-maison-api/storage/certs/reverb.{crt,key}`, `openssl req -x509 ... -days 3650`, gitignored — régénérer localement, voir `.env.example`).
- [x] `config/reverb.php` : `servers.reverb.options.tls` lit `REVERB_TLS_CERT`/`REVERB_TLS_KEY` (nouvelles vars `.env`). `config/broadcasting.php` : `client_options.verify = false` pour que les appels Guzzle internes (Laravel → Reverb pour publier les events) ignorent la vérification du cert auto-signé.
- [x] `REVERB_SCHEME=https` dans `.env`/`.env.example`.
- [x] Reverb démarre bien en `tls://0.0.0.0:8080` (`INFO Starting secure server...`), handshake WSS testé au curl (`curl -k https://127.0.0.1:8080/app/...` → 101 + `connection_established`).
- [x] Cert copié en resource Android (`android/app/src/main/res/raw/reverb_cert.crt`, gitignored, à recopier après régénération) et ajouté comme **trust-anchor** dans `network_security_config.xml` (`<trust-anchors><certificates src="@raw/reverb_cert"/><certificates src="system"/></trust-anchors>`) — le téléphone fait confiance au cert auto-signé **sans aucune manip manuelle** sur le device.
- [x] **Vérifié bout-en-bout sur le vrai téléphone** (via CDP connecté au WebView, cf. méthode ci-dessus) : WebSocket WSS se connecte (`101 Switching Protocols`), `pusher:connection_established` reçu, `POST /broadcasting/auth` → 200, `pusher:subscribe` sur `private-mission.8` → `subscription_succeeded`. Puis un message envoyé via curl (comme "l'autre participant") **apparaît en live sur l'écran du téléphone, sans aucun refresh** — capture d'écran confirmée.
- [x] `vite.config.ts` (mobile) : sert maintenant en HTTPS avec le même cert (`server.https`), avec repli automatique en HTTP si le cert n'existe pas localement (`npm run dev` reste utilisable sans setup pour qui n'a pas encore généré le cert). Nécessaire pour que le **navigateur** aussi utilise `wss://` désormais (cohérent avec le nouveau Reverb TLS-only) — sinon le navigateur, resté en `http://`, ne peut plus du tout parler à Reverb.

### Appel vocal web↔téléphone : tentative en cours, interrompue avant conclusion (session 2026-11-17, suite suite)
- [x] Mission **#9** ("Test appel voix TLS") créée propre : devis soumis, accepté, assignation acceptée → statut `accepted`, utilisable directement pour retester sans rien recréer. (Mission #8 est `completed` avec avis déjà soumis des deux côtés — plus bloquante.)
- [x] Confirmé : navigateur (cette fois un **second Chrome indépendant**, lancé avec `--remote-debugging-port=9444 --ignore-certificate-errors --use-fake-ui-for-media-stream --use-fake-device-for-media-stream --headless=new`, piloté par un script Node en CDP brut — le Chrome MCP géré par le harness ne peut pas ignorer les certs auto-signés) se connecte bien en `wss://127.0.0.1:8080` et s'abonne à `private-mission.9` avec succès (même séquence que pour le téléphone : 101 Switching Protocols → `broadcasting/auth` 200 → `subscription_succeeded`).
- [x] Côté téléphone : connecté et navigué jusqu'à `Mission #9` via taps adb réels (le login direct par injection localStorage + `Page.navigate`/`pushState` CDP s'est révélé peu fiable sur l'app Capacitor packagée — contrairement au navigateur de dev classique, elle n'a pas de fallback SPA pour les deep links, et le trick `pushState`+`popstate` n'a pas réveillé vue-router ; les taps adb réels, bien que plus lents, restent la méthode fiable pour piloter l'app sur device).
- [ ] **Interrompu avant la conclusion** : script en cours d'exécution pour cliquer le bouton "Appeler" (icône `.call-icon-btn`) côté navigateur artisan et observer si le téléphone (particulier, déjà sur Mission #9) reçoit bien l'état "Appel entrant" — ce test n'a **pas été confirmé réussi ni échoué**, il a été coupé par la demande de fermeture de session avant le clic final.
- [ ] **Piège rencontré, à anticiper** : les tunnels `adb reverse` (8080 et 8787) sautent silencieusement de temps en temps pendant une session longue (USB flaky, déjà noté ailleurs) — se traduit par `ERR_CONNECTION_REFUSED` sur le téléphone même si le backend tourne très bien. Toujours vérifier `adb reverse --list` en premier si le téléphone semble ne plus parler au backend.
- [ ] **Prochaine étape exacte pour reprendre** : relancer backend (`php artisan serve` + `php artisan reverb:start --debug`) + `npm run dev -- --host 0.0.0.0 --port 5190` (HTTPS automatique si le cert existe), vérifier `adb reverse --list`, remettre le téléphone sur Mission #9 (Mes missions → "Test appel voix TLS"), ouvrir un navigateur (idéalement avec cert ignoré, cf. méthode Chrome indépendant ci-dessus, ou simplement cliquer "Avancé → Continuer" sur l'avertissement dans un vrai navigateur humain) sur `https://<ip>:5190/missions/9` connecté en artisan, cliquer Appeler, et observer le téléphone.
- [ ] **Compromis à garder en tête** : Reverb est maintenant **TLS-only**. Tout test navigateur futur doit passer par `https://<ip>:5190` (plus `http://`).

## ✅ FAIT (session 2026-11-17) — messagerie temps réel + appel vocal WebRTC

Suite de la session 2026-11-16 (upgrade Laravel 12 / PHP 8.2 / Reverb déjà en place mais non vérifié). Tout ce qui suit est vérifié et prêt à committer.

- [x] **Reverb fonctionne correctement** — le "ne démarre pas" de la session précédente était un faux problème de timing (le process met ~2-3s à bind le port après le lancement, le test précédent avait curl trop tôt). Vérifié : `php artisan reverb:start` bind bien `0.0.0.0:8080`, handshake WebSocket testé au curl (`HTTP/1.1 101 Switching Protocols`, `pusher:connection_established` reçu).
- [x] **Frontend Echo** : `laravel-echo` + `pusher-js` installés (via `cmd.exe` depuis WSL, pas npm WSL direct — cohérent avec la règle existante). Nouveau `src/core/services/EchoService.ts` (`connectEcho()`/`disconnectEcho()`/`getEcho()`/`getSocketId()`, broadcaster `reverb`, auth via `Authorization: Bearer <jwt>` sur `/broadcasting/auth`). Branché dans `stores/auth.ts` (`setAuth`→connect, `purgeAuth`→disconnect — recrée la connexion à chaque login/switch-role pour rafraîchir le header d'auth) et `main.ts` (reconnect au boot si session persistée). `ApiService.ts` ajoute le header `X-Socket-ID` (via `getSocketId()`) pour que `->toOthers()` côté backend exclue bien l'émetteur. Nouvelles vars `.env`/`.env.example` : `VITE_REVERB_APP_KEY/HOST/PORT/SCHEME`.
- [x] **Messagerie temps réel** : `MissionDetailView.vue` s'abonne à `private-mission.{id}` (`.message.sent`) dès que `assigned_artisan_id` est défini (comme le polling existant), ajoute les messages entrants au tableau local sans refetch, `leave()` au démontage. **Vérifié bout-en-bout** : 2 onglets navigateur isolés (particulier + artisan, mission créée/devis accepté via API), message envoyé d'un côté apparaît instantanément de l'autre **sans aucun rechargement** — testé dans les deux sens.
- [x] **Appel vocal WebRTC (voix uniquement)** : nouveau `src/core/services/CallService.ts` (classe `CallSession`) — signalisation 100% via whisper/client-events sur le canal Echo existant `private-mission.{id}` (`call-offer`/`call-answer`/`call-ice-candidate`/`call-hangup`), aucun endpoint backend ajouté (confirmé : `accept_client_events_from: 'members'` dans `config/reverb.php` autorise déjà les whispers par défaut pour les membres d'un canal privé). STUN public uniquement (`stun:stun.l.google.com:19302`), file d'attente des ICE candidates reçus avant la remote description. UI intégrée dans `MissionDetailView.vue` (bannière Appeler / Appel en cours / Appel entrant Accepter-Refuser / En appel Raccrocher), même garde que la messagerie (`assigned_artisan_id`).
  - **Vérifié bout-en-bout en navigateur** (2 onglets isolés, `navigator.mediaDevices.getUserMedia` stubbé avec une piste audio synthétique car `http://<ip>` n'est pas un secure context — limitation de l'environnement de test, pas un problème en prod où Capacitor sert l'app via un scheme local sécurisé) : offer→ringing→accept→answer→in-call confirmé des deux côtés, puis hangup→idle confirmé des deux côtés, logs d'état ajoutés temporairement puis retirés pour tracer la séquence exacte.
  - Permissions Android ajoutées (`AndroidManifest.xml`) : `RECORD_AUDIO`, `MODIFY_AUDIO_SETTINGS`. Pas de code natif custom nécessaire — `BridgeActivity` de Capacitor gère déjà automatiquement la demande de permission runtime pour `getUserMedia` dès que le manifest déclare `RECORD_AUDIO`.
- [x] `vue-tsc --noEmit` 0 erreur, `npm run build` réussit, `php artisan test` **25/25 vert**.
- [x] APK rebuild (`npx cap sync android` + `build_debug.bat` → BUILD SUCCESSFUL) et réinstallé sur le device réel (`adb install -r`) — lancé, **aucun crash** (logcat vérifié, pas de FATAL/AndroidRuntime). Capture d'écran interrompue par une déconnexion ADB (USB flaky, connu) après le check logcat — pas eu le temps de retester le flux complet appel vocal réellement sur le device avant la fin de session (seul le *build + lancement sans crash* est confirmé sur device ; la messagerie temps réel et la signalisation d'appel sont confirmées en navigateur uniquement).
- [x] **Fausse alerte "Accepter/Refuser retourne erreur serveur"** (signalé par l'utilisateur juste après le push) : pas un bug — j'avais arrêté `php artisan serve`/Reverb "pour un handoff propre" juste après le push, pendant que l'utilisateur avait encore la page ouverte et testait. Confirmé par l'historique console du navigateur (`ERR_CONNECTION_REFUSED` sur `/assignment/accept` et `/assignment/decline` exactement à ce moment) + retest direct une fois le backend relancé : ça fonctionne. **Leçon retenue : ne plus jamais arrêter les serveurs dev en fin de session si l'utilisateur est susceptible d'avoir la page encore ouverte.**
- [x] **Refonte UI messagerie/appel sur `MissionDetailView.vue`** : la bannière "Appeler" était une carte blanche quasi vide pleine largeur (semblait cassée) et le chat n'avait aucun conteneur (quelques messages poussaient tout le titre de la page hors écran). Fusionné en une seule carte "Messages" avec une icône téléphone circulaire compacte à côté du titre (visible seulement à l'état idle) ; une fois un appel en cours, une bannière avec les bons contrôles (Annuler / Accepter+Refuser / Raccrocher) apparaît dans cette même carte. Le chat scrolle maintenant dans une zone bornée (max 320px, auto-scroll vers le bas), état vide ("Aucun message pour l'instant.") ajouté, bulles "theirs" distinguées par un fond teinté au lieu d'un blanc-sur-blanc. Vérifié : `vue-tsc` 0 erreur, build OK, 25/25 tests, flux d'appel retesté dans ce nouveau layout (idle→calling→annuler), APK rebuild + réinstallé sans crash.
- [x] **Synchronisation live du compteur/statut de mission + notification sonore** (demande explicite utilisateur) : clarifié au passage que **seul le particulier peut arrêter le compteur** (`MissionService::end()`, `assertOwner`) — l'artisan le démarre mais ne peut pas le stopper, choix volontaire (le client valide la fin + le montant). Nouvel event `App\Modules\Marketplace\Events\MissionUpdated` (même pattern que `MessageSent`, `PrivateChannel('mission.{id}')`, `broadcastAs: 'mission.updated'`, payload = mission fraîche avec relations). Diffusé (`broadcast(...)->toOthers()`) après chaque mutation de mission dans `MissionAssignmentService` (accept/decline/start/submitAmount), `MissionService` (cancel/end/confirmAmount) et `QuoteService::accept`. Côté mobile : `missionsStore.setCurrent()` + listener `.mission.updated` dans `MissionDetailView.vue` qui met à jour l'état local SANS refetch, affiche un toast avec un message contextuel selon la transition (ex. "Le particulier a arrêté le compteur.") et joue un petit son de notification synthétisé en Web Audio (`src/core/helpers/notifySound.ts`, deux tons, pas de fichier audio à livrer). **Vérifié bout-en-bout en navigateur** : artisan avec le compteur affiché en live (`00:19:35`...), `end` déclenché côté particulier via un appel API direct (sans toucher l'onglet artisan) → l'écran artisan bascule instantanément de "En cours" à "Terminée" avec le montant final et le bouton d'avis, **sans aucun refresh manuel**. `php artisan test` 25/25 après ces changements.
- ⚠️ **Environnement dev** : plusieurs process `npm run dev`/vite zombie accumulés pendant la session (lancés en arrière-plan plusieurs fois) — tous tués et un seul process propre relancé sur le port 5190 (`--host 0.0.0.0`, nécessaire pour que WSL atteigne le serveur Windows : la redirection localhost de WSL2 ne fonctionne pas de manière fiable sur cette machine, il faut bind sur `0.0.0.0` et accéder via l'IP `vEthernet (WSL)` — `172.22.16.1` ici, visible via `ipconfig` côté Windows). À retenir pour la prochaine session de test navigateur.
- ⚠️ **`php artisan serve` est très lent dans cet environnement** (WSL + disque Windows monté en 9p) : chaque requête peut prendre 2-10s même à froid sans aucune charge concurrente, car le serveur de dev PHP intégré reboote tout le framework à chaque requête (pas de FPM/opcache partagé) et chaque accès fichier passe par le montage 9p. Ce n'est pas une régression de cette session — c'est une caractéristique connue de l'environnement, qui s'aggrave avec plusieurs onglets/requêtes concurrentes (le serveur est mono-thread). À anticiper lors des prochains tests manuels : espacer les requêtes, éviter trop d'onglets simultanés.
- [ ] **Pas encore fait** : test réel du flux d'appel vocal sur le device Android physique (micro réel, permission runtime réelle, qualité audio) — seule la signalisation a été vérifiée (navigateur, micro simulé). À faire au prochain device test.
- [ ] **TURN server** : toujours pas en place (STUN seul) — rappel du risque déjà noté par l'utilisateur : peut échouer sur réseaux mobiles réels avec NAT symétrique.
- [ ] **Toujours pas commité** — tout ce qui précède (y compris l'upgrade Laravel 9→12 de la session du 16) est dans l'arbre de travail. Prêt à committer sur demande explicite de l'utilisateur (critère de la session précédente — Reverb fonctionnel + messagerie bout-en-bout — est maintenant rempli).

## ⚠️ EN COURS (historique, voir section ci-dessus pour l'état à jour) — session 2026-11-16, suite

**Demande utilisateur** : messagerie temps réel (remplacer le polling par du push) + appel vocal in-app particulier↔artisan (WebRTC). Décisions prises avec l'utilisateur (AskUserQuestion) :
- Temps réel : **Laravel Reverb** (pas socket.io séparé, pas laravel-websockets — abandonné/7 failles de sécurité connues).
- Reverb exige PHP ^8.2 + Laravel ^10.47|^11|^12 → le projet était en PHP 8.1 / Laravel 9. Utilisateur a choisi explicitement : **upgrade complet** plutôt que rester en polling ou utiliser Soketi (Node séparé).
- Appel : **voix uniquement** (pas vidéo), signalisation WebRTC prévue via le même canal privé `mission.{id}` (whisper/client events Echo — pas de nouvel endpoint backend nécessaire). **STUN public uniquement pour l'instant, pas de serveur TURN** — fonctionnera en test (même réseau/WiFi) mais pourra échouer sur certains réseaux mobiles réels avec NAT symétrique. À signaler clairement à l'utilisateur si des appels échouent en usage réel — ce sera le prochain point à traiter (TURN self-hosted type coturn, ou service managé).

### Fait jusqu'ici
- [x] PHP 8.2 installé système (PPA `ondrej/php`), `update-alternatives` bascule `php` par défaut sur 8.2. PHP 8.1 toujours présent en parallèle (`php8.1`).
- [x] **Upgrade Laravel 9.52 → 12.72** (`composer require laravel/framework:^12.10 laravel/sanctum:^4.0 tymon/jwt-auth:^2.3 nunomaduro/collision:^8.6 spatie/laravel-ignition:^2.0 phpunit/phpunit:^11.0 artem-schander/l5-modular:^2.1 --with-all-dependencies`) — **zéro changement de code applicatif nécessaire**, les 25 tests existants passent tels quels. Visé Laravel 12 plutôt que 11 : 11 aurait plusieurs CVE non patchées (11.x n'a plus de backports de sécurité), 12.72 est clean (`composer audit` → aucune faille).
- [x] `phpunit.xml` migré au nouveau schéma (`--migrate-configuration`), + `BROADCAST_DRIVER=log` ajouté dans la config de test pour ne pas taper un vrai serveur Reverb pendant `php artisan test`.
- [x] `composer require laravel/reverb` (v1.13, nécessite PHP 8.2 ✓).
- [x] `config/broadcasting.php` : connexion `reverb` ajoutée (bloc standard Laravel).
- [x] `config/reverb.php` publié (`vendor:publish --tag=reverb-config`).
- [x] `.env` ET `.env.example` : `BROADCAST_DRIVER=reverb` + `REVERB_APP_ID/KEY/SECRET=sosmaison*`, `REVERB_HOST=127.0.0.1`, `REVERB_PORT=8080`, `REVERB_SCHEME=http` (pas de TLS en dev, cohérent avec `APP_URL` et le `network_security_config.xml` Android existant), `REVERB_SERVER_HOST=0.0.0.0`, `REVERB_SERVER_PORT=8080`.
- [x] `App\Providers\BroadcastServiceProvider` décommenté dans `config/app.php` (fait automatiquement par l'installeur de Reverb) + modifié pour utiliser `auth:api` (JWT) au lieu du guard web par défaut, et préfixe `api/v1` → endpoint final `POST /api/v1/broadcasting/auth`.
- [x] `routes/channels.php` réécrit : canal privé `mission.{missionId}`, autorisé si `user->id` ∈ `$mission->participantIds()` (même règle que les endpoints REST de messagerie existants).
- [x] Nouvel événement `App\Modules\Marketplace\Events\MessageSent` (implémente `ShouldBroadcast`, canal `PrivateChannel('mission.{id}')`, nom d'event `message.sent`, payload `{message: ...}` avec sender/receiver chargés).
- [x] `MessageService::send()` appelle désormal `broadcast(new MessageSent($message))->toOthers()` après la création du message (en plus de la réponse REST existante, qui reste inchangée — le REST POST reste la source de vérité, le broadcast n'est qu'une notification push aux autres clients connectés).
- [x] `php artisan test` → 25/25 vert après TOUS les changements ci-dessus.

### Pas encore fait / à reprendre demain
- [ ] **Reverb ne démarre pas encore proprement** : `php artisan reverb:start` en arrière-plan n'a pas répondu sur `127.0.0.1:8080` lors du dernier test (curl → `000`, pas de connexion). Pas encore diagnostiqué pourquoi — à investiguer en premier (vérifier le log réel de démarrage, port déjà pris, erreur de config, etc.) avant de continuer.
- [ ] Frontend mobile : installer `laravel-echo` + `pusher-js` (Reverb parle le protocole Pusher), configurer un client Echo pointant sur `ws://127.0.0.1:8080` (ou via `adb reverse` sur device réel, comme pour l'API), brancher le header `Authorization: Bearer <jwt>` sur la requête d'auth du canal (`/api/v1/broadcasting/auth`), écouter `message.sent` sur `private-mission.{id}` dans `MissionDetailView.vue` pour ajouter les messages entrants en temps réel (actuellement la vue ne récupère les messages qu'au chargement + après un envoi — pas de réception poussée).
- [ ] **Appel vocal WebRTC** : rien de commencé. Prévu : bouton "Appeler" sur `MissionDetailView.vue` (visible si `mission.assigned_artisan_id` est défini, comme la messagerie) → getUserMedia (micro) → RTCPeerConnection avec STUN public (`stun:stun.l.google.com:19302`) → signalisation (offer/answer/ICE candidates) via **whisper (client events) sur le canal Echo existant `private-mission.{id}`**, pas de nouvel endpoint backend. UI d'appel entrant/en cours à créer (pas de design fait). Permission microphone à ajouter côté Capacitor/Android (`android.permission.RECORD_AUDIO` dans le manifest).
- [ ] Rebuild APK + test sur device réel une fois le frontend + l'appel vocal en place.
- [ ] **Rien n'est commité** — tout ce qui précède (upgrade Laravel inclus) est dans l'arbre de travail non indexé. Ne pas committer avant d'avoir confirmé Reverb fonctionnel + au moins la messagerie temps réel bout-en-bout (l'appel vocal peut être un commit séparé après).
- [ ] Process `php artisan serve` arrêté manuellement en fin de session (pid 2307) — à relancer à la reprise (`php artisan serve --port=8787`, PHP 8.2 maintenant par défaut).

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
