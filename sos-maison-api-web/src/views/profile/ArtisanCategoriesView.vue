<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-buttons slot="start"><ion-back-button default-href="/profile/artisan" /></ion-buttons>
        <ion-title>{{ t('profile.myCategories') }}</ion-title>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <p class="hint">{{ t('profile.categoriesHint') }}</p>
      <div class="category-grid">
        <button
          v-for="cat in categories"
          :key="cat.id"
          type="button"
          class="category-tile"
          :class="{ 'category-tile--active': selected.includes(cat.id) }"
          :style="tileStyle(cat)"
          @click="toggle(cat.id)"
        >
          <CategoryIcon :slug="cat.slug" :icon="cat.icon" />
          <span>{{ categoryName(cat.slug, cat.name) }}</span>
          <ion-icon v-if="selected.includes(cat.id)" class="category-tile-check" :icon="checkmarkCircle" />
        </button>
      </div>
      <ion-button expand="block" class="ion-margin-top" @click="save" :disabled="loading">
        {{ t('common.save') }}
      </ion-button>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import { IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonBackButton, IonContent, IonButton, IonIcon } from '@ionic/vue';
import { checkmarkCircle } from 'ionicons/icons';
import * as profileApi from '@/core/apis/profile.apis';
import * as categoryApi from '@/core/apis/serviceCategory.apis';
import type { ServiceCategory } from '@/core/apis/serviceCategory.apis';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import { useCategoryName } from '@/core/composables/useCategoryName';
import CategoryIcon from '@/components/CategoryIcon.vue';

const { t } = useI18n();
const { categoryName } = useCategoryName();
const categories = ref<ServiceCategory[]>([]);
const selected = ref<number[]>([]);
const loading = ref(false);
const toast = useToastStore();

onMounted(async () => {
  const [{ data: catData }, { data: myCats }] = await Promise.all([
    categoryApi.listServiceCategories(),
    profileApi.getArtisanCategories(),
  ]);
  categories.value = catData.data ?? [];
  selected.value = (myCats.data ?? []).map((c: any) => c.id);
});

function toggle(id: number) {
  const idx = selected.value.indexOf(id);
  if (idx >= 0) selected.value.splice(idx, 1);
  else selected.value.push(id);
}

function tileStyle(cat: ServiceCategory) {
  return { '--tile-fg': `var(--category-${cat.slug}-fg, var(--ion-color-primary))` };
}

async function save() {
  loading.value = true;
  try {
    await profileApi.setArtisanCategories(selected.value);
    toast.show(t('profile.categoriesSaved'));
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    loading.value = false;
  }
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
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: var(--app-space-sm);
  background: var(--app-surface);
  border: 2px solid var(--app-line);
  border-radius: var(--app-radius-md);
  padding: var(--app-space-md);
  text-align: left;
  font: inherit;
  font-weight: 600;
  font-size: 13.5px;
  color: var(--app-ink);
}

.category-tile--active {
  border-color: var(--tile-fg);
}

.category-tile-check {
  position: absolute;
  top: 10px;
  right: 10px;
  color: var(--tile-fg);
  font-size: 18px;
}
</style>
