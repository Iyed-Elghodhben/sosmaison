<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-buttons slot="start"><ion-back-button default-href="/reviews/pending" /></ion-buttons>
        <ion-title>Laisser un avis</ion-title>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <ion-item>
        <ion-label>Note</ion-label>
        <ion-select v-model="rating">
          <ion-select-option v-for="n in [1, 2, 3, 4, 5]" :key="n" :value="n">{{ n }} / 5</ion-select-option>
        </ion-select>
      </ion-item>
      <ion-item>
        <ion-label position="stacked">Commentaire</ion-label>
        <ion-textarea v-model="comment" />
      </ion-item>
      <ion-button expand="block" class="ion-margin-top" @click="submit" :disabled="loading">
        Envoyer l'avis
      </ion-button>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import {
  IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonBackButton, IonContent,
  IonItem, IonLabel, IonSelect, IonSelectOption, IonTextarea, IonButton,
} from '@ionic/vue';
import * as reviewApi from '@/core/apis/review.apis';
import { useReviewGateStore } from '@/stores/reviewGateStore';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';

const route = useRoute();
const router = useRouter();
const missionId = Number(route.params.id);
const rating = ref(5);
const comment = ref('');
const loading = ref(false);
const reviewGate = useReviewGateStore();
const toast = useToastStore();

async function submit() {
  loading.value = true;
  try {
    await reviewApi.submitReview(missionId, { rating: rating.value, comment: comment.value });
    toast.show('Avis envoyé.');
    const remaining = await reviewGate.refresh();
    router.push(remaining.length ? '/reviews/pending' : '/');
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    loading.value = false;
  }
}
</script>
