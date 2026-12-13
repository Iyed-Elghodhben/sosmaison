<template>
  <ion-page>
    <ion-content class="ion-padding">
      <ion-refresher slot="fixed" @ionRefresh="refresh">
        <ion-refresher-content />
      </ion-refresher>
      <h1 class="page-title">{{ t('missions.mine.title') }}</h1>
      <ListSkeleton v-if="loading" />
      <template v-else>
        <div class="mission-list">
          <router-link
            v-for="m in missions.myMissions"
            :key="m.id"
            :to="`/missions/${m.id}`"
            class="mission-card"
            :class="{ 'mission-card--active': m.status === 'in_progress' }"
          >
            <CategoryIcon :slug="m.service_category?.slug" :icon="m.service_category?.icon" />
            <div class="mission-card-body">
              <h2>{{ categoryName(m.service_category?.slug, m.service_category?.name) }}</h2>
              <p>{{ m.description }}</p>
              <p class="mission-card-meta">{{ m.pricing_type === 'hourly' ? t('common.hourlyRate') : t('common.fixedPrice') }}</p>
            </div>
            <MissionStatusBadge :status="m.status" />
          </router-link>
        </div>
        <EmptyState
          v-if="!missions.myMissions.length"
          :icon="hammerOutline"
          :title="t('missions.mine.emptyTitle')"
          :subtitle="t('missions.mine.emptySubtitle')"
        >
          <ion-button router-link="/missions/post">{{ t('missions.mine.emptyAction') }}</ion-button>
        </EmptyState>
      </template>
    </ion-content>
    <BottomTabBar />
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import { IonPage, IonContent, IonButton, IonRefresher, IonRefresherContent } from '@ionic/vue';
import { hammerOutline } from 'ionicons/icons';
import { useMissionsStore } from '@/stores/missionsStore';
import { useCategoryName } from '@/core/composables/useCategoryName';
import CategoryIcon from '@/components/CategoryIcon.vue';
import MissionStatusBadge from '@/components/MissionStatusBadge.vue';
import EmptyState from '@/components/EmptyState.vue';
import ListSkeleton from '@/components/ListSkeleton.vue';
import BottomTabBar from '@/components/BottomTabBar.vue';

const { t } = useI18n();
const { categoryName } = useCategoryName();
const missions = useMissionsStore();
const loading = ref(true);

onMounted(async () => {
  try {
    await missions.fetchMine();
  } finally {
    loading.value = false;
  }
});

async function refresh(event: CustomEvent) {
  await missions.fetchMine();
  (event.target as HTMLIonRefresherElement).complete();
}
</script>

<style scoped>
.mission-list {
  display: flex;
  flex-direction: column;
  gap: var(--app-space-sm);
}

.mission-card {
  display: flex;
  align-items: center;
  gap: var(--app-space-md);
  background: var(--app-surface);
  border: 1px solid transparent;
  border-radius: var(--app-radius-md);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md);
  text-decoration: none;
  color: inherit;
}

/* The one mission actually running right now earns a tinted card instead
   of a decorative accent bar — it should read as "this one's different"
   at a glance among a list that's otherwise mostly closed-out history. */
.mission-card--active {
  background: var(--app-brand-tint);
  border-color: #c3d6e3;
}

.mission-card-body {
  flex: 1;
  min-width: 0;
}

.mission-card-body h2 {
  font-family: var(--font-display);
  font-size: 15px;
  font-weight: 700;
  color: var(--app-ink);
  margin: 0 0 2px;
}

.mission-card-body p {
  font-size: 13px;
  color: var(--app-ink-soft);
  margin: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.mission-card-meta {
  font-family: var(--font-mono);
  margin-top: 2px !important;
  font-weight: 500;
}
</style>
