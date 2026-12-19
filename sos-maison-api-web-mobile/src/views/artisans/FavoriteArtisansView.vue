<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-buttons slot="start"><ion-back-button default-href="/artisans/browse" /></ion-buttons>
        <ion-title>{{ t('artisans.favorites') }}</ion-title>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <ListSkeleton v-if="loading" />

      <div v-else class="artisan-list">
        <div v-for="a in favorites" :key="a.id" class="artisan-card-row">
          <router-link :to="`/artisans/${a.id}`" class="artisan-card">
            <div class="artisan-avatar"><ion-icon :icon="personCircleOutline" /></div>
            <div class="artisan-card-body">
              <h2>{{ a.artisan_profile?.company_name || a.name }}</h2>
              <div class="artisan-rating">
                <ion-icon :icon="star" />
                <span>{{ a.artisan_profile?.rating_avg || 0 }}</span>
                <span class="artisan-rating-count">{{ t('artisans.reviewCount', { count: a.artisan_profile?.rating_count ?? 0 }) }}</span>
              </div>
            </div>
          </router-link>
          <ion-button size="small" fill="outline" @click="invite(a)">{{ t('artisans.invite') }}</ion-button>
        </div>
      </div>

      <EmptyState
        v-if="!loading && !favorites.length"
        :icon="heartOutline"
        :title="t('artisans.noFavoritesTitle')"
        :subtitle="t('artisans.noFavoritesSubtitle')"
      />
    </ion-content>
    <BottomTabBar />
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';
import { IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonBackButton, IonContent, IonIcon, IonButton } from '@ionic/vue';
import { personCircleOutline, star, heartOutline } from 'ionicons/icons';
import * as profileApi from '@/core/apis/profile.apis';
import type { User } from '@/core/apis/auth.apis';
import type { ArtisanProfile } from '@/core/apis/profile.apis';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import EmptyState from '@/components/EmptyState.vue';
import ListSkeleton from '@/components/ListSkeleton.vue';
import BottomTabBar from '@/components/BottomTabBar.vue';

const { t } = useI18n();
const router = useRouter();
const favorites = ref<(User & { artisan_profile?: ArtisanProfile })[]>([]);
const loading = ref(true);
const toast = useToastStore();

function invite(artisan: User & { artisan_profile?: ArtisanProfile }) {
  router.push({
    path: '/missions/post',
    query: { artisan_id: String(artisan.id), artisan_name: artisan.artisan_profile?.company_name || artisan.name },
  });
}

onMounted(async () => {
  try {
    const { data } = await profileApi.listFavorites();
    favorites.value = (data.data ?? []) as (User & { artisan_profile?: ArtisanProfile })[];
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    loading.value = false;
  }
});
</script>

<style scoped>
.artisan-list {
  display: flex;
  flex-direction: column;
  gap: var(--app-space-sm);
}

.artisan-card-row {
  display: flex;
  align-items: center;
  gap: var(--app-space-sm);
  background: var(--app-surface);
  border-radius: var(--app-radius-md);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md);
}

.artisan-card {
  display: flex;
  align-items: center;
  gap: var(--app-space-md);
  flex: 1;
  min-width: 0;
  text-decoration: none;
  color: inherit;
}

.artisan-avatar {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: var(--app-brand-tint);
  display: flex;
  align-items: center;
  justify-content: center;
  flex: none;
}

.artisan-avatar ion-icon {
  font-size: 28px;
  color: var(--ion-color-primary);
}

.artisan-card-body {
  flex: 1;
  min-width: 0;
}

.artisan-card-body h2 {
  font-family: var(--font-display);
  font-size: 15px;
  font-weight: 700;
  color: var(--app-ink);
  margin: 0 0 2px;
}

.artisan-rating {
  display: flex;
  align-items: center;
  gap: 4px;
  font-family: var(--font-mono);
  font-size: 12px;
  font-weight: 600;
  color: var(--app-ink);
}

.artisan-rating ion-icon {
  color: var(--ion-color-secondary);
  font-size: 14px;
}

.artisan-rating-count {
  color: var(--app-ink-soft);
  font-weight: 400;
}
</style>
