<template>
  <p v-if="count" class="neighbour-badge">
    <ion-icon :icon="peopleOutline" />
    {{ t('artisans.neighbours', { count }) }}
  </p>
</template>

<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import { IonIcon } from '@ionic/vue';
import { peopleOutline } from 'ionicons/icons';

defineProps<{ count?: number }>();

const { t } = useI18n();
</script>

<style scoped>
.neighbour-badge {
  display: flex;
  align-items: center;
  gap: 5px;
  margin: 4px 0 0;
  font-size: 12px;
  font-weight: 600;
  color: var(--status-completed-fg);
}

.neighbour-badge ion-icon {
  flex: none;
  font-size: 15px;
}
</style>
