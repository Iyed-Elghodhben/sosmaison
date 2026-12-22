<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-buttons slot="start"><ion-back-button default-href="/artisans/browse" /></ion-buttons>
        <ion-title>{{ t('artisans.publicProfileTitle') }}</ion-title>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding" v-if="artisan">
      <div class="profile-summary">
        <div class="profile-avatar"><ion-icon :icon="personCircleOutline" /></div>
        <div class="profile-summary-body">
          <h1>{{ artisan.artisan_profile?.company_name || artisan.name }}</h1>
          <div class="profile-rating">
            <ion-icon :icon="star" />
            <span>{{ artisan.artisan_profile?.rating_avg || 0 }}</span>
            <span class="profile-rating-count">{{ t('artisans.reviewCount', { count: artisan.artisan_profile?.rating_count ?? 0 }) }}</span>
          </div>
          <div v-if="badges.length" class="badge-row">
            <span v-for="b in badges" :key="b" class="badge-chip">{{ t(`badges.${toCamel(b)}`) }}</span>
          </div>
          <NeighbourBadge :count="neighbourCount" />
        </div>
        <div class="profile-summary-actions">
          <button v-if="isParticulier" type="button" class="favorite-btn" :aria-label="t(isFavorited ? 'artisans.removeFavorite' : 'artisans.addFavorite')" @click="toggleFavorite">
            <ion-icon :icon="isFavorited ? heart : heartOutline" />
          </button>
          <span v-if="artisan.artisan_profile" class="availability-chip" :class="`availability-chip--${artisan.artisan_profile.availability_status}`">
            {{ t(`availability.${artisan.artisan_profile.availability_status}`) }}
          </span>
        </div>
      </div>

      <div class="card">
        <div v-if="artisan.artisan_profile?.hourly_rate" class="info-row">
          <ion-icon :icon="cashOutline" />
          <span class="num">{{ artisan.artisan_profile.hourly_rate }} DT/h</span>
        </div>
        <div v-if="artisan.artisan_profile?.address" class="info-row">
          <ion-icon :icon="locationOutline" />
          <span>{{ artisan.artisan_profile.address }}</span>
        </div>
        <div class="categories">
          <CategoryIcon
            v-for="c in artisan.artisan_profile?.categories"
            :key="c.id"
            :slug="c.slug"
            :icon="c.icon"
            :label="categoryName(c.slug, c.name)"
            show-label
          />
        </div>
      </div>

      <section v-if="isParticulier && slots.length" class="slots">
        <h3 class="section-title">{{ t('slots.profileTitle') }}</h3>
        <SlotList :slots="slots" />
      </section>

      <div v-if="artisan.artisan_profile?.portfolio_projects?.length" class="card">
        <h3 class="section-title">{{ t('artisans.achievements') }}</h3>
        <div v-for="project in artisan.artisan_profile.portfolio_projects" :key="project.id" class="portfolio-project">
          <p v-if="project.caption" class="portfolio-project-caption">{{ project.caption }}</p>
          <div class="portfolio-grid">
            <div v-for="item in project.items" :key="item.id" class="portfolio-tile">
              <img :src="item.image_url" :alt="t('artisans.achievementAlt')" />
            </div>
          </div>
        </div>
      </div>

      <div v-if="completedMissions.length" class="card">
        <h3 class="section-title">{{ t('artisans.completedMissions') }}</h3>
        <div class="mission-list">
          <div v-for="m in completedMissions" :key="m.id" class="mission-row">
            <CategoryIcon :slug="m.service_category?.slug" :icon="m.service_category?.icon" />
            <div class="mission-row-body">
              <h4>{{ categoryName(m.service_category?.slug, m.service_category?.name) }}</h4>
              <p>{{ m.description }}</p>
            </div>
          </div>
        </div>
      </div>

      <ion-button expand="block" router-link="/missions/post">
        {{ t('artisans.publishMission') }}
      </ion-button>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonBackButton, IonContent, IonIcon, IonButton } from '@ionic/vue';
import { personCircleOutline, star, cashOutline, locationOutline, heart, heartOutline } from 'ionicons/icons';
import * as profileApi from '@/core/apis/profile.apis';
import type { Mission } from '@/core/apis/mission.apis';
import CategoryIcon from '@/components/CategoryIcon.vue';
import NeighbourBadge from '@/components/NeighbourBadge.vue';
import SlotList from '@/components/SlotList.vue';
import type { ArtisanSlot } from '@/core/apis/slot.apis';
import { useCategoryName } from '@/core/composables/useCategoryName';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';

const { t } = useI18n();
const { categoryName } = useCategoryName();
const route = useRoute();
const auth = useAuthStore();
const toast = useToastStore();
const artisanId = Number(route.params.id);
const artisan = ref<any>(null);
const completedMissions = ref<Mission[]>([]);
const isFavorited = ref(false);
const badges = ref<string[]>([]);
const neighbourCount = ref(0);
const slots = ref<ArtisanSlot[]>([]);
const isParticulier = auth.isParticulier;

onMounted(async () => {
  const { lat, lng } = route.query;
  const { data } = await profileApi.getPublicArtisan(artisanId, lat && lng ? { lat: Number(lat), lng: Number(lng) } : undefined);
  artisan.value = data.data!.user;
  completedMissions.value = data.data!.completed_missions;
  isFavorited.value = data.data!.is_favorited;
  badges.value = data.data!.badges;
  neighbourCount.value = data.data!.neighbour_count;
  slots.value = data.data!.slots;
});

function toCamel(slug: string) {
  return slug.replace(/_([a-z])/g, (_, c) => c.toUpperCase());
}

async function toggleFavorite() {
  try {
    const { data } = await profileApi.toggleFavorite(artisanId);
    isFavorited.value = data.data!.favorited;
    toast.show(t(isFavorited.value ? 'artisans.favoriteAdded' : 'artisans.favoriteRemoved'));
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}
</script>

<style scoped>
.slots {
  margin-bottom: var(--app-space-md);
}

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
  background: var(--app-brand-tint);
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

.badge-row {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 4px;
}

.badge-chip {
  font-size: 10.5px;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 999px;
  background: var(--app-brand-tint);
  color: var(--ion-color-primary);
  white-space: nowrap;
}

.profile-summary-actions {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 6px;
  flex: none;
}

.favorite-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 34px;
  height: 34px;
  border: none;
  border-radius: 50%;
  background: var(--app-brand-tint);
  color: #e0245e;
  font-size: 17px;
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

.card {
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md);
  margin-bottom: var(--app-space-md);
}

.info-row {
  display: flex;
  align-items: center;
  gap: var(--app-space-sm);
  font-size: 14px;
  color: var(--app-ink);
  padding: var(--app-space-sm) 0;
  border-bottom: 1px solid var(--app-line);
}

.info-row:last-of-type {
  border-bottom: none;
}

.info-row ion-icon {
  color: var(--app-ink-soft);
  font-size: 18px;
}

.categories {
  display: flex;
  flex-wrap: wrap;
  gap: var(--app-space-sm);
  padding-top: var(--app-space-sm);
}

.section-title {
  font-family: var(--font-display);
  font-size: 16px;
  font-weight: 700;
  color: var(--app-ink);
  margin: 0 0 var(--app-space-sm);
}

.portfolio-project {
  margin-bottom: var(--app-space-md);
}

.portfolio-project:last-child {
  margin-bottom: 0;
}

.portfolio-project-caption {
  font-size: 13px;
  font-weight: 600;
  color: var(--app-ink);
  margin: 0 0 var(--app-space-sm);
}

.portfolio-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: var(--app-space-sm);
}

.portfolio-tile img {
  width: 100%;
  aspect-ratio: 1;
  object-fit: cover;
  border-radius: var(--app-radius-sm);
  background: var(--app-line);
}

.mission-list {
  display: flex;
  flex-direction: column;
  gap: var(--app-space-sm);
}

.mission-row {
  display: flex;
  align-items: center;
  gap: var(--app-space-sm);
}

.mission-row-body h4 {
  font-family: var(--font-display);
  font-size: 14px;
  font-weight: 700;
  color: var(--app-ink);
  margin: 0 0 2px;
}

.mission-row-body p {
  font-size: 12.5px;
  color: var(--app-ink-soft);
  margin: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
</style>
