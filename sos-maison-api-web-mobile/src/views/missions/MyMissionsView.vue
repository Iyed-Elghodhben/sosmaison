<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-title>Mes missions</ion-title>
        <ion-buttons slot="end">
          <ion-button router-link="/missions/post">+ Nouvelle</ion-button>
        </ion-buttons>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <ion-refresher slot="fixed" @ionRefresh="refresh">
        <ion-refresher-content />
      </ion-refresher>
      <ion-list>
        <ion-item v-for="m in missions.myMissions" :key="m.id" button :router-link="`/missions/${m.id}`">
          <ion-label>
            <h2>{{ m.service_category?.name }}</h2>
            <p>{{ m.description }}</p>
            <p>Statut: {{ m.status }} — {{ m.pricing_type === 'hourly' ? 'Horaire' : 'Forfait' }}</p>
          </ion-label>
        </ion-item>
      </ion-list>
      <p v-if="!missions.myMissions.length" class="ion-text-center">Aucune mission pour le moment.</p>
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

onMounted(() => missions.fetchMine());

async function refresh(event: CustomEvent) {
  await missions.fetchMine();
  (event.target as HTMLIonRefresherElement).complete();
}
</script>
