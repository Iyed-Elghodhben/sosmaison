<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-title>Publier une mission</ion-title>
        <ion-buttons slot="end">
          <ion-button router-link="/notifications">Notifications</ion-button>
          <ion-button router-link="/profile/particulier">Profil</ion-button>
        </ion-buttons>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <form @submit.prevent="submit">
        <ion-item>
          <ion-label>Catégorie</ion-label>
          <ion-select v-model="form.service_category_id">
            <ion-select-option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</ion-select-option>
          </ion-select>
        </ion-item>
        <ion-item>
          <ion-label position="stacked">Description de la panne</ion-label>
          <ion-textarea v-model="form.description" required />
        </ion-item>
        <ion-item>
          <ion-label>Type de paiement</ion-label>
          <ion-select v-model="form.pricing_type">
            <ion-select-option value="hourly">Taux horaire</ion-select-option>
            <ion-select-option value="fixed">Forfait</ion-select-option>
          </ion-select>
        </ion-item>
        <ion-item v-if="form.pricing_type === 'hourly'">
          <ion-label position="stacked">Budget (heures)</ion-label>
          <ion-input v-model.number="form.budget_hours" type="number" />
        </ion-item>
        <ion-item v-else>
          <ion-label position="stacked">Budget (montant, DT)</ion-label>
          <ion-input v-model.number="form.budget_amount" type="number" />
        </ion-item>
        <ion-item>
          <ion-label position="stacked">Adresse</ion-label>
          <ion-input v-model="form.address" />
        </ion-item>

        <ion-button expand="block" class="ion-margin-top" @click="useMyLocation">
          Utiliser ma position actuelle
        </ion-button>
        <p v-if="form.lat" class="ion-text-center">Position: {{ form.lat.toFixed(4) }}, {{ form.lng.toFixed(4) }}</p>

        <ion-button expand="block" type="submit" :disabled="loading || !form.lat">
          Publier
        </ion-button>
      </form>

      <ion-button expand="block" fill="clear" router-link="/missions/mine">
        Mes missions
      </ion-button>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import {
  IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonContent,
  IonItem, IonLabel, IonInput, IonTextarea, IonButton, IonSelect, IonSelectOption,
} from '@ionic/vue';
import { Geolocation } from '@capacitor/geolocation';
import * as categoryApi from '@/core/apis/serviceCategory.apis';
import type { ServiceCategory } from '@/core/apis/serviceCategory.apis';
import { useMissionsStore } from '@/stores/missionsStore';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';

const categories = ref<ServiceCategory[]>([]);
const loading = ref(false);
const missions = useMissionsStore();
const toast = useToastStore();
const router = useRouter();

const form = ref({
  service_category_id: null as number | null,
  description: '',
  pricing_type: 'hourly' as 'hourly' | 'fixed',
  budget_hours: undefined as number | undefined,
  budget_amount: undefined as number | undefined,
  address: '',
  lat: null as number | null,
  lng: null as number | null,
});

onMounted(async () => {
  const { data } = await categoryApi.listServiceCategories();
  categories.value = data.data ?? [];
  if (categories.value.length) form.value.service_category_id = categories.value[0].id;
});

async function useMyLocation() {
  try {
    const position = await Geolocation.getCurrentPosition();
    form.value.lat = position.coords.latitude;
    form.value.lng = position.coords.longitude;
  } catch {
    toast.show('Impossible de récupérer la position.', 'danger');
  }
}

async function submit() {
  loading.value = true;
  try {
    const mission = await missions.create(form.value as any);
    toast.show('Mission publiée.');
    router.push(`/missions/${mission.id}`);
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    loading.value = false;
  }
}
</script>
