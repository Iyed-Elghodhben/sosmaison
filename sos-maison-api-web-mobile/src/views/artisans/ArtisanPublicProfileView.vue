<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-buttons slot="start"><ion-back-button default-href="/artisans/browse" /></ion-buttons>
        <ion-title>Profil artisan</ion-title>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding" v-if="artisan">
      <div class="profile-summary">
        <div class="profile-avatar"><ion-icon :icon="personCircleOutline" /></div>
        <div class="profile-summary-body">
          <h1>{{ artisan.artisan_profile?.company_name || artisan.name }}</h1>
          <div class="profile-rating">
            <ion-icon :icon="star" />
            <span>{{ artisan.artisan_profile?.rating_avg || 0 }}</span>
            <span class="profile-rating-count">({{ artisan.artisan_profile?.rating_count ?? 0 }} avis)</span>
          </div>
        </div>
        <span v-if="artisan.artisan_profile" class="availability-chip" :class="`availability-chip--${artisan.artisan_profile.availability_status}`">
          {{ AVAILABILITY_LABELS[artisan.artisan_profile.availability_status] }}
        </span>
      </div>

      <div class="card">
        <div v-if="artisan.artisan_profile?.hourly_rate" class="info-row">
          <ion-icon :icon="cashOutline" />
          <span>{{ artisan.artisan_profile.hourly_rate }} DT/h</span>
        </div>
        <div v-if="artisan.artisan_profile?.address" class="info-row">
          <ion-icon :icon="locationOutline" />
          <span>{{ artisan.artisan_profile.address }}</span>
        </div>
        <div class="categories">
          <CategoryIcon
            v-for="c in artisan.artisan_profile?.categories"
            :key="c.id"
            :slug="c.slug"
            :icon="c.icon"
            :label="c.name"
            show-label
          />
        </div>
      </div>

      <ion-button expand="block" router-link="/missions/post">
        Publier une mission
      </ion-button>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import { IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonBackButton, IonContent, IonIcon, IonButton } from '@ionic/vue';
import { personCircleOutline, star, cashOutline, locationOutline } from 'ionicons/icons';
import * as profileApi from '@/core/apis/profile.apis';
import CategoryIcon from '@/components/CategoryIcon.vue';

const AVAILABILITY_LABELS: Record<string, string> = {
  available: 'Disponible',
  busy: 'Occupé',
  offline: 'Hors ligne',
};

const route = useRoute();
const artisan = ref<any>(null);

onMounted(async () => {
  const { data } = await profileApi.getPublicArtisan(Number(route.params.id));
  artisan.value = data.data;
});
</script>

<style scoped>
.profile-summary {
  display: flex;
  align-items: center;
  gap: var(--app-space-md);
  padding: var(--app-space-sm) var(--app-space-xs) var(--app-space-lg);
}

.profile-avatar {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: rgba(14, 159, 110, 0.12);
  display: flex;
  align-items: center;
  justify-content: center;
  flex: none;
}

.profile-avatar ion-icon {
  font-size: 34px;
  color: var(--ion-color-primary);
}

.profile-summary-body {
  flex: 1;
  min-width: 0;
}

.profile-summary-body h1 {
  font-size: 17px;
  font-weight: 700;
  margin: 0 0 2px;
  color: var(--app-ink);
}

.profile-rating {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 13px;
  font-weight: 600;
  color: var(--app-ink);
}

.profile-rating ion-icon {
  color: var(--ion-color-secondary);
  font-size: 15px;
}

.profile-rating-count {
  color: var(--app-ink-soft);
  font-weight: 400;
}

.availability-chip {
  font-size: 11.5px;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 999px;
  white-space: nowrap;
}

.availability-chip--available { background: var(--status-completed-bg); color: var(--status-completed-fg); }
.availability-chip--busy { background: var(--status-assigned-bg); color: var(--status-assigned-fg); }
.availability-chip--offline { background: var(--status-reviewed-bg); color: var(--status-reviewed-fg); }

.card {
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md);
  margin-bottom: var(--app-space-md);
}

.info-row {
  display: flex;
  align-items: center;
  gap: var(--app-space-sm);
  font-size: 14px;
  color: var(--app-ink);
  padding: var(--app-space-sm) 0;
  border-bottom: 1px solid var(--app-line);
}

.info-row:last-of-type {
  border-bottom: none;
}

.info-row ion-icon {
  color: var(--app-ink-soft);
  font-size: 18px;
}

.categories {
  display: flex;
  flex-wrap: wrap;
  gap: var(--app-space-sm);
  padding-top: var(--app-space-sm);
}
</style>
