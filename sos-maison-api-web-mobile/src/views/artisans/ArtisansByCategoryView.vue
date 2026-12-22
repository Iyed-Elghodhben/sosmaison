<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-buttons slot="start"><ion-back-button default-href="/artisans/browse" /></ion-buttons>
        <ion-title>{{ categoryName(category?.slug, category?.name) || t('nav.artisans') }}</ion-title>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <div class="search-card">
        <ion-item lines="none" class="radius-item">
          <ion-label>{{ t('artisans.searchRadius') }}</ion-label>
          <span class="radius-value">{{ radiusKm }} km</span>
        </ion-item>
        <ion-range
          :model-value="radiusKm"
          :min="5"
          :max="100"
          :step="5"
          snaps
          @ionChange="onRadiusChange"
        />
        <ion-button expand="block" fill="outline" size="small" :disabled="locating" @click="useMyLocation">
          <ion-icon slot="start" :icon="locationOutline" />
          {{ position ? t('common.updatePosition') : t('common.useMyLocation') }}
        </ion-button>
        <LocationPickerMap :lat="position?.lat ?? null" :lng="position?.lng ?? null" @update:position="onMapPosition" />
      </div>

      <ListSkeleton v-if="loading" />

      <div v-else-if="position" class="artisan-list">
        <router-link v-for="a in artisans" :key="a.id" :to="{ path: `/artisans/${a.user.id}`, query: position }" class="artisan-card">
          <div class="artisan-avatar"><ion-icon :icon="personCircleOutline" /></div>
          <div class="artisan-card-body">
            <h2>{{ a.company_name || a.user.name }}</h2>
            <div class="artisan-rating">
              <ion-icon :icon="star" />
              <span>{{ a.rating_avg || 0 }}</span>
              <span class="artisan-rating-count">{{ t('artisans.reviewCount', { count: a.rating_count }) }}</span>
              <span class="artisan-distance">· {{ a.distance_km }} km</span>
            </div>
            <div v-if="a.badges?.length" class="badge-row">
              <span v-for="b in a.badges" :key="b" class="badge-chip">{{ t(`badges.${toCamel(b)}`) }}</span>
            </div>
            <NeighbourBadge :count="a.neighbour_count" />
          </div>
          <span class="availability-chip" :class="`availability-chip--${a.availability_status}`">
            {{ t(`availability.${a.availability_status}`) }}
          </span>
        </router-link>
      </div>

      <EmptyState
        v-if="!loading && position && !artisans.length"
        :icon="searchOutline"
        :title="t('artisans.noneFoundTitle')"
        :subtitle="t('artisans.noneFoundSubtitle')"
      />
    </ion-content>
    <BottomTabBar />
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import { useI18n } from 'vue-i18n';
import {
  IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonBackButton, IonContent,
  IonItem, IonLabel, IonRange, IonButton, IonIcon,
} from '@ionic/vue';
import { locationOutline, star, personCircleOutline, searchOutline } from 'ionicons/icons';
import { Geolocation } from '@capacitor/geolocation';
import * as categoryApi from '@/core/apis/serviceCategory.apis';
import type { ServiceCategory } from '@/core/apis/serviceCategory.apis';
import * as profileApi from '@/core/apis/profile.apis';
import type { NearbyArtisan } from '@/core/apis/profile.apis';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import { useCategoryName } from '@/core/composables/useCategoryName';
import EmptyState from '@/components/EmptyState.vue';
import ListSkeleton from '@/components/ListSkeleton.vue';
import LocationPickerMap from '@/components/LocationPickerMap.vue';
import NeighbourBadge from '@/components/NeighbourBadge.vue';
import BottomTabBar from '@/components/BottomTabBar.vue';

const { t } = useI18n();
const { categoryName } = useCategoryName();
const route = useRoute();
const categoryId = Number(route.params.categoryId);

const category = ref<ServiceCategory | null>(null);
const artisans = ref<NearbyArtisan[]>([]);
const position = ref<{ lat: number; lng: number } | null>(null);
const radiusKm = ref(20);
const loading = ref(false);
const locating = ref(false);
const toast = useToastStore();

onMounted(async () => {
  const { data } = await categoryApi.listServiceCategories();
  category.value = (data.data ?? []).find((c) => c.id === categoryId) ?? null;
  await useMyLocation();
});

async function useMyLocation() {
  locating.value = true;
  try {
    const pos = await Geolocation.getCurrentPosition();
    position.value = { lat: pos.coords.latitude, lng: pos.coords.longitude };
    await search();
  } catch (e: any) {
    toast.show(e?.message || t('common.locationError'), 'danger');
  } finally {
    locating.value = false;
  }
}

function toCamel(slug: string) {
  return slug.replace(/_([a-z])/g, (_, c) => c.toUpperCase());
}

function onMapPosition(lat: number, lng: number) {
  position.value = { lat, lng };
  search();
}

function onRadiusChange(event: CustomEvent) {
  radiusKm.value = event.detail.value as number;
  if (position.value) search();
}

async function search() {
  if (!position.value) return;
  loading.value = true;
  try {
    const { data } = await profileApi.browseArtisans({
      category_id: categoryId,
      lat: position.value.lat,
      lng: position.value.lng,
      radius_km: radiusKm.value,
    });
    artisans.value = data.data ?? [];
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
.search-card {
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-sm) var(--app-space-md) var(--app-space-md);
  margin-bottom: var(--app-space-md);
}

.radius-item {
  --padding-start: 0;
  --background: transparent;
}

.radius-value {
  font-family: var(--font-mono);
  font-weight: 700;
  color: var(--ion-color-primary);
}

.artisan-list {
  display: flex;
  flex-direction: column;
  gap: var(--app-space-sm);
}

.artisan-card {
  display: flex;
  align-items: center;
  gap: var(--app-space-md);
  background: var(--app-surface);
  border-radius: var(--app-radius-md);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md);
  text-decoration: none;
  color: inherit;
}

.artisan-avatar {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: var(--app-brand-tint);
  display: flex;
  align-items: center;
  justify-content: center;
  flex: none;
}

.artisan-avatar ion-icon {
  font-size: 28px;
  color: var(--ion-color-primary);
}

.artisan-card-body {
  flex: 1;
  min-width: 0;
}

.artisan-card-body h2 {
  font-family: var(--font-display);
  font-size: 15px;
  font-weight: 700;
  color: var(--app-ink);
  margin: 0 0 2px;
}

.artisan-rating {
  display: flex;
  align-items: center;
  gap: 4px;
  flex-wrap: nowrap;
  overflow: hidden;
  white-space: nowrap;
  font-family: var(--font-mono);
  font-size: 12px;
  font-weight: 600;
  color: var(--app-ink);
}

.artisan-rating-count,
.artisan-distance {
  overflow: hidden;
  text-overflow: ellipsis;
}

.artisan-rating ion-icon {
  color: var(--ion-color-secondary);
  font-size: 14px;
}

.artisan-rating-count {
  color: var(--app-ink-soft);
  font-weight: 400;
}

.artisan-distance {
  color: var(--app-ink-soft);
  font-weight: 500;
}

.badge-row {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 4px;
}

.badge-chip {
  display: inline-block;
  font-size: 10.5px;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 999px;
  background: var(--app-brand-tint);
  color: var(--ion-color-primary);
  white-space: nowrap;
}

.availability-chip {
  font-family: var(--font-mono);
  font-size: 10.5px;
  font-weight: 600;
  padding: 4px 9px;
  border-radius: 999px;
  white-space: nowrap;
  flex: none;
}

.availability-chip--available { background: var(--status-completed-bg); color: var(--status-completed-fg); }
.availability-chip--busy { background: var(--status-assigned-bg); color: var(--status-assigned-fg); }
.availability-chip--offline { background: var(--status-reviewed-bg); color: var(--status-reviewed-fg); }
</style>
