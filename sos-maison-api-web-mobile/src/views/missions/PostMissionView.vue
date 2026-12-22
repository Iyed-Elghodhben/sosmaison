<template>
  <ion-page>
    <ion-content class="ion-padding">
      <h1 class="page-title">{{ t('missions.post.title') }}</h1>
      <p v-if="invitedArtisanName" class="invited-banner">
        {{ t('missions.post.invitedBanner', { name: invitedArtisanName }) }}
        <strong v-if="form.artisan_slot_id" class="invited-slot">{{ route.query.slot_label }}</strong>
      </p>
      <form class="card" @submit.prevent="submit">
        <ion-item lines="full">
          <ion-label>{{ t('missions.post.category') }}</ion-label>
          <ion-select v-model="form.service_category_id" interface="action-sheet" :disabled="!!form.artisan_slot_id">
            <ion-select-option v-for="c in categories" :key="c.id" :value="c.id">{{ categoryName(c.slug, c.name) }}</ion-select-option>
          </ion-select>
        </ion-item>
        <div v-if="selectedCategory" class="category-preview">
          <CategoryIcon :slug="selectedCategory.slug" :icon="selectedCategory.icon" :label="categoryName(selectedCategory.slug, selectedCategory.name)" show-label />
        </div>

        <ion-item lines="full">
          <ion-label position="stacked">{{ t('missions.post.description') }}</ion-label>
          <ion-textarea v-model="form.description" required :placeholder="t('missions.post.descriptionPlaceholder')" />
        </ion-item>
        <ion-item lines="full">
          <ion-label>{{ t('missions.post.paymentType') }}</ion-label>
          <ion-select v-model="form.pricing_type" interface="action-sheet">
            <ion-select-option value="hourly">{{ t('common.hourlyRate') }}</ion-select-option>
            <ion-select-option value="fixed">{{ t('common.fixedPrice') }}</ion-select-option>
          </ion-select>
        </ion-item>
        <ion-item v-if="form.pricing_type === 'hourly'" lines="full">
          <ion-label position="stacked">{{ t('missions.post.budgetHours') }}</ion-label>
          <ion-input v-model.number="form.budget_hours" type="number" />
        </ion-item>
        <ion-item v-else lines="full">
          <ion-label position="stacked">{{ t('missions.post.budgetAmount') }}</ion-label>
          <ion-input v-model.number="form.budget_amount" type="number" />
        </ion-item>
        <p v-if="guidance?.available" class="price-guidance-hint">
          {{ t(form.pricing_type === 'hourly' ? 'missions.post.priceGuidanceHourly' : 'missions.post.priceGuidanceFixed', guidance) }}
        </p>
        <ion-item lines="none">
          <ion-label position="stacked">{{ t('missions.post.address') }}</ion-label>
          <ion-input v-model="form.address" :placeholder="t('missions.post.addressPlaceholder')" />
        </ion-item>

        <div class="photo-row">
          <img v-if="photoPreview" :src="photoPreview" class="photo-preview" />
          <div class="photo-buttons">
            <input ref="fileInputEl" type="file" accept="image/*" class="hidden-input" @change="onPhotoSelected" />
            <ion-button fill="outline" size="small" @click="fileInputEl?.click()">
              <ion-icon slot="start" :icon="cameraOutline" />
              {{ t('missions.post.addPhoto') }}
            </ion-button>
            <ion-button v-if="photoPreview" fill="clear" size="small" color="danger" @click="removePhoto">
              {{ t('missions.post.removePhoto') }}
            </ion-button>
          </div>
        </div>

        <ion-button expand="block" fill="outline" class="ion-margin-top" @click="useMyLocation">
          <ion-icon slot="start" :icon="locationOutline" />
          {{ form.lat ? t('common.updatePosition') : t('common.useMyLocation') }}
        </ion-button>

        <LocationPickerMap :lat="form.lat" :lng="form.lng" @update:position="onMapPosition" />
        <p v-if="form.lat" class="position-hint">{{ t('missions.post.positionHint', { lat: form.lat.toFixed(4), lng: form.lng!.toFixed(4) }) }}</p>

        <ion-button expand="block" type="submit" class="ion-margin-top" :disabled="loading || !form.lat">
          {{ t('missions.post.submit') }}
        </ion-button>
      </form>
    </ion-content>
    <BottomTabBar />
  </ion-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import {
  IonPage, IonContent,
  IonItem, IonLabel, IonInput, IonTextarea, IonButton, IonSelect, IonSelectOption, IonIcon,
} from '@ionic/vue';
import { locationOutline, cameraOutline } from 'ionicons/icons';
import { Geolocation } from '@capacitor/geolocation';
import * as categoryApi from '@/core/apis/serviceCategory.apis';
import type { ServiceCategory } from '@/core/apis/serviceCategory.apis';
import * as missionApi from '@/core/apis/mission.apis';
import type { PriceGuidance } from '@/core/apis/mission.apis';
import { useMissionsStore } from '@/stores/missionsStore';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import { useCategoryName } from '@/core/composables/useCategoryName';
import CategoryIcon from '@/components/CategoryIcon.vue';
import BottomTabBar from '@/components/BottomTabBar.vue';
import LocationPickerMap from '@/components/LocationPickerMap.vue';

const { t } = useI18n();
const { categoryName } = useCategoryName();
const categories = ref<ServiceCategory[]>([]);
const loading = ref(false);
const missions = useMissionsStore();
const toast = useToastStore();
const router = useRouter();
const route = useRoute();

const fileInputEl = ref<HTMLInputElement | null>(null);
const photoFile = ref<File | null>(null);
const photoPreview = ref<string | null>(null);

const form = ref({
  service_category_id: null as number | null,
  description: (route.query.description as string) || '',
  pricing_type: 'hourly' as 'hourly' | 'fixed',
  budget_hours: undefined as number | undefined,
  budget_amount: undefined as number | undefined,
  address: '',
  lat: null as number | null,
  lng: null as number | null,
  invited_artisan_id: route.query.artisan_id ? Number(route.query.artisan_id) : undefined as number | undefined,
  artisan_slot_id: route.query.slot_id ? Number(route.query.slot_id) : undefined as number | undefined,
});

const invitedArtisanName = computed(() => (form.value.invited_artisan_id ? (route.query.artisan_name as string) : null));

const selectedCategory = computed(() => categories.value.find((c) => c.id === form.value.service_category_id));

const guidance = ref<PriceGuidance | null>(null);

watch([() => form.value.service_category_id, () => form.value.pricing_type], async ([categoryId, pricingType]) => {
  guidance.value = null;
  if (!categoryId) return;
  try {
    const { data } = await missionApi.priceGuidance(categoryId, pricingType);
    guidance.value = data.data ?? null;
  } catch {
    // Non-essential hint — a failed lookup just means no guidance is shown.
  }
}, { immediate: true });

function applyRebookPrefill() {
  const prefillCategoryId = Number(route.query.category_id);
  form.value.service_category_id = (prefillCategoryId && categories.value.some((c) => c.id === prefillCategoryId))
    ? prefillCategoryId
    : categories.value[0]?.id ?? null;
  if (route.query.description) {
    form.value.description = route.query.description as string;
  }
}

// "Contact" on a home artisan also carries where they last worked.
function applyLocationPrefill() {
  if (!route.query.lat || !route.query.lng) return;
  form.value.lat = Number(route.query.lat);
  form.value.lng = Number(route.query.lng);
  form.value.address = (route.query.address as string) || '';
}

onMounted(async () => {
  applyLocationPrefill();
  const { data } = await categoryApi.listServiceCategories();
  categories.value = data.data ?? [];
  applyRebookPrefill();
});

// PostMissionView's route component instance is reused by Ionic's router outlet across tab
// visits, so onMounted only fires once — re-apply the rebook prefill whenever "Post again"
// navigates here again with new query params on an already-mounted instance.
watch(() => route.fullPath, () => {
  form.value.invited_artisan_id = route.query.artisan_id ? Number(route.query.artisan_id) : undefined;
  form.value.artisan_slot_id = route.query.slot_id ? Number(route.query.slot_id) : undefined;
  applyLocationPrefill();
  if (!route.query.category_id && !route.query.description) return;
  if (categories.value.length) applyRebookPrefill();
});

function onPhotoSelected(event: Event) {
  const file = (event.target as HTMLInputElement).files?.[0];
  if (!file) return;
  photoFile.value = file;
  photoPreview.value = URL.createObjectURL(file);
}

function removePhoto() {
  photoFile.value = null;
  photoPreview.value = null;
  if (fileInputEl.value) fileInputEl.value.value = '';
}

async function useMyLocation() {
  try {
    const position = await Geolocation.getCurrentPosition();
    form.value.lat = position.coords.latitude;
    form.value.lng = position.coords.longitude;
  } catch (e: any) {
    toast.show(e?.message || t('common.locationError'), 'danger');
  }
}

function onMapPosition(lat: number, lng: number) {
  form.value.lat = lat;
  form.value.lng = lng;
}

async function submit() {
  loading.value = true;
  try {
    const mission = await missions.create({ ...form.value, photo: photoFile.value } as any);
    toast.show(t('missions.post.published'));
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

.invited-banner {
  margin: 0 0 var(--app-space-sm);
  padding: var(--app-space-sm) var(--app-space-md);
  background: var(--app-brand-tint);
  color: var(--ion-color-primary);
  border-radius: var(--app-radius-md);
  font-size: 13px;
  font-weight: 600;
}

.invited-slot {
  display: block;
  margin-top: 4px;
}

.category-preview {
  padding: 0 var(--app-space-md) var(--app-space-sm);
}

.photo-row {
  padding: 0 var(--app-space-md) var(--app-space-sm);
}

.price-guidance-hint {
  margin: calc(var(--app-space-sm) * -1) var(--app-space-md) var(--app-space-sm);
  padding: var(--app-space-sm);
  background: var(--app-surface-soft, #f3faf7);
  border-radius: var(--app-radius-md);
  font-size: 13px;
  color: var(--app-ink-soft);
}

.hidden-input {
  display: none;
}

.photo-buttons {
  display: flex;
  align-items: center;
  gap: var(--app-space-sm);
}

.photo-preview {
  width: 100%;
  max-height: 160px;
  object-fit: cover;
  border-radius: var(--app-radius-md);
  margin-bottom: var(--app-space-sm);
}

.position-hint {
  font-family: var(--font-mono);
  text-align: center;
  font-size: 12.5px;
  color: var(--app-ink-soft);
  margin: var(--app-space-sm) 0 0;
}
</style>
