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
- ❌ Toujours pas commité (ni cette session ni l'upgrade Laravel 9→12 de la session du 16) — prêt à committer sur demande explicite.
