<template>
  <ion-page>
    <ion-content class="ion-padding">
      <div class="page-title-row">
        <h1 class="page-title">{{ t('artisans.browseTitle') }}</h1>
        <router-link to="/artisans/favorites" class="favorites-link" :aria-label="t('artisans.favorites')">
          <ion-icon :icon="heartOutline" />
        </router-link>
      </div>
      <HomeArtisans />
      <NearbySlots />
      <p class="hint">{{ t('artisans.browseHint') }}</p>
      <ListSkeleton v-if="loading" :count="5" />
      <div v-else class="category-list">
        <router-link
          v-for="cat in categories"
          :key="cat.id"
          :to="`/artisans/browse/${cat.id}`"
          class="category-row"
          :style="tileStyle(cat)"
        >
          <CategoryIcon :slug="cat.slug" :icon="cat.icon" class="category-badge" />
          <span class="category-row-body">
            <strong>{{ categoryName(cat.slug, cat.name) }}</strong>
            <span class="category-row-hint">{{ t('artisans.viewArtisans') }}</span>
          </span>
          <ion-icon :icon="chevronForwardOutline" class="chevron" />
        </router-link>
      </div>
    </ion-content>
    <BottomTabBar />
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import { IonPage, IonContent, IonIcon } from '@ionic/vue';
import { chevronForwardOutline, heartOutline } from 'ionicons/icons';
import * as categoryApi from '@/core/apis/serviceCategory.apis';
import type { ServiceCategory } from '@/core/apis/serviceCategory.apis';
import CategoryIcon from '@/components/CategoryIcon.vue';
import HomeArtisans from '@/components/HomeArtisans.vue';
import NearbySlots from '@/components/NearbySlots.vue';
import ListSkeleton from '@/components/ListSkeleton.vue';
import BottomTabBar from '@/components/BottomTabBar.vue';
import { useCategoryName } from '@/core/composables/useCategoryName';

const { t } = useI18n();
const { categoryName } = useCategoryName();
const categories = ref<ServiceCategory[]>([]);
const loading = ref(true);

onMounted(async () => {
  try {
    const { data } = await categoryApi.listServiceCategories();
    categories.value = data.data ?? [];
  } finally {
    loading.value = false;
  }
});

function tileStyle(cat: ServiceCategory) {
  return { '--tile-fg': `var(--category-${cat.slug}-fg, var(--ion-color-primary))` };
}
</script>

<style scoped>
.page-title-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.page-title-row .page-title {
  margin: 0;
}

.favorites-link {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: var(--app-surface);
  box-shadow: var(--app-shadow-card);
  color: var(--ion-color-primary);
  flex: none;
}

.favorites-link ion-icon {
  font-size: 18px;
}

.hint {
  font-size: 13.5px;
  color: var(--app-ink-soft);
  margin: 0 0 var(--app-space-md);
}

.category-list {
  display: flex;
  flex-direction: column;
  gap: var(--app-space-sm);
}

.category-row {
  display: flex;
  align-items: center;
  gap: var(--app-space-md);
  background: var(--app-surface);
  border-radius: var(--app-radius-md);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-sm) var(--app-space-md);
  text-decoration: none;
  color: inherit;
  transition: transform 0.12s ease, box-shadow 0.12s ease;
}

.category-row:active {
  transform: scale(0.98);
  box-shadow: 0 1px 2px rgba(28, 43, 58, 0.05), 0 4px 10px -8px rgba(28, 43, 58, 0.2);
}

.category-row .category-badge {
  flex: none;
  width: 48px;
  height: 48px;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0;
}

.category-row .category-badge :deep(ion-icon) {
  font-size: 22px;
}

.category-row-body {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
}

.category-row-body strong {
  font-family: var(--font-display);
  font-size: 15.5px;
  font-weight: 700;
  color: var(--app-ink);
}

.category-row-hint {
  font-size: 12.5px;
  color: var(--app-ink-soft);
  margin-top: 1px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.chevron {
  flex: none;
  font-size: 18px;
  color: var(--app-ink-soft);
}
</style>
