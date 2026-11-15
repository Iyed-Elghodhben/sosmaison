<template>
  <ion-page>
    <ion-header class="ion-no-border">
      <ion-toolbar>
        <ion-buttons slot="start"><ion-back-button default-href="/login" text="" /></ion-buttons>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <div class="intro">
        <h1>Créer un compte</h1>
        <p>Rejoignez SOSMaison en tant que particulier ou artisan.</p>
      </div>

      <div class="role-picker">
        <button
          type="button"
          class="role-card"
          :class="{ 'role-card--active': role === 'particulier' }"
          @click="role = 'particulier'"
        >
          <ion-icon :icon="personOutline" />
          <span class="role-title">Particulier</span>
          <span class="role-sub">Je cherche un artisan</span>
        </button>
        <button
          type="button"
          class="role-card role-card--artisan"
          :class="{ 'role-card--active': role === 'artisan' }"
          @click="role = 'artisan'"
        >
          <ion-icon :icon="hammerOutline" />
          <span class="role-title">Artisan</span>
          <span class="role-sub">Je propose mes services</span>
        </button>
      </div>

      <form class="card" @submit.prevent="submit">
        <AuthField v-model="name" label="Nom" :icon="personCircleOutline" autocomplete="name" placeholder="Votre nom" required />
        <AuthField v-model="phone" label="Téléphone" :icon="callOutline" type="tel" autocomplete="tel" placeholder="Optionnel" />
        <AuthField v-model="email" label="Email" :icon="mailOutline" type="email" autocomplete="email" placeholder="vous@exemple.com" required />
        <AuthField v-model="password" label="Mot de passe" :icon="lockClosedOutline" type="password" autocomplete="new-password" placeholder="6 caractères minimum" required />

        <ion-button expand="block" class="submit-button" type="submit" :disabled="loading">
          <ion-spinner v-if="loading" name="crescent" />
          <span v-else>Créer mon compte</span>
        </ion-button>
      </form>

      <p class="switch-line">
        Déjà un compte ?
        <router-link to="/login">Se connecter</router-link>
      </p>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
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

const role = ref<'particulier' | 'artisan'>('particulier');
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
    toast.show(errorMessage(e, "Impossible de créer le compte."), 'danger');
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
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
