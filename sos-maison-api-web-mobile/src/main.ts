import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import pinia from './stores';
import ApiService from '@/core/services/ApiService';
import { jwtServiceReady } from '@/core/services/JwtService';
import { connectEcho } from '@/core/services/EchoService';
import { useAuthStore } from '@/stores/auth';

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

ApiService.init();

jwtServiceReady.then(() => {
  const app = createApp(App).use(IonicVue).use(pinia).use(router);

  if (useAuthStore().isAuthenticated) {
    connectEcho();
  }

  router.isReady().finally(() => {
    app.mount('#app');
  });
});
