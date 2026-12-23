import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import pinia from './stores';
import ApiService from '@/core/services/ApiService';
import { jwtServiceReady } from '@/core/services/JwtService';
import { localeServiceReady } from '@/core/services/LocaleService';
import { connectEcho } from '@/core/services/EchoService';
import {
  syncActiveCallSessions,
  ensureNotificationPermission,
  ensureBatteryOptimizationExemption,
  ensureCallSession,
} from '@/core/services/CallManager';
import { useAuthStore } from '@/stores/auth';
import { useLocaleStore } from '@/stores/localeStore';
import { listenForUserAlerts } from '@/core/services/UserAlerts';
import IncomingCall from '@/core/services/IncomingCallPlugin';
import i18n from '@/core/plugins/i18n';

import { IonicVue } from '@ionic/vue';

import '@ionic/vue/css/core.css';
import '@ionic/vue/css/normalize.css';
import '@ionic/vue/css/structure.css';
import '@ionic/vue/css/typography.css';
import '@ionic/vue/css/padding.css';
import '@ionic/vue/css/float-elements.css';
import '@ionic/vue/css/text-alignment.css';
import '@ionic/vue/css/text-transformation.css';
import '@ionic/vue/css/flex-utils.css';
import '@ionic/vue/css/display.css';

// Self-hosted (no CDN dependency, works offline in the packaged app).
// Lora: headings/titles — a warm, documented feel instead of another
// grotesque. IBM Plex Mono: anything numeric (prices, timers, distances,
// ratings) — reads like a measurement annotated on a blueprint.
import '@fontsource/lora/600.css';
import '@fontsource/lora/700.css';
import '@fontsource/ibm-plex-mono/500.css';
import '@fontsource/ibm-plex-mono/600.css';

import './theme/variables.css';

ApiService.init();

Promise.all([jwtServiceReady, localeServiceReady]).then(() => {
  const app = createApp(App).use(IonicVue).use(pinia).use(router).use(i18n);

  useLocaleStore().init();

  const auth = useAuthStore();
  // Resolves once the active-mission call sessions have been synced, so the
  // incomingCallAction listener below never acts on a session map that's
  // still empty — without blocking app mount, which doesn't depend on it.
  let callSessionsSynced: Promise<void> = Promise.resolve();
  if (auth.isAuthenticated) {
    connectEcho();
    listenForUserAlerts();
    if (auth.user) callSessionsSynced = syncActiveCallSessions();
    ensureNotificationPermission();
    ensureBatteryOptimizationExemption();
  }

  IncomingCall.addListener('incomingCallAction', async (payload) => {
    await callSessionsSynced;
    // Fall back to creating the session on the fly if the sync didn't
    // register this mission (e.g. it just became active) — ensureCallSession
    // is idempotent, and acceptCall() on a session with no offer yet now
    // requests a fresh one from the caller instead of silently no-oping.
    const session = ensureCallSession(payload.missionId, payload.artisanId);
    if (payload.accept) {
      session.acceptCall();
      router.push(`/missions/${payload.missionId}`);
    } else {
      session.declineCall();
    }
  });

  router.isReady().finally(() => {
    app.mount('#app');
  });
});
