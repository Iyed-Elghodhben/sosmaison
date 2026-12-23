import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import pinia from './stores';
import ApiService from '@/core/services/ApiService';
import JwtService, { jwtServiceReady } from '@/core/services/JwtService';
import { localeServiceReady } from '@/core/services/LocaleService';
import { connectEcho } from '@/core/services/EchoService';
import { syncActiveCallSessions } from '@/core/services/CallManager';
import { listenForUserAlerts } from '@/core/services/UserAlerts';
import { useAuthStore } from '@/stores/auth';
import { useLocaleStore } from '@/stores/localeStore';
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

import './theme/variables.css';
import './theme/web-overrides.css';

ApiService.init();

Promise.all([jwtServiceReady, localeServiceReady]).then(async () => {
  const app = createApp(App).use(IonicVue).use(pinia).use(i18n);

  useLocaleStore().init();

  // No pinia-plugin-persistedstate here (web-only, no native storage
  // concerns) — rehydrate the auth store from the stored JWT instead, which
  // also self-corrects if the token has gone stale server-side. This MUST
  // resolve before `.use(router)` below: installing the router kicks off
  // its initial navigation (and the beforeEach auth guard) immediately,
  // racing ahead of an unawaited rehydration and bouncing a logged-in user
  // to /login on every hard reload.
  if (JwtService.getToken()) {
    try {
      await useAuthStore().fetchMe();
      connectEcho();
      listenForUserAlerts();
      const role = useAuthStore().user?.role;
      if (role) syncActiveCallSessions();
    } catch {
      await useAuthStore().purgeAuth();
    }
  }

  app.use(router);

  router.isReady().finally(() => {
    app.mount('#app');
  });
});
