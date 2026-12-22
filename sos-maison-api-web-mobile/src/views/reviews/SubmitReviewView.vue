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
        <ion-checkbox v-if="canKeep" v-model="keepArtisan" label-placement="end" justify="start" class="keep-checkbox">
          {{ t('home.keep', { name: mission?.assigned_artisan?.name }) }}
        </ion-checkbox>
      </div>

      <ion-button expand="block" @click="submit" :disabled="loading">
        {{ t('reviews.submit') }}
      </ion-button>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import {
  IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonBackButton, IonContent,
  IonItem, IonLabel, IonTextarea, IonButton, IonIcon, IonCheckbox,
} from '@ionic/vue';
import { star, starOutline } from 'ionicons/icons';
import * as homeArtisanApi from '@/core/apis/homeArtisan.apis';
import * as missionApi from '@/core/apis/mission.apis';
import type { Mission } from '@/core/apis/mission.apis';
import * as reviewApi from '@/core/apis/review.apis';
import { useAuthStore } from '@/stores/auth';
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
const auth = useAuthStore();

// Offered to the client only, and only for an artisan they were happy with.
const mission = ref<Mission | null>(null);
const keepArtisan = ref(false);
const canKeep = computed(() => auth.isParticulier && rating.value >= 4 && mission.value?.is_home_artisan === false);

onMounted(async () => {
  if (!auth.isParticulier) return;
  try {
    const { data } = await missionApi.getMission(missionId);
    mission.value = data.data ?? null;
  } catch {
    // Only the optional "keep this artisan" checkbox depends on it.
  }
});

async function submit() {
  loading.value = true;
  try {
    await reviewApi.submitReview(missionId, { rating: rating.value, comment: comment.value });
    if (canKeep.value && keepArtisan.value) await homeArtisanApi.keepHomeArtisan(missionId);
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

.keep-checkbox {
  width: 100%;
  padding: var(--app-space-sm) var(--app-space-md);
  font-size: 14px;
}

.keep-checkbox::part(label) {
  white-space: normal;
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
