<template>
  <ion-page>
    <ion-content class="ion-padding">
      <h1 class="page-title">{{ t('missions.post.title') }}</h1>
      <p v-if="invitedArtisanName" class="invited-banner">
        {{ t('missions.post.invitedBanner', { name: invitedArtisanName }) }}
        <strong v-if="form.artisan_slot_id" class="invited-slot">{{ route.query.slot_label }}</strong>
      </p>
      <form class="card" @submit.prevent="submit">
        <div class="photo-row">
          <img v-if="photoPreview" :src="photoPreview" class="photo-preview" />
          <div class="photo-buttons">
            <input ref="fileInputEl" type="file" accept="image/*" class="hidden-input" @change="onPhotoSelected" />
            <ion-button fill="outline" size="small" :disabled="describing || recording" @click="fileInputEl?.click()">
              <ion-icon slot="start" :icon="cameraOutline" />
              {{ t('missions.post.addPhoto') }}
            </ion-button>
            <ion-button v-if="photoPreview" fill="clear" size="small" color="danger" :disabled="describing || recording" @click="removePhoto">
              {{ t('missions.post.removePhoto') }}
            </ion-button>
            <ion-button v-if="canDescribe && canSpeak && !recording" class="speak-button" fill="outline" size="small" :disabled="describing" @click="speak">
              <ion-icon slot="start" :icon="micOutline" />
              {{ t('missions.post.describeSpeak') }}
            </ion-button>
          </div>
          <template v-if="canDescribe">
            <ion-button v-if="recording" expand="block" color="danger" class="describe-button" @click="stopRecording">
              <ion-icon slot="start" :icon="stopCircleOutline" />
              {{ t('missions.post.describeStop') }}
            </ion-button>
            <ion-button v-else-if="photoFile || voiceFile" expand="block" class="describe-button" :disabled="describing" @click="describe">
              <ion-spinner v-if="describing" slot="start" name="crescent" />
              <ion-icon v-else slot="start" :icon="sparklesOutline" />
              {{ t(describing ? 'missions.post.describing' : 'missions.post.describePhoto') }}
            </ion-button>
            <p v-if="recording" class="describe-hint">{{ t('missions.post.describeListening', { left: MAX_SECONDS - recordedSeconds }) }}</p>
            <p v-else-if="beforeDescribe" class="describe-hint" role="status">
              {{ t('missions.post.describeDone') }}
              <button type="button" class="describe-undo" @click="undoDescribe">{{ t('missions.post.describeUndo') }}</button>
            </p>
            <p v-else class="describe-hint">{{ t('missions.post.describeHint') }}</p>
          </template>
        </div>

        <ion-item lines="full">
          <ion-label>{{ t('missions.post.category') }}</ion-label>
          <ion-select v-model="form.service_category_id" interface="action-sheet" :disabled="describing || !!form.artisan_slot_id">
            <ion-select-option v-for="c in categories" :key="c.id" :value="c.id">{{ categoryName(c.slug, c.name) }}</ion-select-option>
          </ion-select>
        </ion-item>
        <div v-if="selectedCategory" class="category-preview">
          <CategoryIcon :slug="selectedCategory.slug" :icon="selectedCategory.icon" :label="categoryName(selectedCategory.slug, selectedCategory.name)" show-label />
        </div>

        <ion-item lines="full">
          <ion-label position="stacked">{{ t('missions.post.description') }}</ion-label>
          <ion-textarea v-model="form.description" required auto-grow :disabled="describing" :placeholder="t('missions.post.descriptionPlaceholder')" />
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
        <div v-if="savedAddresses.length" class="saved-addresses">
          <p class="saved-addresses-label">{{ t('savedAddresses.pickOne') }}</p>
          <div class="addr-chip-row">
            <button
              v-for="addr in savedAddresses"
              :key="addr.id"
              type="button"
              class="addr-chip"
              :class="{ 'addr-chip--active': isActiveAddress(addr) }"
              @click="applySavedAddress(addr)"
            >
              <ion-icon :icon="bookmarkOutline" />
              {{ addr.label }}
            </button>
          </div>
        </div>

        <ion-item lines="none">
          <ion-label position="stacked">{{ t('missions.post.address') }}</ion-label>
          <ion-input v-model="form.address" :placeholder="t('missions.post.addressPlaceholder')" />
        </ion-item>

        <ion-button expand="block" fill="outline" class="ion-margin-top" @click="useMyLocation">
          <ion-icon slot="start" :icon="locationOutline" />
          {{ form.lat ? t('common.updatePosition') : t('common.useMyLocation') }}
        </ion-button>

        <LocationPickerMap :lat="form.lat" :lng="form.lng" @update:position="onMapPosition" />
        <p v-if="form.lat" class="position-hint">{{ t('missions.post.positionHint', { lat: form.lat.toFixed(4), lng: form.lng!.toFixed(4) }) }}</p>
        <button v-if="form.lat && !isCurrentSaved" type="button" class="save-addr-btn" @click="saveCurrentLocation">
          <ion-icon :icon="bookmarkOutline" />
          {{ t('savedAddresses.saveCurrent') }}
        </button>

        <template v-if="!form.invited_artisan_id">
          <ion-item lines="none" class="urgent-toggle" :class="{ 'urgent-toggle--on': form.is_urgent }">
            <ion-icon slot="start" :icon="alertCircleOutline" :color="form.is_urgent ? 'danger' : 'medium'" />
            <ion-label>{{ t('missions.sos.toggle') }}</ion-label>
            <ion-toggle v-model="form.is_urgent" color="danger" />
          </ion-item>
          <p v-if="form.is_urgent" class="urgent-hint">{{ t('missions.sos.hint') }}</p>
        </template>

        <ion-button
          expand="block"
          type="submit"
          class="ion-margin-top"
          :color="form.is_urgent ? 'danger' : undefined"
          :disabled="loading || describing || recording || !form.lat"
        >
          {{ t(form.is_urgent ? 'missions.sos.submit' : 'missions.post.submit') }}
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
  IonPage, IonContent, onIonViewWillLeave, alertController,
  IonItem, IonLabel, IonInput, IonTextarea, IonButton, IonSelect, IonSelectOption, IonIcon, IonSpinner, IonToggle,
} from '@ionic/vue';
import { locationOutline, cameraOutline, micOutline, sparklesOutline, stopCircleOutline, alertCircleOutline, bookmarkOutline } from 'ionicons/icons';
import { Geolocation } from '@capacitor/geolocation';
import * as categoryApi from '@/core/apis/serviceCategory.apis';
import type { ServiceCategory } from '@/core/apis/serviceCategory.apis';
import * as missionApi from '@/core/apis/mission.apis';
import type { PriceGuidance } from '@/core/apis/mission.apis';
import * as savedAddressApi from '@/core/apis/savedAddress.apis';
import type { SavedAddress } from '@/core/apis/savedAddress.apis';
import { useMissionsStore } from '@/stores/missionsStore';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import { shrinkPhoto } from '@/core/helpers/shrinkPhoto';
import { useCategoryName } from '@/core/composables/useCategoryName';
import { useVoiceRecorder, MAX_SECONDS } from '@/core/composables/useVoiceRecorder';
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

const canDescribe = ref(false);
/** Kept until the AI has answered, so a failed try doesn't mean saying it all again. */
const voiceFile = ref<File | null>(null);
const describing = ref(false);
/** What the form said before the AI filled it, for "Undo". */
const beforeDescribe = ref<{ service_category_id: number | null; description: string } | null>(null);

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
  is_urgent: route.query.urgent === '1',
});

const invitedArtisanName = computed(() => (form.value.invited_artisan_id ? (route.query.artisan_name as string) : null));

const selectedCategory = computed(() => categories.value.find((c) => c.id === form.value.service_category_id));

const savedAddresses = ref<SavedAddress[]>([]);

// Saved coordinates round to 7 decimals (the DB column precision), so compare at that scale.
function sameSpot(a: number | null, b: number): boolean {
  return a !== null && Math.abs(a - b) < 1e-6;
}
function isActiveAddress(addr: SavedAddress): boolean {
  return sameSpot(form.value.lat, addr.lat) && sameSpot(form.value.lng, addr.lng);
}
const isCurrentSaved = computed(() => savedAddresses.value.some(isActiveAddress));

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
  missionApi.jobDescriptionStatus()
    .then(({ data }) => { canDescribe.value = !!data.data?.available; })
    .catch(() => { /* Optional helper: the form works without it. */ });
  loadSavedAddresses();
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

async function onPhotoSelected(event: Event) {
  const file = (event.target as HTMLInputElement).files?.[0];
  if (!file) return;
  photoFile.value = await shrinkPhoto(file);
  photoPreview.value = URL.createObjectURL(photoFile.value);
  beforeDescribe.value = null;
}

function removePhoto() {
  photoFile.value = null;
  photoPreview.value = null;
  beforeDescribe.value = null;
  if (fileInputEl.value) fileInputEl.value.value = '';
}

const {
  supported: canSpeak, recording, seconds: recordedSeconds, start: startRecording, stop: stopRecording, cancel: cancelRecording,
} = useVoiceRecorder((voice) => {
  voiceFile.value = voice;
  describe();
});

// Ionic keeps this page alive behind the others: never leave the mic on.
onIonViewWillLeave(cancelRecording);

async function speak() {
  try {
    await startRecording();
  } catch {
    toast.show(t('missions.post.describeMic'), 'danger');
  }
}

async function describe() {
  const before = { service_category_id: form.value.service_category_id, description: form.value.description };
  describing.value = true;
  try {
    const { data } = await missionApi.describeJob({ photo: photoFile.value, voice: voiceFile.value, note: before.description });
    voiceFile.value = null;
    const suggestion = data.data;
    if (!suggestion?.description) {
      toast.show(t('missions.post.describeNothing'), 'warning');
      return;
    }
    form.value.description = suggestion.description;
    // A free slot is for one trade only, so its category stays.
    if (suggestion.service_category_id && !form.value.artisan_slot_id) {
      form.value.service_category_id = suggestion.service_category_id;
    }
    beforeDescribe.value = before;
  } catch (e: any) {
    toast.show(t(e?.response?.status === 429 ? 'missions.post.describeLimit' : 'missions.post.describeFailed'), 'danger');
  } finally {
    describing.value = false;
  }
}

function undoDescribe() {
  if (beforeDescribe.value) Object.assign(form.value, beforeDescribe.value);
  beforeDescribe.value = null;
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

async function loadSavedAddresses() {
  try {
    const { data } = await savedAddressApi.listSavedAddresses();
    savedAddresses.value = data.data ?? [];
  } catch {
    // Optional convenience — the form works without saved addresses.
  }
}

function applySavedAddress(addr: SavedAddress) {
  form.value.address = addr.address ?? '';
  form.value.lat = addr.lat;
  form.value.lng = addr.lng;
}

async function saveCurrentLocation() {
  if (!form.value.lat || !form.value.lng) return;
  const alert = await alertController.create({
    header: t('savedAddresses.saveTitle'),
    inputs: [{
      name: 'label',
      type: 'text',
      value: form.value.address || '',
      placeholder: t('savedAddresses.labelPlaceholder'),
      attributes: { maxlength: 60 },
    }],
    buttons: [
      { text: t('common.cancel'), role: 'cancel' },
      {
        text: t('common.save'),
        handler: async (values: { label: string }) => {
          const label = (values.label || '').trim();
          if (!label) return false;
          try {
            await savedAddressApi.createSavedAddress({
              label,
              address: form.value.address || null,
              lat: form.value.lat!,
              lng: form.value.lng!,
            });
            await loadSavedAddresses();
            toast.show(t('savedAddresses.saved'));
          } catch (e) {
            toast.show(errorMessage(e), 'danger');
          }
        },
      },
    ],
  });
  await alert.present();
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
  flex-wrap: wrap;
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

.describe-button {
  margin: var(--app-space-sm) 0 0;
}

.describe-button ion-spinner {
  margin-inline-end: var(--app-space-sm);
}

.describe-hint {
  margin: var(--app-space-sm) 0 0;
  font-size: 12.5px;
  color: var(--app-ink-soft);
}

.describe-undo {
  padding: 4px;
  background: none;
  color: var(--ion-color-primary);
  font-weight: 600;
  text-decoration: underline;
}

.urgent-toggle {
  --background: transparent;
  --padding-start: 0;
  margin-top: var(--app-space-sm);
}

.urgent-toggle ion-label {
  font-weight: 600;
}

.urgent-toggle--on ion-label {
  color: var(--ion-color-danger, #c5221f);
}

.urgent-hint {
  margin: 2px 0 0;
  font-size: 12.5px;
  color: var(--app-ink-soft);
}

.position-hint {
  font-family: var(--font-mono);
  text-align: center;
  font-size: 12.5px;
  color: var(--app-ink-soft);
  margin: var(--app-space-sm) 0 0;
}

.saved-addresses {
  margin-top: var(--app-space-sm);
}

.saved-addresses-label {
  margin: 0 0 6px;
  font-size: 12.5px;
  font-weight: 600;
  color: var(--app-ink-soft);
}

.addr-chip-row {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.addr-chip {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 7px 12px;
  border-radius: 999px;
  border: 1px solid var(--app-border, #d9dee4);
  background: var(--app-surface);
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  color: var(--app-ink);
}

.addr-chip ion-icon {
  font-size: 15px;
  color: var(--app-ink-soft);
}

.addr-chip--active {
  border-color: var(--ion-color-primary);
  background: var(--app-brand-tint);
  color: var(--ion-color-primary);
}

.addr-chip--active ion-icon {
  color: var(--ion-color-primary);
}

.save-addr-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  margin: 8px auto 0;
  padding: 4px;
  background: none;
  font-size: 13px;
  font-weight: 600;
  color: var(--ion-color-primary);
}

.save-addr-btn ion-icon {
  font-size: 16px;
}
</style>
