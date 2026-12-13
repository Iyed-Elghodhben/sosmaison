<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-buttons slot="start"><ion-back-button default-href="/reviews/pending" /></ion-buttons>
        <ion-title>{{ t('reviews.submitTitle') }}</ion-title>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <div class="card">
        <p class="rating-label">{{ t('reviews.yourRating') }}</p>
        <div class="star-picker">
          <button
            v-for="n in [1, 2, 3, 4, 5]"
            :key="n"
            type="button"
            class="star-button"
            :aria-label="`${n} / 5`"
            @click="rating = n"
          >
            <ion-icon :icon="n <= rating ? star : starOutline" />
          </button>
        </div>

        <ion-item lines="none">
          <ion-label position="stacked">{{ t('reviews.comment') }}</ion-label>
          <ion-textarea v-model="comment" :placeholder="t('reviews.commentPlaceholder')" />
        </ion-item>
      </div>

      <ion-button expand="block" @click="submit" :disabled="loading">
        {{ t('reviews.submit') }}
      </ion-button>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import {
  IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonBackButton, IonContent,
  IonItem, IonLabel, IonTextarea, IonButton, IonIcon,
} from '@ionic/vue';
import { star, starOutline } from 'ionicons/icons';
import * as reviewApi from '@/core/apis/review.apis';
import { useReviewGateStore } from '@/stores/reviewGateStore';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';

const { t } = useI18n();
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
    toast.show(t('reviews.sent'));
    const remaining = await reviewGate.refresh();
    router.push(remaining.length ? '/reviews/pending' : '/');
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
.card {
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-lg) var(--app-space-md) var(--app-space-md);
  margin-bottom: var(--app-space-md);
}

.rating-label {
  text-align: center;
  font-size: 13.5px;
  font-weight: 600;
  color: var(--app-ink-soft);
  margin: 0 0 var(--app-space-sm);
}

.star-picker {
  display: flex;
  justify-content: center;
  gap: var(--app-space-sm);
  margin-bottom: var(--app-space-md);
}

.star-button {
  background: none;
  border: none;
  padding: 4px;
  line-height: 1;
}

.star-button ion-icon {
  font-size: 34px;
  color: var(--ion-color-secondary);
}
</style>
