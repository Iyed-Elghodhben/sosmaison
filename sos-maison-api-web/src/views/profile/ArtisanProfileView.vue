<template>
  <ion-page>
    <TopNavBar />
    <ion-content class="ion-padding">
      <h1 class="page-title">{{ t('profile.title') }}</h1>

      <div v-if="!profile" class="profile-card">
        <div class="profile-card-top">
          <ion-skeleton-text :animated="true" class="profile-avatar profile-avatar-skeleton" />
          <div class="profile-card-body">
            <ion-skeleton-text :animated="true" style="width: 60%; height: 18px" />
            <ion-skeleton-text :animated="true" style="width: 40%; height: 13px; margin-top: 6px" />
          </div>
          <ion-skeleton-text :animated="true" class="availability-chip-skeleton" />
        </div>
        <ion-skeleton-text :animated="true" class="quick-action-pill-skeleton" />
      </div>
      <div v-else class="profile-card">
        <div class="profile-card-top">
          <div class="profile-avatar"><ion-icon :icon="personCircleOutline" /></div>
          <div class="profile-card-body">
            <h2>{{ profile.company_name || auth.user?.name }}</h2>
            <div class="profile-rating">
              <ion-icon :icon="star" />
              <span>{{ profile.rating_avg || 0 }}</span>
              <span class="profile-rating-count">{{ t('artisans.reviewCount', { count: profile.rating_count }) }}</span>
            </div>
          </div>
          <span class="availability-chip" :class="`availability-chip--${profile.availability_status}`">
            {{ t(`availability.${profile.availability_status}`) }}
          </span>
        </div>
        <router-link to="/profile/artisan/categories" class="quick-action-pill">
          <ion-icon :icon="pricetagOutline" />
          {{ t('profile.myCategories') }}
        </router-link>
      </div>

      <div class="profile-actions">
        <ion-button expand="block" fill="outline" :disabled="switching" @click="switchRole">
          <ion-icon slot="start" :icon="swapHorizontalOutline" />
          {{ t('profile.switchToParticulier') }}
        </ion-button>
        <button type="button" class="logout-link" @click="logout">
          <ion-icon :icon="logOutOutline" />
          {{ t('common.logout') }}
        </button>
      </div>

      <div v-if="!profile" class="card">
        <h3 class="section-title">{{ t('profile.info') }}</h3>
        <div v-for="i in 7" :key="i" class="field-skeleton-row">
          <ion-skeleton-text :animated="true" style="width: 35%; height: 11px" />
          <ion-skeleton-text :animated="true" style="width: 100%; height: 18px; margin-top: 6px" />
        </div>
      </div>
      <form v-else class="card" @submit.prevent="save">
        <h3 class="section-title">{{ t('profile.info') }}</h3>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.companyName') }}</ion-label>
          <ion-input v-model="profile.company_name" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.phone') }}</ion-label>
          <ion-input v-model="profile.phone" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.address') }}</ion-label>
          <ion-input v-model="profile.address" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.website') }}</ion-label>
          <ion-input v-model="profile.website" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.facebookPage') }}</ion-label>
          <ion-input v-model="profile.fb_page" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.hourlyRateField') }}</ion-label>
          <ion-input v-model.number="profile.hourly_rate" type="number" />
        </ion-item>
        <ion-item lines="full">
          <ion-label>{{ t('profile.preference') }}</ion-label>
          <ion-select v-model="profile.pricing_preference" interface="action-sheet">
            <ion-select-option value="hourly">{{ t('profile.preferenceHourly') }}</ion-select-option>
            <ion-select-option value="fixed">{{ t('profile.preferenceFixed') }}</ion-select-option>
            <ion-select-option value="both">{{ t('profile.preferenceBoth') }}</ion-select-option>
          </ion-select>
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.interventionRadius') }}</ion-label>
          <ion-input v-model.number="profile.intervention_radius_km" type="number" />
        </ion-item>
        <ion-item lines="none">
          <ion-label>{{ t('profile.availability') }}</ion-label>
          <ion-select v-model="profile.availability_status" interface="action-sheet">
            <ion-select-option value="available">{{ t('availability.available') }}</ion-select-option>
            <ion-select-option value="busy">{{ t('availability.busy') }}</ion-select-option>
            <ion-select-option value="offline">{{ t('availability.offline') }}</ion-select-option>
          </ion-select>
        </ion-item>

        <ion-button expand="block" fill="outline" class="ion-margin-top" @click="useMyLocation">
          <ion-icon slot="start" :icon="locationOutline" />
          {{ profile.lat ? t('common.updatePosition') : t('common.useMyLocation') }}
        </ion-button>

        <ion-button expand="block" type="submit" class="ion-margin-top" :disabled="loading">{{ t('common.save') }}</ion-button>
      </form>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';
import {
  IonPage, IonContent,
  IonItem, IonLabel, IonInput, IonButton, IonSelect, IonSelectOption, IonIcon, IonSkeletonText,
} from '@ionic/vue';
import { logOutOutline, personCircleOutline, star, locationOutline, pricetagOutline, swapHorizontalOutline } from 'ionicons/icons';
import * as profileApi from '@/core/apis/profile.apis';
import type { ArtisanProfile } from '@/core/apis/profile.apis';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import TopNavBar from '@/components/TopNavBar.vue';

const { t } = useI18n();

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
  if (!navigator.geolocation) {
    toast.show(t('common.locationError'), 'danger');
    return;
  }
  navigator.geolocation.getCurrentPosition(
    (position) => {
      profile.value!.lat = position.coords.latitude;
      profile.value!.lng = position.coords.longitude;
    },
    (e) => toast.show(e?.message || t('common.locationError'), 'danger')
  );
}

async function save() {
  loading.value = true;
  try {
    const { data } = await profileApi.updateArtisanProfile(profile.value!);
    profile.value = data.data!;
    toast.show(t('profile.updated'));
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    loading.value = false;
  }
}

async function switchRole() {
  switching.value = true;
  try {
    await auth.switchRole();
    toast.show(t('profile.switchedToParticulier'));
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
.profile-card {
  background: var(--app-brand-tint);
  border-radius: var(--app-radius-lg);
  padding: var(--app-space-md);
  margin-bottom: var(--app-space-sm);
}

.profile-card-top {
  display: flex;
  align-items: center;
  gap: var(--app-space-md);
  margin-bottom: var(--app-space-sm);
}

.profile-avatar {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: var(--app-surface);
  display: flex;
  align-items: center;
  justify-content: center;
  flex: none;
}

.profile-avatar ion-icon {
  font-size: 34px;
  color: var(--ion-color-primary);
}

.profile-card-body {
  flex: 1;
  min-width: 0;
}

.profile-card-body h2 {
  font-family: var(--font-display);
  font-size: 18px;
  font-weight: 700;
  margin: 0 0 2px;
  color: var(--app-ink);
}

.profile-rating {
  display: flex;
  align-items: center;
  gap: 4px;
  font-family: var(--font-mono);
  font-size: 12.5px;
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
  font-family: var(--font-mono);
  font-size: 11px;
  font-weight: 600;
  padding: 4px 10px;
  border-radius: 999px;
  white-space: nowrap;
}

.availability-chip--available { background: var(--status-completed-bg); color: var(--status-completed-fg); }
.availability-chip--busy { background: var(--status-assigned-bg); color: var(--status-assigned-fg); }
.availability-chip--offline { background: var(--status-reviewed-bg); color: var(--status-reviewed-fg); }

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

.profile-actions {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: var(--app-space-sm);
  margin-bottom: var(--app-space-lg);
}

.logout-link {
  display: flex;
  align-items: center;
  gap: 6px;
  background: none;
  border: none;
  padding: var(--app-space-xs);
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  color: var(--app-ink-soft);
}

.logout-link ion-icon {
  font-size: 16px;
}

.card {
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md) var(--app-space-md) var(--app-space-lg);
  margin-bottom: var(--app-space-md);
}

.section-title {
  font-family: var(--font-display);
  font-size: 15px;
  font-weight: 700;
  color: var(--app-ink);
  margin: 0 0 var(--app-space-md);
}

.profile-avatar-skeleton {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  flex: none;
  margin: 0;
}

.availability-chip-skeleton {
  width: 56px;
  height: 22px;
  border-radius: 999px;
  flex: none;
}

.quick-action-pill-skeleton {
  width: 100%;
  height: 40px;
  border-radius: 999px;
  margin-top: var(--app-space-sm);
}

.field-skeleton-row {
  margin-bottom: var(--app-space-md);
}
</style>
