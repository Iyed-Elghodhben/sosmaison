<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-title>Mon profil</ion-title>
        <ion-buttons slot="end">
          <ion-button @click="logout">
            <ion-icon slot="icon-only" :icon="logOutOutline" />
          </ion-button>
        </ion-buttons>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <div class="profile-summary">
        <div class="profile-avatar"><ion-icon :icon="personCircleOutline" /></div>
        <div class="profile-summary-body">
          <h1>{{ auth.user?.name }}</h1>
          <p>{{ auth.user?.email }}</p>
        </div>
      </div>

      <button type="button" class="role-switch-pill" :disabled="switching" @click="confirmSwitchRole">
        <ion-icon :icon="buildOutline" />
        Passer en mode artisan
        <ion-icon class="role-switch-pill-chevron" :icon="swapHorizontalOutline" />
      </button>

      <form v-if="profile" class="card" @submit.prevent="save">
        <ion-item lines="full">
          <ion-label position="stacked">Nom de l'entreprise (optionnel)</ion-label>
          <ion-input v-model="profile.company_name" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">Téléphone</ion-label>
          <ion-input v-model="profile.phone" />
        </ion-item>
        <ion-item lines="none">
          <ion-label position="stacked">Adresse</ion-label>
          <ion-input v-model="profile.address" />
        </ion-item>
        <ion-button expand="block" class="ion-margin-top" type="submit" :disabled="loading">
          Enregistrer
        </ion-button>
      </form>
    </ion-content>
    <BottomTabBar />
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import {
  IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonContent,
  IonItem, IonLabel, IonInput, IonButton, IonIcon, alertController,
} from '@ionic/vue';
import { logOutOutline, personCircleOutline, buildOutline, swapHorizontalOutline } from 'ionicons/icons';
import * as profileApi from '@/core/apis/profile.apis';
import type { ParticulierProfile } from '@/core/apis/profile.apis';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import BottomTabBar from '@/components/BottomTabBar.vue';

const profile = ref<ParticulierProfile | null>(null);
const loading = ref(false);
const switching = ref(false);
const auth = useAuthStore();
const toast = useToastStore();
const router = useRouter();

onMounted(async () => {
  const { data } = await profileApi.getParticulierProfile();
  profile.value = data.data!;
});

async function save() {
  loading.value = true;
  try {
    const { data } = await profileApi.updateParticulierProfile(profile.value!);
    profile.value = data.data!;
    toast.show('Profil mis à jour.');
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    loading.value = false;
  }
}

async function confirmSwitchRole() {
  const alert = await alertController.create({
    header: 'Devenir artisan',
    message: 'Vous pourrez repasser en mode particulier à tout moment depuis votre profil.',
    buttons: [
      { text: 'Annuler', role: 'cancel' },
      { text: 'Confirmer', handler: switchRole },
    ],
  });
  await alert.present();
}

async function switchRole() {
  switching.value = true;
  try {
    await auth.switchRole();
    toast.show('Vous êtes maintenant en mode artisan.');
    router.replace('/missions/browse');
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    switching.value = false;
  }
}

async function logout() {
  await auth.logout();
  router.push('/login');
}
</script>

<style scoped>
.profile-summary {
  display: flex;
  align-items: center;
  gap: var(--app-space-md);
  padding: var(--app-space-sm) var(--app-space-xs) var(--app-space-lg);
}

.profile-avatar {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: rgba(14, 159, 110, 0.12);
  display: flex;
  align-items: center;
  justify-content: center;
  flex: none;
}

.profile-avatar ion-icon {
  font-size: 34px;
  color: var(--ion-color-primary);
}

.profile-summary-body h1 {
  font-size: 17px;
  font-weight: 700;
  margin: 0 0 2px;
  color: var(--app-ink);
}

.profile-summary-body p {
  font-size: 13px;
  color: var(--app-ink-soft);
  margin: 0;
}

.role-switch-pill {
  display: flex;
  align-items: center;
  gap: var(--app-space-sm);
  width: 100%;
  background: var(--status-assigned-bg);
  color: var(--status-assigned-fg);
  border: none;
  border-radius: 999px;
  padding: 11px var(--app-space-md);
  margin-bottom: var(--app-space-md);
  font: inherit;
  font-size: 13.5px;
  font-weight: 700;
}

.role-switch-pill ion-icon:first-child {
  font-size: 18px;
  flex: none;
}

.role-switch-pill-chevron {
  margin-left: auto;
  font-size: 16px;
  opacity: 0.7;
}

.card {
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md) var(--app-space-md) var(--app-space-lg);
}
</style>
