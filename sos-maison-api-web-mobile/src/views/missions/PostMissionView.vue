<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-title>Publier une mission</ion-title>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <form class="card" @submit.prevent="submit">
        <ion-item lines="full">
          <ion-label>Catégorie</ion-label>
          <ion-select v-model="form.service_category_id" interface="action-sheet">
            <ion-select-option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</ion-select-option>
          </ion-select>
        </ion-item>
        <div v-if="selectedCategory" class="category-preview">
          <CategoryIcon :slug="selectedCategory.slug" :icon="selectedCategory.icon" :label="selectedCategory.name" show-label />
        </div>

        <ion-item lines="full">
          <ion-label position="stacked">Description de la panne</ion-label>
          <ion-textarea v-model="form.description" required placeholder="Ex : fuite d'eau sous l'évier de la cuisine" />
        </ion-item>
        <ion-item lines="full">
          <ion-label>Type de paiement</ion-label>
          <ion-select v-model="form.pricing_type" interface="action-sheet">
            <ion-select-option value="hourly">Taux horaire</ion-select-option>
            <ion-select-option value="fixed">Forfait</ion-select-option>
          </ion-select>
        </ion-item>
        <ion-item v-if="form.pricing_type === 'hourly'" lines="full">
          <ion-label position="stacked">Budget (heures)</ion-label>
          <ion-input v-model.number="form.budget_hours" type="number" />
        </ion-item>
        <ion-item v-else lines="full">
          <ion-label position="stacked">Budget (montant, DT)</ion-label>
          <ion-input v-model.number="form.budget_amount" type="number" />
        </ion-item>
        <ion-item lines="none">
          <ion-label position="stacked">Adresse</ion-label>
          <ion-input v-model="form.address" placeholder="Rue, ville" />
        </ion-item>

        <ion-button expand="block" fill="outline" class="ion-margin-top" @click="useMyLocation">
          <ion-icon slot="start" :icon="locationOutline" />
          {{ form.lat ? 'Position mise à jour' : 'Utiliser ma position actuelle' }}
        </ion-button>

        <LocationPickerMap :lat="form.lat" :lng="form.lng" @update:position="onMapPosition" />
        <p v-if="form.lat" class="position-hint">Position : {{ form.lat.toFixed(4) }}, {{ form.lng!.toFixed(4) }}</p>

        <ion-button expand="block" type="submit" class="ion-margin-top" :disabled="loading || !form.lat">
          Publier la mission
        </ion-button>
      </form>
    </ion-content>
    <BottomTabBar />
  </ion-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import {
  IonPage, IonHeader, IonToolbar, IonTitle, IonContent,
  IonItem, IonLabel, IonInput, IonTextarea, IonButton, IonSelect, IonSelectOption, IonIcon,
} from '@ionic/vue';
import { locationOutline } from 'ionicons/icons';
import { Geolocation } from '@capacitor/geolocation';
import * as categoryApi from '@/core/apis/serviceCategory.apis';
import type { ServiceCategory } from '@/core/apis/serviceCategory.apis';
import { useMissionsStore } from '@/stores/missionsStore';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import CategoryIcon from '@/components/CategoryIcon.vue';
import BottomTabBar from '@/components/BottomTabBar.vue';
import LocationPickerMap from '@/components/LocationPickerMap.vue';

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

const selectedCategory = computed(() => categories.value.find((c) => c.id === form.value.service_category_id));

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

function onMapPosition(lat: number, lng: number) {
  form.value.lat = lat;
  form.value.lng = lng;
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

<style scoped>
.card {
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md) var(--app-space-md) var(--app-space-lg);
}

.category-preview {
  padding: 0 var(--app-space-md) var(--app-space-sm);
}

.position-hint {
  text-align: center;
  font-size: 13px;
  color: var(--app-ink-soft);
  margin: var(--app-space-sm) 0 0;
}
</style>
