# 🧬 PATTERNS TECHNIQUES - SOSMAISON

Patterns établis dans ce repo. Suivre ces conventions avant d'en inventer de nouvelles.
(Héritage : backend ← iberis/biro-web, mobile ← iberis/iberis-hr-mobile, mais simplifiés — voir les écarts notés.)

## 🔙 Backend (sos-maison-api)

### 1. Module Structure (l5-modular v2.1)
```
app/Modules/{Common|Marketplace}/
├── Controllers/API/   # Contrôleurs fins — délèguent aux Services
├── Services/          # Logique métier (méthodes statiques ou injectées)
├── Models/
├── Requests/          # FormRequest par action (PAS de Validator::make inline — écart vs biro-web)
├── Middleware/
└── routes/api.php     # Préfixe api/v1, chargé automatiquement par le module
```

### 2. Enveloppe de réponse + vrais codes HTTP
**Écart assumé vs biro-web** (qui renvoie toujours 200 avec `status.code` interne).
```php
// Succès
return response()->json([
    'status' => 'success',
    'message' => 'Mission created',
    'data' => ['mission' => $mission],
], 201);

// Erreur métier (ex: review gate)
return response()->json([
    'status' => 'error',
    'message' => 'You have pending mandatory reviews',
    'errors' => [],
], 409);
```

### 3. Machine à états Mission
```
HORAIRE :    open → assigned → accepted → in_progress → completed → reviewed
FORFAIT :    open → assigned → accepted → pending_completion → completed → reviewed
DECLINE :    assigned → open (le particulier peut réaccepter un autre devis)
```
- Transitions validées dans les Services; violation → `MissionStateException`
- Horaire : `final_amount` auto-calculé (durée × taux horaire du devis) au `end`
- Forfait : artisan `submit-amount` → particulier `confirm-amount`

### 4. Review Gate (avis obligatoires)
- Middleware `review.gate` (`EnsureNoPendingMandatoryReview`) sur POST missions et POST quotes → 409 tant qu'il reste des missions `completed` non évaluées par l'utilisateur
- `rating_avg` / `rating_count` de l'artisan recalculés à chaque nouvel avis

### 5. Filtrage distance portable (SQLite + MySQL)
```php
// MissionService::distanceKm — Haversine en PHP, PAS en SQL
// Volontaire : doit tourner identique sur SQLite (dev) et MySQL (prod).
// Ne pas réécrire en raw SQL trig.
```

### 6. Middleware rôle
```php
Route::middleware('role:artisan')->group(...)      // EnsureRole
Route::middleware(['role:particulier', 'review.gate'])->group(...)
```

## 📱 Mobile (sos-maison-api-web-mobile)

### 1. ApiService statique typé sur l'enveloppe
```typescript
export interface ApiEnvelope<T = any> {
  status: 'success' | 'error';
  message: string;
  data?: T;
  errors?: Record<string, string[]> | [];
}
// ApiService.get<T>/post<T>/put<T> → AxiosResponse<ApiEnvelope<T>>
// Interceptor request : Authorization: Bearer <token>
// Interceptor response : 401 → JwtService.destroyToken()
```
**Écarts vs iberis-hr-mobile** : pas d'encryption, pas de request dedup, un seul token (pas de dual client-token).

### 2. Fichiers API par domaine
```typescript
// src/core/apis/{domaine}.apis.ts — ex: mission.apis.ts
export const missionApi = {
  async create(payload: CreateMissionPayload) {
    const { data } = await ApiService.post<{ mission: Mission }>('missions', payload);
    return data.data!.mission;
  },
  // ... interfaces TypeScript exportées depuis le même fichier
};
```

### 3. Router guards par meta
```typescript
{ path: '/missions/post', meta: { role: 'particulier' } }  // rôle requis
{ path: '/login', meta: { guest: true } }                   // public
{ path: '/missions/:id', meta: { auth: true } }             // connecté, tout rôle
// beforeEach : guest → pass ; !auth → login ; mauvais rôle → home du rôle ;
// review gate : refresh du reviewGateStore, pending → redirect /reviews/pending
// (routes exemptes : pending-reviews, submit-review)
```

### 4. Erreurs API → toast
```typescript
// src/core/helpers/errorMessage.ts extrait le message de l'enveloppe
// (error.response.data.message ou première entrée de errors), fallback générique.
// Les vues catch → toastStore.
```

### 5. Gestion d'état
- `auth` : user + token, `isArtisan`/`isParticulier` computed
- `reviewGateStore` : `hasPending`, rafraîchi par le router guard
- Stores de données (`missionsStore`, `quotesStore`) : cache simple par liste, refresh explicite

## 🔧 Conventions de nommage
- **Backend** : Contrôleurs `{Entity}Controller`, Services `{Entity}Service`, Requests `{Action}{Entity}Request`
- **Mobile** : vues `{Feature}View.vue` (PascalCase), apis `{domaine}.apis.ts` (camelCase), stores `{domaine}Store.ts`
- **Routes mobile** : kebab-case names (`post-mission`, `my-quotes`)

## 🔌 Reverb/Echo sur device réel (Capacitor) — gotcha + méthode de debug

**Gotcha** : `pusher-js` force `wss://` dès que `location.protocol === 'https:'`, AVANT de regarder notre `forceTLS`. Capacitor sert toujours l'app en `https://localhost` (requis pour `getUserMedia`/Geolocation) → le téléphone essaiera **toujours** `wss://`, jamais `ws://`, quelle que soit la config. Donc Reverb doit être TLS (même en dev) dès qu'un device Capacitor réel doit s'y connecter — un Reverb en `ws://` clair ne marchera qu'avec un navigateur de dev servi en `http://`.
→ Solution : cert auto-signé + `REVERB_TLS_CERT/KEY`, bundlé en resource Android et déclaré en `<trust-anchors>` dans `network_security_config.xml` (confiance automatique, zéro manip device). Le serveur `vite` de dev doit alors AUSSI passer en HTTPS (même cert) pour continuer à parler au Reverb maintenant TLS-only.

**Méthode pour voir les vrais logs réseau/console d'un WebView Capacitor sur device réel** (logcat ne les montre pas de façon fiable) :
```bash
adb shell cat /proc/net/unix | grep devtools   # trouve webview_devtools_remote_<pid>
adb forward tcp:9333 localabstract:webview_devtools_remote_<pid>
# puis côté Windows (pas WSL) :
curl http://127.0.0.1:9333/json   # → webSocketDebuggerUrl
# se connecter avec un script Node (WebSocket natif, Node 22+), parler CDP brut :
# Network.enable / Page.navigate / Runtime.evaluate / écouter Network.webSocket* et Log.entryAdded
```
Pour piloter un navigateur de TEST qui accepte les certs auto-signés (le Chrome managé par le harness ne peut pas ignorer les erreurs de cert) : lancer un Chrome indépendant `--headless=new --remote-debugging-port=N --ignore-certificate-errors --user-data-dir=<tmp>`, même technique CDP brut par-dessus.

**`adb` n'est pas dans le PATH de WSL** — binaire Windows à appeler explicitement : `cmd.exe /c "C:\Users\<user>\AppData\Local\Android\Sdk\platform-tools\adb.exe ..."` (le trouver via `cmd.exe /c "dir /s /b C:\Users\*adb.exe"` si le chemin exact est inconnu).

**Les ports forwardés par `adb forward`/`adb reverse`, et tout Chrome lancé avec `--remote-debugging-port` côté Windows, ne sont accessibles QUE depuis Windows — `curl`/`fetch` depuis WSL vers `127.0.0.1:PORT` échoue en `ECONNREFUSED` même si tout fonctionne.** Exécuter les scripts Node de pilotage CDP via `cmd.exe /c "node C:\chemin\script.mjs"` (Node Windows, ex. `C:\Program Files\nodejs\node.exe` — à vérifier via `cmd.exe /c "where node"`), jamais le Node de WSL, dès qu'il s'agit de parler à l'un de ces ports.

**Le file-watcher de `vite` (HMR) semble peu fiable sur ce disque monté WSL** : après avoir édité un fichier source pendant qu'un process `vite` dev tourne depuis un moment, aucune ligne de log HMR n'apparaît et le navigateur continue de recevoir l'ancien bundle — silencieusement, sans erreur. Vérifié en monkey-patchant une API globale pour compter les appels : 0 appels alors que le code édité aurait dû en déclencher. Réflexe : après toute édition pendant qu'un vite dev tourne déjà, **tuer et relancer le process** plutôt que de faire confiance au HMR pour un test qui doit être fiable. Même piège pour `npm run build` → vérifier avec un `grep` d'une chaîne de caractères unique du nouveau code dans `dist/assets/*.js` avant de synchroniser vers Android, plutôt que de supposer que le build a pris les changements.

**`adb forward`/les ports forwardés peuvent se mettre à bloquer indéfiniment (pas d'erreur, pas de timeout) en plein milieu d'une session longue** — un `curl`/`fetch` vers le port reste suspendu sans jamais répondre. Vérifier côté Windows avec `tasklist | findstr curl` (ou le process concerné) pour repérer des instances zombies accumulées ; si trouvées, c'est bien l'USB/ADB qui a lâché, pas un bug applicatif. Fix : `taskkill /F /IM curl.exe` puis `adb forward --remove-all` et refaire un forward sur un port différent.

**Avant de conclure qu'un comportement observé sur le téléphone vient de mon propre script, vérifier que l'utilisateur n'est pas en train de manipuler le device en parallèle** — une capture d'écran qui ne correspond à aucune action initiée (ex: l'écran d'accueil Android au lieu de l'app) est le signal à ne pas ignorer.
