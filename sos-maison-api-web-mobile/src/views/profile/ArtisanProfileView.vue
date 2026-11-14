<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-title>Mon profil artisan</ion-title>
        <ion-buttons slot="end">
          <ion-button @click="logout">Déconnexion</ion-button>
        </ion-buttons>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <form @submit.prevent="save" v-if="profile">
        <ion-item>
          <ion-label position="stacked">Nom de l'entreprise</ion-label>
          <ion-input v-model="profile.company_name" />
        </ion-item>
        <ion-item>
          <ion-label position="stacked">Téléphone</ion-label>
          <ion-input v-model="profile.phone" />
        </ion-item>
        <ion-item>
          <ion-label position="stacked">Adresse</ion-label>
          <ion-input v-model="profile.address" />
        </ion-item>
        <ion-item>
          <ion-label position="stacked">Site web</ion-label>
          <ion-input v-model="profile.website" />
        </ion-item>
        <ion-item>
          <ion-label position="stacked">Page Facebook</ion-label>
          <ion-input v-model="profile.fb_page" />
        </ion-item>
        <ion-item>
          <ion-label position="stacked">Taux horaire (DT/h)</ion-label>
          <ion-input v-model.number="profile.hourly_rate" type="number" />
        </ion-item>
        <ion-item>
          <ion-label>Préférence</ion-label>
          <ion-select v-model="profile.pricing_preference">
            <ion-select-option value="hourly">Horaire</ion-select-option>
            <ion-select-option value="fixed">Forfait</ion-select-option>
            <ion-select-option value="both">Les deux</ion-select-option>
          </ion-select>
        </ion-item>
        <ion-item>
          <ion-label position="stacked">Rayon d'intervention (km)</ion-label>
          <ion-input v-model.number="profile.intervention_radius_km" type="number" />
        </ion-item>
        <ion-item>
          <ion-label>Disponibilité</ion-label>
          <ion-select v-model="profile.availability_status">
            <ion-select-option value="available">Disponible</ion-select-option>
            <ion-select-option value="busy">Occupé</ion-select-option>
            <ion-select-option value="offline">Hors ligne</ion-select-option>
          </ion-select>
        </ion-item>

        <ion-button expand="block" class="ion-margin-top" @click="useMyLocation">
          Utiliser ma position actuelle
        </ion-button>
        <p v-if="profile.lat" class="ion-text-center">Position: {{ profile.lat.toFixed(4) }}, {{ profile.lng.toFixed(4) }}</p>

        <ion-button expand="block" type="submit" :disabled="loading">Enregistrer</ion-button>
      </form>

      <ion-button expand="block" fill="outline" router-link="/profile/artisan/categories">
        Gérer mes catégories
      </ion-button>
      <ion-button expand="block" fill="clear" router-link="/missions/browse">
        Voir les missions disponibles
      </ion-button>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import {
  IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonContent,
  IonItem, IonLabel, IonInput, IonButton, IonSelect, IonSelectOption,
} from '@ionic/vue';
import { Geolocation } from '@capacitor/geolocation';
import * as profileApi from '@/core/apis/profile.apis';
import type { ArtisanProfile } from '@/core/apis/profile.apis';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import { useRouter } from 'vue-router';

const profile = ref<ArtisanProfile | null>(null);
const loading = ref(false);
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

async function logout() {
  await auth.logout();
  router.push('/login');
}
</script>
