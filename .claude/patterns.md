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
