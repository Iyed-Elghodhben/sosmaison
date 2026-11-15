<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-title>Mes missions</ion-title>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <ion-refresher slot="fixed" @ionRefresh="refresh">
        <ion-refresher-content />
      </ion-refresher>
      <div class="mission-list">
        <router-link
          v-for="m in missions.myMissions"
          :key="m.id"
          :to="`/missions/${m.id}`"
          class="mission-card"
        >
          <CategoryIcon :slug="m.service_category?.slug" :icon="m.service_category?.icon" />
          <div class="mission-card-body">
            <h2>{{ m.service_category?.name }}</h2>
            <p>{{ m.description }}</p>
            <p class="mission-card-meta">{{ m.pricing_type === 'hourly' ? 'Taux horaire' : 'Forfait' }}</p>
          </div>
          <MissionStatusBadge :status="m.status" />
        </router-link>
      </div>
      <EmptyState
        v-if="!missions.myMissions.length"
        :icon="hammerOutline"
        title="Aucune mission pour le moment"
        subtitle="Publiez une première mission pour recevoir des devis d'artisans près de chez vous."
      >
        <ion-button router-link="/missions/post">Publier une mission</ion-button>
      </EmptyState>
    </ion-content>
    <BottomTabBar />
  </ion-page>
</template>

<script setup lang="ts">
import { onMounted } from 'vue';
import { IonPage, IonHeader, IonToolbar, IonTitle, IonContent, IonButton, IonRefresher, IonRefresherContent } from '@ionic/vue';
import { hammerOutline } from 'ionicons/icons';
import { useMissionsStore } from '@/stores/missionsStore';
import CategoryIcon from '@/components/CategoryIcon.vue';
import MissionStatusBadge from '@/components/MissionStatusBadge.vue';
import EmptyState from '@/components/EmptyState.vue';
import BottomTabBar from '@/components/BottomTabBar.vue';

const missions = useMissionsStore();

onMounted(() => missions.fetchMine());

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
  border-radius: var(--app-radius-md);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md);
  text-decoration: none;
  color: inherit;
}

.mission-card-body {
  flex: 1;
  min-width: 0;
}

.mission-card-body h2 {
  font-size: 14.5px;
  font-weight: 600;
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
  margin-top: 2px !important;
  font-weight: 500;
}
</style>
