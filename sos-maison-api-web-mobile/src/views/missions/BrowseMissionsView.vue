<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-title>Missions disponibles</ion-title>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <ion-refresher slot="fixed" @ionRefresh="refresh">
        <ion-refresher-content />
      </ion-refresher>
      <div class="mission-list">
        <router-link
          v-for="m in missions.openMissions"
          :key="m.id"
          :to="`/missions/${m.id}`"
          class="mission-card"
        >
          <CategoryIcon :slug="m.service_category?.slug" :icon="m.service_category?.icon" />
          <div class="mission-card-body">
            <h2>{{ m.service_category?.name }}</h2>
            <p>{{ m.description }}</p>
            <p class="mission-card-meta">
              {{ m.pricing_type === 'hourly' ? `${m.budget_hours ?? '?'} h · taux horaire` : `${m.budget_amount ?? '?'} DT · forfait` }}
            </p>
          </div>
        </router-link>
      </div>
      <EmptyState
        v-if="!missions.openMissions.length"
        :icon="searchOutline"
        title="Aucune mission disponible"
        subtitle="Rien dans vos catégories ou votre rayon d'intervention pour le moment — revenez bientôt."
      />
    </ion-content>
    <BottomTabBar />
  </ion-page>
</template>

<script setup lang="ts">
import { onMounted } from 'vue';
import { IonPage, IonHeader, IonToolbar, IonTitle, IonContent, IonRefresher, IonRefresherContent } from '@ionic/vue';
import { searchOutline } from 'ionicons/icons';
import { useMissionsStore } from '@/stores/missionsStore';
import CategoryIcon from '@/components/CategoryIcon.vue';
import EmptyState from '@/components/EmptyState.vue';
import BottomTabBar from '@/components/BottomTabBar.vue';

const missions = useMissionsStore();

onMounted(() => missions.fetchOpen());

async function refresh(event: CustomEvent) {
  await missions.fetchOpen();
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
  color: var(--ion-color-primary) !important;
}
</style>
