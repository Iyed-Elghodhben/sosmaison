<template>
  <section v-if="homeArtisans.length" class="home-artisans">
    <h2 class="home-title">{{ t('home.title') }}</h2>
    <div v-for="h in homeArtisans" :key="h.id" class="home-card">
      <router-link :to="`/artisans/${h.artisan.id}`" class="home-card-main">
        <CategoryIcon :slug="h.category.slug" :icon="h.category.icon" />
        <span class="home-card-body">
          <span class="home-card-trade">{{ categoryName(h.category.slug, h.category.name) }}</span>
          <strong>{{ h.artisan.name }}</strong>
          <span class="home-card-meta">
            <template v-if="h.artisan.rating_count"><ion-icon :icon="star" /> {{ h.artisan.rating_avg }}</template>
            <span v-if="h.artisan.availability_status" :class="`home-status home-status--${h.artisan.availability_status}`">
              {{ t(`availability.${h.artisan.availability_status}`) }}
            </span>
          </span>
        </span>
      </router-link>
      <ion-button size="small" @click="contact(h)">{{ t('home.contact') }}</ion-button>
      <button type="button" class="home-remove" :aria-label="t('home.remove')" @click="confirmRemove(h)">
        <ion-icon :icon="closeOutline" />
      </button>
    </div>
  </section>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { IonButton, IonIcon, alertController } from '@ionic/vue';
import { closeOutline, star } from 'ionicons/icons';
import * as homeArtisanApi from '@/core/apis/homeArtisan.apis';
import type { HomeArtisan } from '@/core/apis/homeArtisan.apis';
import { useCategoryName } from '@/core/composables/useCategoryName';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import CategoryIcon from '@/components/CategoryIcon.vue';

const { t } = useI18n();
const { categoryName } = useCategoryName();
const route = useRoute();
const router = useRouter();
const toast = useToastStore();
const homeArtisans = ref<HomeArtisan[]>([]);

// The tab's page stays mounted between visits, so refresh on every entry
// (Ionic's own view hooks only fire in route components, not in here).
watch(() => route.path, async (path) => {
  if (path !== '/artisans/browse') return;
  try {
    const { data } = await homeArtisanApi.listHomeArtisans();
    homeArtisans.value = data.data ?? [];
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}, { immediate: true });

function contact(h: HomeArtisan) {
  const query: Record<string, string> = {
    category_id: String(h.category.id),
    artisan_id: String(h.artisan.id),
    artisan_name: h.artisan.name,
  };
  if (h.last_location) {
    query.lat = String(h.last_location.lat);
    query.lng = String(h.last_location.lng);
    if (h.last_location.address) query.address = h.last_location.address;
  }
  router.push({ path: '/missions/post', query });
}

async function confirmRemove(h: HomeArtisan) {
  const alert = await alertController.create({
    message: t('home.removeConfirm', { name: h.artisan.name }),
    buttons: [
      { text: t('common.cancel'), role: 'cancel' },
      { text: t('home.remove'), role: 'destructive', handler: () => { remove(h); } },
    ],
  });
  await alert.present();
}

async function remove(h: HomeArtisan) {
  try {
    await homeArtisanApi.removeHomeArtisan(h.id);
    homeArtisans.value = homeArtisans.value.filter((x) => x.id !== h.id);
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}
</script>

<style scoped>
.home-artisans {
  display: flex;
  flex-direction: column;
  gap: var(--app-space-sm);
  margin: var(--app-space-md) 0 var(--app-space-lg);
}

.home-title {
  font-family: var(--font-display);
  font-size: 15px;
  font-weight: 700;
  color: var(--app-ink);
  margin: 0;
}

.home-card {
  display: flex;
  align-items: center;
  gap: 4px;
  background: var(--app-surface);
  border-radius: var(--app-radius-md);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-sm) 4px var(--app-space-sm) var(--app-space-md);
}

.home-card-main {
  display: flex;
  align-items: center;
  gap: var(--app-space-md);
  flex: 1;
  min-width: 0;
  text-decoration: none;
  color: inherit;
}

.home-card-body {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.home-card-body strong {
  font-family: var(--font-display);
  font-size: 15px;
  color: var(--app-ink);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.home-card-trade {
  font-size: 11.5px;
  font-weight: 600;
  color: var(--ion-color-primary);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.home-card-meta {
  display: flex;
  align-items: center;
  gap: 5px;
  font-size: 12px;
  color: var(--app-ink-soft);
}

.home-card-meta ion-icon {
  color: var(--ion-color-secondary);
}

.home-status--available {
  color: var(--status-completed-fg);
  font-weight: 600;
}

.home-remove {
  display: flex;
  align-items: center;
  justify-content: center;
  flex: none;
  width: 36px;
  height: 40px;
  background: none;
  border: none;
  font-size: 18px;
  color: var(--app-ink-soft);
}
</style>
