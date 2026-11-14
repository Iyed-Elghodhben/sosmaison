<template>
  <ion-page>
    <ion-header>
      <ion-toolbar><ion-title>Mes devis</ion-title></ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <ion-list>
        <ion-item v-for="q in quotes.myQuotes" :key="q.id" button :router-link="`/missions/${q.mission_id}`">
          <ion-label>
            <h2>{{ q.mission?.description }}</h2>
            <p v-if="q.amount">{{ q.amount }} DT</p>
            <p v-else-if="q.proposed_hourly_rate">{{ q.proposed_hourly_rate }} DT/h</p>
            <p>Statut: {{ q.status }}</p>
          </ion-label>
          <ion-button v-if="q.status === 'pending'" slot="end" fill="outline" color="danger" @click.stop="withdraw(q.id)">
            Retirer
          </ion-button>
        </ion-item>
      </ion-list>
      <p v-if="!quotes.myQuotes.length" class="ion-text-center">Aucun devis envoyé.</p>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { onMounted } from 'vue';
import { IonPage, IonHeader, IonToolbar, IonTitle, IonContent, IonList, IonItem, IonLabel, IonButton } from '@ionic/vue';
import { useQuotesStore } from '@/stores/quotesStore';

const quotes = useQuotesStore();

onMounted(() => quotes.fetchMine());

function withdraw(id: number) {
  quotes.withdraw(id);
}
</script>
