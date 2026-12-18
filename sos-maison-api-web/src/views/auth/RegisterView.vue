<template>
  <ion-page>
    <ion-header class="ion-no-border">
      <ion-toolbar>
        <ion-buttons slot="start"><ion-back-button default-href="/login" text="" /></ion-buttons>
      </ion-toolbar>
    </ion-header>
    <ion-content class="auth-content">
      <AuthLayout>
        <div class="auth-wrap">
          <div class="intro">
            <h1>{{ t('auth.registerTitle') }}</h1>
            <p>{{ t('auth.registerTagline') }}</p>
          </div>

          <div class="role-picker">
            <button
              type="button"
              class="role-card"
              :class="{ 'role-card--active': role === 'particulier' }"
              @click="role = 'particulier'"
            >
              <ion-icon :icon="personOutline" />
              <span class="role-title">{{ t('auth.roleParticulier') }}</span>
              <span class="role-sub">{{ t('auth.roleParticulierSub') }}</span>
            </button>
            <button
              type="button"
              class="role-card role-card--artisan"
              :class="{ 'role-card--active': role === 'artisan' }"
              @click="role = 'artisan'"
            >
              <ion-icon :icon="hammerOutline" />
              <span class="role-title">{{ t('auth.roleArtisan') }}</span>
              <span class="role-sub">{{ t('auth.roleArtisanSub') }}</span>
            </button>
          </div>

          <form class="card" @submit.prevent="submit">
            <AuthField v-model="name" :label="t('auth.name')" :icon="personCircleOutline" autocomplete="name" :placeholder="t('auth.namePlaceholder')" required />
            <AuthField v-model="phone" :label="t('auth.phone')" :icon="callOutline" type="tel" autocomplete="tel" :placeholder="t('auth.phoneOptional')" />
            <AuthField v-model="email" :label="t('auth.email')" :icon="mailOutline" type="email" autocomplete="email" :placeholder="t('auth.emailPlaceholder')" required />
            <AuthField v-model="password" :label="t('auth.password')" :icon="lockClosedOutline" type="password" autocomplete="new-password" :placeholder="t('auth.passwordRegisterPlaceholder')" required />

            <ion-button expand="block" class="submit-button" type="submit" :disabled="loading">
              <ion-spinner v-if="loading" name="crescent" />
              <span v-else>{{ t('auth.createAccountSubmit') }}</span>
            </ion-button>
          </form>

          <p class="switch-line">
            {{ t('auth.haveAccount') }}
            <router-link to="/login">{{ t('auth.login') }}</router-link>
          </p>
        </div>
      </AuthLayout>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useI18n } from 'vue-i18n';
import {
  IonPage, IonHeader, IonToolbar, IonButtons, IonBackButton, IonContent,
  IonButton, IonIcon, IonSpinner,
} from '@ionic/vue';
import {
  personOutline, hammerOutline, personCircleOutline, callOutline, mailOutline, lockClosedOutline,
} from 'ionicons/icons';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import AuthField from '@/components/AuthField.vue';
import AuthLayout from '@/components/AuthLayout.vue';

const { t } = useI18n();
const route = useRoute();
// Landing-page CTAs pass ?role=... so a visitor who already chose "I'm a
// customer"/"I'm a pro" doesn't have to pick again on this form.
const role = ref<'particulier' | 'artisan'>(route.query.role === 'artisan' ? 'artisan' : 'particulier');
const name = ref('');
const phone = ref('');
const email = ref('');
const password = ref('');
const loading = ref(false);
const auth = useAuthStore();
const toast = useToastStore();
const router = useRouter();

async function submit() {
  loading.value = true;
  try {
    await auth.register({ name: name.value, email: email.value, password: password.value, role: role.value, phone: phone.value });
    router.push(auth.isArtisan ? '/missions/browse' : '/missions/post');
  } catch (e) {
    toast.show(errorMessage(e, t('auth.createFailed')), 'danger');
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
/* Same as LoginView.vue: AuthLayout owns the full-bleed two-column split
   (brand panel + form), this just caps the form column's own width. */
ion-content.auth-content::part(scroll) {
  max-width: none;
}

.auth-wrap {
  max-width: 440px;
  width: 100%;
  margin: 0 auto;
}

.intro {
  padding: 0 0 var(--app-space-md);
}

.intro h1 {
  font-size: 21px;
  font-weight: 700;
  letter-spacing: -0.01em;
  margin: 0 0 4px;
  color: var(--app-ink);
}

.intro p {
  font-size: 13.5px;
  color: var(--app-ink-soft);
  margin: 0;
}

.role-picker {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: var(--app-space-sm);
  margin-bottom: var(--app-space-md);
}

.role-card {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 2px;
  background: var(--app-surface);
  border: 1.5px solid var(--app-line);
  border-radius: var(--app-radius-md);
  padding: var(--app-space-sm) var(--app-space-md) var(--app-space-md);
  text-align: left;
  color: var(--app-ink-soft);
  transition: border-color 0.15s ease, background 0.15s ease;
}

.role-card ion-icon {
  font-size: 22px;
  margin-bottom: var(--app-space-xs);
  color: var(--app-ink-soft);
}

.role-title {
  font-size: 14.5px;
  font-weight: 700;
  color: var(--app-ink);
}

.role-sub {
  font-size: 11.5px;
}

.role-card--active {
  border-color: var(--ion-color-primary);
  background: var(--category-jardinage-bg);
}

.role-card--active ion-icon,
.role-card--active .role-sub {
  color: var(--ion-color-primary-shade);
}

.role-card--artisan.role-card--active {
  border-color: var(--ion-color-secondary);
  background: var(--status-assigned-bg);
}

.role-card--artisan.role-card--active ion-icon,
.role-card--artisan.role-card--active .role-sub {
  color: var(--ion-color-secondary-shade);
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
