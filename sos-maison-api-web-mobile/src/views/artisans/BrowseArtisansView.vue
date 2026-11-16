<template>
  <ion-page>
    <ion-content class="ion-padding">
      <h1 class="page-title">Trouver un artisan</h1>
      <p class="hint">Choisissez un domaine pour voir les artisans disponibles près de chez vous.</p>
      <div class="category-grid">
        <router-link
          v-for="cat in categories"
          :key="cat.id"
          :to="`/artisans/browse/${cat.id}`"
          class="category-tile"
          :style="tileStyle(cat)"
        >
          <CategoryIcon :slug="cat.slug" :icon="cat.icon" />
          <span>{{ cat.name }}</span>
        </router-link>
      </div>
    </ion-content>
    <BottomTabBar />
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { IonPage, IonContent } from '@ionic/vue';
import * as categoryApi from '@/core/apis/serviceCategory.apis';
import type { ServiceCategory } from '@/core/apis/serviceCategory.apis';
import CategoryIcon from '@/components/CategoryIcon.vue';
import BottomTabBar from '@/components/BottomTabBar.vue';

const categories = ref<ServiceCategory[]>([]);

onMounted(async () => {
  const { data } = await categoryApi.listServiceCategories();
  categories.value = data.data ?? [];
});

function tileStyle(cat: ServiceCategory) {
  return { '--tile-fg': `var(--category-${cat.slug}-fg, var(--ion-color-primary))` };
}
</script>

<style scoped>
.hint {
  font-size: 13.5px;
  color: var(--app-ink-soft);
  margin: 0 0 var(--app-space-md);
}

.category-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: var(--app-space-sm);
}

.category-tile {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: var(--app-space-sm);
  background: var(--app-surface);
  border: 2px solid var(--app-line);
  border-radius: var(--app-radius-md);
  padding: var(--app-space-md);
  text-align: left;
  font-weight: 600;
  font-size: 13.5px;
  color: var(--app-ink);
  text-decoration: none;
}
</style>
