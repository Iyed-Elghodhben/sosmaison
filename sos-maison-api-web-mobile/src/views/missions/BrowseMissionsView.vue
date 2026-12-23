<template>
  <ion-page>
    <ion-content class="ion-padding">
      <ion-refresher slot="fixed" @ionRefresh="refresh">
        <ion-refresher-content />
      </ion-refresher>
      <h1 class="page-title">{{ t('missions.browse.title') }}</h1>
      <router-link to="/slots/mine" class="slots-link">
        <ion-icon :icon="calendarOutline" />
        <span>
          <strong>{{ t('slots.linkTitle') }}</strong>
          {{ t('slots.linkHint') }}
        </span>
        <ion-icon :icon="chevronForwardOutline" />
      </router-link>
      <ListSkeleton v-if="loading" />
      <template v-else>
        <div class="mission-list">
          <router-link
            v-for="m in missions.openMissions"
            :key="m.id"
            :to="`/missions/${m.id}`"
            class="mission-card"
            :class="{ 'mission-card--urgent': m.is_urgent }"
          >
            <CategoryIcon :slug="m.service_category?.slug" :icon="m.service_category?.icon" />
            <div class="mission-card-body">
              <span v-if="m.is_urgent" class="urgent-badge">
                <ion-icon :icon="alertCircle" />
                {{ t('missions.sos.badge') }}
              </span>
              <h2>{{ categoryName(m.service_category?.slug, m.service_category?.name) }}</h2>
              <p>{{ m.description }}</p>
              <p class="mission-card-meta">
                {{ m.pricing_type === 'hourly'
                  ? t('missions.browse.hourlyBudget', { hours: m.budget_hours ?? '?' })
                  : t('missions.browse.fixedBudget', { amount: m.budget_amount ?? '?' }) }}
              </p>
            </div>
          </router-link>
        </div>
        <EmptyState
          v-if="!missions.openMissions.length"
          :icon="searchOutline"
          :title="t('missions.browse.emptyTitle')"
          :subtitle="t('missions.browse.emptySubtitle')"
        />
      </template>
    </ion-content>
    <BottomTabBar />
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import { IonPage, IonContent, IonRefresher, IonRefresherContent, IonIcon } from '@ionic/vue';
import { searchOutline, calendarOutline, chevronForwardOutline, alertCircle } from 'ionicons/icons';
import { useMissionsStore } from '@/stores/missionsStore';
import { useCategoryName } from '@/core/composables/useCategoryName';
import CategoryIcon from '@/components/CategoryIcon.vue';
import EmptyState from '@/components/EmptyState.vue';
import ListSkeleton from '@/components/ListSkeleton.vue';
import BottomTabBar from '@/components/BottomTabBar.vue';

const { t } = useI18n();
const { categoryName } = useCategoryName();
const missions = useMissionsStore();
const loading = ref(true);

onMounted(async () => {
  try {
    await missions.fetchOpen();
  } finally {
    loading.value = false;
  }
});

async function refresh(event: CustomEvent) {
  await missions.fetchOpen();
  (event.target as HTMLIonRefresherElement).complete();
}
</script>

<style scoped>
.slots-link {
  display: flex;
  align-items: center;
  gap: var(--app-space-md);
  background: var(--app-brand-tint);
  border-radius: var(--app-radius-md);
  padding: var(--app-space-md);
  margin-bottom: var(--app-space-md);
  text-decoration: none;
  color: var(--ion-color-primary);
}

.slots-link span {
  flex: 1;
  font-size: 12.5px;
  color: var(--app-ink-soft);
}

.slots-link strong {
  display: block;
  font-size: 14px;
  color: var(--app-ink);
}

.slots-link ion-icon {
  flex: none;
  font-size: 20px;
}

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
  border-radius: var(--app-radius-md);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md);
  text-decoration: none;
  color: inherit;
}

.mission-card--urgent {
  border: 1.5px solid var(--ion-color-danger, #c5221f);
  background: var(--app-danger-tint, #fdeceb);
}

.urgent-badge {
  display: inline-flex;
  align-items: center;
  gap: 3px;
  margin-bottom: 3px;
  padding: 1px 7px 1px 5px;
  border-radius: 999px;
  background: var(--ion-color-danger, #c5221f);
  color: #fff;
  font-size: 10.5px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.02em;
}

.urgent-badge ion-icon {
  font-size: 12px;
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
  color: var(--ion-color-primary) !important;
}
</style>
