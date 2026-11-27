<template>
  <div v-if="grid" class="grid-skeleton">
    <div v-for="i in count" :key="i" class="grid-skeleton-tile">
      <ion-skeleton-text :animated="true" class="grid-skeleton-icon" />
      <ion-skeleton-text :animated="true" style="width: 70%" />
    </div>
  </div>
  <div v-else class="list-skeleton">
    <div v-for="i in count" :key="i" class="list-skeleton-row">
      <ion-skeleton-text :animated="true" class="list-skeleton-avatar" />
      <div class="list-skeleton-body">
        <ion-skeleton-text :animated="true" style="width: 55%" />
        <ion-skeleton-text :animated="true" style="width: 85%" />
      </div>
      <ion-skeleton-text :animated="true" class="list-skeleton-badge" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { IonSkeletonText } from '@ionic/vue';

withDefaults(defineProps<{ count?: number; grid?: boolean }>(), { count: 3, grid: false });
</script>

<style scoped>
.list-skeleton {
  display: flex;
  flex-direction: column;
  gap: var(--app-space-sm);
}

.list-skeleton-row {
  display: flex;
  align-items: center;
  gap: var(--app-space-md);
  background: var(--app-surface);
  border-radius: var(--app-radius-md);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md);
}

.list-skeleton-avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  flex-shrink: 0;
}

.list-skeleton-body {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.list-skeleton-badge {
  width: 56px;
  height: 20px;
  border-radius: 10px;
  flex-shrink: 0;
}

.grid-skeleton {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: var(--app-space-sm);
}

.grid-skeleton-tile {
  display: flex;
  flex-direction: column;
  gap: var(--app-space-sm);
  background: var(--app-surface);
  border: 2px solid var(--app-line);
  border-radius: var(--app-radius-md);
  padding: var(--app-space-md);
}

.grid-skeleton-icon {
  width: 32px;
  height: 32px;
  border-radius: 8px;
}
</style>
