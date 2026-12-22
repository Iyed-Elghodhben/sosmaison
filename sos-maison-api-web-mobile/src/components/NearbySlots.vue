<template>
  <section v-if="needsLocation || slots.length" class="nearby-slots">
    <h2 class="nearby-title">{{ t('slots.nearbyTitle') }}</h2>
    <SlotList :slots="slots" :location="location" />
    <ion-button v-if="needsLocation" expand="block" fill="outline" size="small" :disabled="locating" @click="useMyLocation">
      <ion-icon slot="start" :icon="locationOutline" />
      {{ t('slots.showNearMe') }}
    </ion-button>
  </section>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { IonButton, IonIcon } from '@ionic/vue';
import { locationOutline } from 'ionicons/icons';
import { Geolocation } from '@capacitor/geolocation';
import * as slotApi from '@/core/apis/slot.apis';
import type { ArtisanSlot, SlotLocation } from '@/core/apis/slot.apis';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import SlotList from '@/components/SlotList.vue';

const { t } = useI18n();
const route = useRoute();
const toast = useToastStore();
const slots = ref<ArtisanSlot[]>([]);
const location = ref<SlotLocation | null>(null);
// Only a client who never posted a mission has to share their position.
const needsLocation = ref(false);
const locating = ref(false);
let myPosition: { lat: number; lng: number } | undefined;

async function load() {
  try {
    const { data } = await slotApi.nearbySlots(myPosition);
    slots.value = data.data?.slots ?? [];
    location.value = data.data?.location ?? null;
    needsLocation.value = !location.value;
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function useMyLocation() {
  locating.value = true;
  try {
    const { coords } = await Geolocation.getCurrentPosition();
    myPosition = { lat: coords.latitude, lng: coords.longitude };
    await load();
    if (!slots.value.length) toast.show(t('slots.noneNearby'));
  } catch (e: any) {
    toast.show(e?.message || t('common.locationError'), 'danger');
  } finally {
    locating.value = false;
  }
}

// Same as HomeArtisans: the tab's page stays mounted between visits.
watch(() => route.path, (path) => {
  if (path === '/artisans/browse') load();
}, { immediate: true });
</script>

<style scoped>
.nearby-slots {
  display: flex;
  flex-direction: column;
  gap: var(--app-space-sm);
  margin: var(--app-space-md) 0 var(--app-space-lg);
}

.nearby-title {
  font-family: var(--font-display);
  font-size: 15px;
  font-weight: 700;
  color: var(--app-ink);
  margin: 0;
}
</style>
