<template>
  <div class="empty-state">
    <div class="empty-state-icon">
      <ion-icon :icon="icon" />
    </div>
    <p class="empty-state-title">{{ title }}</p>
    <p v-if="subtitle" class="empty-state-subtitle">{{ subtitle }}</p>
    <div v-if="$slots.default" class="empty-state-action">
      <slot />
    </div>
  </div>
</template>

<script setup lang="ts">
import { IonIcon } from '@ionic/vue';

defineProps<{
  icon: string;
  title: string;
  subtitle?: string;
}>();
</script>

<style scoped>
.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  padding: var(--app-space-xl) var(--app-space-lg);
  color: var(--app-ink-soft);
}

.empty-state-icon {
  width: 56px;
  height: 56px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  background: rgba(14, 159, 110, 0.12);
  margin-bottom: var(--app-space-md);
}

.empty-state-icon ion-icon {
  font-size: 26px;
  color: var(--ion-color-primary, #0e9f6e);
}

.empty-state-title {
  font-size: 15px;
  font-weight: 600;
  color: var(--app-ink);
  margin: 0 0 4px;
}

.empty-state-subtitle {
  font-size: 13.5px;
  line-height: 1.5;
  margin: 0;
  max-width: 28ch;
}

.empty-state-action {
  margin-top: var(--app-space-md);
}
</style>
