<template>
  <ion-page>
    <ion-header>
      <ion-toolbar><ion-title>Avis à laisser</ion-title></ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <p>
        Vous devez laisser un avis pour chaque mission terminée avant de pouvoir
        continuer à utiliser l'application.
      </p>
      <ion-list>
        <ion-item v-for="m in reviewGate.pendingReviews" :key="m.id" button :router-link="`/missions/${m.id}/review`">
          <ion-label>
            <h2>{{ m.service_category?.name }}</h2>
            <p>{{ m.description }}</p>
          </ion-label>
        </ion-item>
      </ion-list>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { onMounted } from 'vue';
import { IonPage, IonHeader, IonToolbar, IonTitle, IonContent, IonList, IonItem, IonLabel } from '@ionic/vue';
import { useReviewGateStore } from '@/stores/reviewGateStore';

const reviewGate = useReviewGateStore();

onMounted(() => reviewGate.refresh());
</script>
