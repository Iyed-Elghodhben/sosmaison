<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-title>Missions disponibles</ion-title>
        <ion-buttons slot="end">
          <ion-button router-link="/notifications">Notifications</ion-button>
          <ion-button router-link="/profile/artisan">Profil</ion-button>
        </ion-buttons>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <ion-refresher slot="fixed" @ionRefresh="refresh">
        <ion-refresher-content />
      </ion-refresher>
      <ion-list>
        <ion-item v-for="m in missions.openMissions" :key="m.id" button :router-link="`/missions/${m.id}`">
          <ion-label>
            <h2>{{ m.service_category?.name }}</h2>
            <p>{{ m.description }}</p>
            <p>{{ m.pricing_type === 'hourly' ? `${m.budget_hours ?? '?'}h (horaire)` : `${m.budget_amount ?? '?'} DT (forfait)` }}</p>
          </ion-label>
        </ion-item>
      </ion-list>
      <p v-if="!missions.openMissions.length" class="ion-text-center">
        Aucune mission ouverte dans vos catégories / rayon d'intervention.
      </p>

      <ion-button expand="block" fill="clear" router-link="/quotes/mine">
        Mes devis
      </ion-button>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { onMounted } from 'vue';
import {
  IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonButton, IonContent,
  IonList, IonItem, IonLabel, IonRefresher, IonRefresherContent,
} from '@ionic/vue';
import { useMissionsStore } from '@/stores/missionsStore';

const missions = useMissionsStore();

onMounted(() => missions.fetchOpen());

async function refresh(event: CustomEvent) {
  await missions.fetchOpen();
  (event.target as HTMLIonRefresherElement).complete();
}
</script>
