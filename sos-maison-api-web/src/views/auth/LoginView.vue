<template>
  <ion-page>
    <ion-content class="auth-content" :fullscreen="true">
      <AuthLayout>
        <div class="auth-wrap">
          <div class="hero">
            <div class="hero-glow" />
            <div class="brand-mark"><ion-icon :icon="hammerOutline" /></div>
            <h1>SOSMaison</h1>
            <p>{{ t('auth.tagline') }}</p>
          </div>

          <form class="card" @submit.prevent="submit">
            <AuthField
              v-model="email"
              :label="t('auth.email')"
              :icon="mailOutline"
              type="email"
              autocomplete="email"
              :placeholder="t('auth.emailPlaceholder')"
              required
            />
            <AuthField
              v-model="password"
              :label="t('auth.password')"
              :icon="lockClosedOutline"
              type="password"
              autocomplete="current-password"
              placeholder="••••••••"
              required
            />

            <ion-button expand="block" class="submit-button" type="submit" :disabled="loading">
              <ion-spinner v-if="loading" name="crescent" />
              <span v-else>{{ t('auth.login') }}</span>
            </ion-button>
          </form>

          <p class="switch-line">
            {{ t('auth.noAccount') }}
            <router-link to="/register">{{ t('auth.createAccount') }}</router-link>
          </p>
        </div>
      </AuthLayout>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { IonPage, IonContent, IonButton, IonIcon, IonSpinner } from '@ionic/vue';
import { hammerOutline, mailOutline, lockClosedOutline } from 'ionicons/icons';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import AuthField from '@/components/AuthField.vue';
import AuthLayout from '@/components/AuthLayout.vue';

const { t } = useI18n();
const email = ref('');
const password = ref('');
const loading = ref(false);
const auth = useAuthStore();
const toast = useToastStore();
const router = useRouter();

async function submit() {
  loading.value = true;
  try {
    await auth.login(email.value, password.value);
    router.push(auth.isArtisan ? '/missions/browse' : '/missions/post');
  } catch (e) {
    toast.show(errorMessage(e, t('auth.invalidCredentials')), 'danger');
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
/* This is a centered auth card, not an app screen — the 1100px app-shell
   width (web-overrides.css) is the right cap for forms/lists elsewhere.
   AuthLayout now owns the full-bleed two-column split; this page's own
   max-width just governs the form column within AuthLayout's right side. */
ion-content.auth-content::part(scroll) {
  max-width: none;
}

.auth-wrap {
  max-width: 400px;
  width: 100%;
  margin: 0 auto;
}

/* AuthLayout's side panel already carries the brand mark/name/tagline
   above 860px — this inline hero only needs to show when that panel is
   hidden, otherwise the branding doubles up. */
.hero {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  padding: 0 0 var(--app-space-lg);
}

@media (min-width: 861px) {
  .hero {
    display: none;
  }
}

.hero-glow {
  position: absolute;
  top: -40px;
  width: 180px;
  height: 180px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(var(--ion-color-primary-rgb), 0.16), transparent 70%);
  z-index: 0;
}

.brand-mark {
  position: relative;
  width: 68px;
  height: 68px;
  border-radius: var(--app-radius-lg);
  background: linear-gradient(155deg, var(--ion-color-primary), var(--ion-color-primary-shade));
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: var(--app-space-md);
  box-shadow: 0 10px 24px -8px rgba(var(--ion-color-primary-rgb), 0.45);
}

.brand-mark ion-icon {
  font-size: 32px;
  color: #ffffff;
}

.hero h1 {
  position: relative;
  font-size: 23px;
  font-weight: 700;
  letter-spacing: -0.01em;
  margin: 0 0 4px;
  color: var(--app-ink);
}

.hero p {
  position: relative;
  font-size: 13.5px;
  color: var(--app-ink-soft);
  margin: 0;
  max-width: 28ch;
}

.card {
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-lg) var(--app-space-md) var(--app-space-md);
}

.submit-button {
  margin-top: var(--app-space-sm);
  --border-radius: var(--app-radius-md);
  height: 48px;
  font-weight: 600;
}

.switch-line {
  text-align: center;
  font-size: 13.5px;
  color: var(--app-ink-soft);
  margin-top: var(--app-space-lg);
}

.switch-line a {
  color: var(--ion-color-primary);
  font-weight: 600;
  text-decoration: none;
}
</style>
