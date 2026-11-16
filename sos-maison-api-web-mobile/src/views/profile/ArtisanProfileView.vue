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
      <div v-if="profile" class="profile-summary">
        <div class="profile-avatar"><ion-icon :icon="personCircleOutline" /></div>
        <div class="profile-summary-body">
          <h1>{{ profile.company_name || auth.user?.name }}</h1>
          <div class="profile-rating">
            <ion-icon :icon="star" />
            <span>{{ profile.rating_avg || 0 }}</span>
            <span class="profile-rating-count">({{ profile.rating_count }} avis)</span>
          </div>
        </div>
        <span class="availability-chip" :class="`availability-chip--${profile.availability_status}`">
          {{ AVAILABILITY_LABELS[profile.availability_status] }}
        </span>
      </div>

      <div class="quick-actions">
        <router-link to="/profile/artisan/categories" class="quick-action-pill">
          <ion-icon :icon="pricetagOutline" />
          Mes domaines d'activité
        </router-link>
        <button type="button" class="quick-action-pill quick-action-pill--switch" :disabled="switching" @click="confirmSwitchRole">
          <ion-icon :icon="personOutline" />
          Passer en mode particulier
        </button>
      </div>

      <form v-if="profile" class="card" @submit.prevent="save">
        <ion-item lines="full">
          <ion-label position="stacked">Nom de l'entreprise</ion-label>
          <ion-input v-model="profile.company_name" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">Téléphone</ion-label>
          <ion-input v-model="profile.phone" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">Adresse</ion-label>
          <ion-input v-model="profile.address" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">Site web</ion-label>
          <ion-input v-model="profile.website" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">Page Facebook</ion-label>
          <ion-input v-model="profile.fb_page" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">Taux horaire (DT/h)</ion-label>
          <ion-input v-model.number="profile.hourly_rate" type="number" />
        </ion-item>
        <ion-item lines="full">
          <ion-label>Préférence</ion-label>
          <ion-select v-model="profile.pricing_preference" interface="action-sheet">
            <ion-select-option value="hourly">Horaire</ion-select-option>
            <ion-select-option value="fixed">Forfait</ion-select-option>
            <ion-select-option value="both">Les deux</ion-select-option>
          </ion-select>
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">Rayon d'intervention (km)</ion-label>
          <ion-input v-model.number="profile.intervention_radius_km" type="number" />
        </ion-item>
        <ion-item lines="none">
          <ion-label>Disponibilité</ion-label>
          <ion-select v-model="profile.availability_status" interface="action-sheet">
            <ion-select-option value="available">Disponible</ion-select-option>
            <ion-select-option value="busy">Occupé</ion-select-option>
            <ion-select-option value="offline">Hors ligne</ion-select-option>
          </ion-select>
        </ion-item>

        <ion-button expand="block" fill="outline" class="ion-margin-top" @click="useMyLocation">
          <ion-icon slot="start" :icon="locationOutline" />
          {{ profile.lat ? 'Position mise à jour' : 'Utiliser ma position actuelle' }}
        </ion-button>

        <ion-button expand="block" type="submit" class="ion-margin-top" :disabled="loading">Enregistrer</ion-button>
      </form>
    </ion-content>
    <BottomTabBar />
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import {
  IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonContent,
  IonItem, IonLabel, IonInput, IonButton, IonSelect, IonSelectOption, IonIcon, alertController,
} from '@ionic/vue';
import { logOutOutline, personCircleOutline, star, locationOutline, pricetagOutline, personOutline } from 'ionicons/icons';
import { Geolocation } from '@capacitor/geolocation';
import * as profileApi from '@/core/apis/profile.apis';
import type { ArtisanProfile } from '@/core/apis/profile.apis';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import { useRouter } from 'vue-router';
import BottomTabBar from '@/components/BottomTabBar.vue';

const AVAILABILITY_LABELS: Record<string, string> = {
  available: 'Disponible',
  busy: 'Occupé',
  offline: 'Hors ligne',
};

const profile = ref<ArtisanProfile | null>(null);
const loading = ref(false);
const switching = ref(false);
const auth = useAuthStore();
const toast = useToastStore();
const router = useRouter();

onMounted(async () => {
  const { data } = await profileApi.getArtisanProfile();
  profile.value = data.data!;
});

async function useMyLocation() {
  try {
    const position = await Geolocation.getCurrentPosition();
    profile.value!.lat = position.coords.latitude;
    profile.value!.lng = position.coords.longitude;
  } catch {
    toast.show('Impossible de récupérer la position.', 'danger');
  }
}

async function save() {
  loading.value = true;
  try {
    const { data } = await profileApi.updateArtisanProfile(profile.value!);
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
    header: 'Devenir particulier',
    message: 'Vous pourrez repasser en mode artisan à tout moment depuis votre profil.',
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
    toast.show('Vous êtes maintenant en mode particulier.');
    router.replace('/missions/post');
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

.profile-summary-body {
  flex: 1;
  min-width: 0;
}

.profile-summary-body h1 {
  font-size: 17px;
  font-weight: 700;
  margin: 0 0 2px;
  color: var(--app-ink);
}

.profile-rating {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 13px;
  font-weight: 600;
  color: var(--app-ink);
}

.profile-rating ion-icon {
  color: var(--ion-color-secondary);
  font-size: 15px;
}

.profile-rating-count {
  color: var(--app-ink-soft);
  font-weight: 400;
}

.availability-chip {
  font-size: 11.5px;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 999px;
  white-space: nowrap;
}

.availability-chip--available { background: var(--status-completed-bg); color: var(--status-completed-fg); }
.availability-chip--busy { background: var(--status-assigned-bg); color: var(--status-assigned-fg); }
.availability-chip--offline { background: var(--status-reviewed-bg); color: var(--status-reviewed-fg); }

.quick-actions {
  display: flex;
  flex-direction: column;
  gap: var(--app-space-sm);
  margin-bottom: var(--app-space-md);
}

.quick-action-pill {
  display: flex;
  align-items: center;
  gap: var(--app-space-sm);
  width: 100%;
  background: var(--app-surface);
  color: var(--ion-color-primary);
  border: 1px solid var(--app-line);
  border-radius: 999px;
  padding: 11px var(--app-space-md);
  font: inherit;
  font-size: 13.5px;
  font-weight: 700;
  text-decoration: none;
}

.quick-action-pill ion-icon {
  font-size: 18px;
  flex: none;
}

.quick-action-pill--switch {
  background: var(--status-assigned-bg);
  color: var(--status-assigned-fg);
  border: none;
}

.card {
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md) var(--app-space-md) var(--app-space-lg);
  margin-bottom: var(--app-space-md);
}
</style>
