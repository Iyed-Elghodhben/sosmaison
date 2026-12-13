<template>
  <ion-page>
    <ion-content class="ion-padding">
      <h1 class="page-title">{{ t('reviews.pendingTitle') }}</h1>
      <div class="notice">
        <ion-icon :icon="starOutline" />
        <p>{{ t('reviews.pendingNotice') }}</p>
      </div>
      <div class="mission-list">
        <router-link v-for="m in reviewGate.pendingReviews" :key="m.id" :to="`/missions/${m.id}/review`" class="mission-card">
          <CategoryIcon :slug="m.service_category?.slug" :icon="m.service_category?.icon" />
          <div class="mission-card-body">
            <h2>{{ categoryName(m.service_category?.slug, m.service_category?.name) }}</h2>
            <p>{{ m.description }}</p>
          </div>
          <ion-icon :icon="chevronForwardOutline" class="chevron" />
        </router-link>
      </div>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import { IonPage, IonContent, IonIcon } from '@ionic/vue';
import { starOutline, chevronForwardOutline } from 'ionicons/icons';
import { useReviewGateStore } from '@/stores/reviewGateStore';
import CategoryIcon from '@/components/CategoryIcon.vue';
import { useCategoryName } from '@/core/composables/useCategoryName';

const { t } = useI18n();
const { categoryName } = useCategoryName();
const reviewGate = useReviewGateStore();

onMounted(() => reviewGate.refresh());
</script>

<style scoped>
.notice {
  display: flex;
  gap: var(--app-space-sm);
  align-items: flex-start;
  background: var(--status-assigned-bg);
  color: var(--status-assigned-fg);
  border-radius: var(--app-radius-md);
  padding: var(--app-space-md);
  margin-bottom: var(--app-space-lg);
}

.notice ion-icon {
  font-size: 20px;
  flex: none;
  margin-top: 1px;
}

.notice p {
  margin: 0;
  font-size: 13.5px;
  line-height: 1.5;
  font-weight: 600;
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

.chevron {
  color: var(--app-ink-soft);
  flex: none;
}
</style>
