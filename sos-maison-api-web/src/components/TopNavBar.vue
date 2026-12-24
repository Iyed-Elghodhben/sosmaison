<template>
  <ion-header class="top-nav">
    <ion-toolbar>
      <div class="top-nav-inner">
        <router-link :to="homePath" class="brand">
          <ion-icon :icon="hammerOutline" />
          <span>SOSMaison</span>
        </router-link>
        <nav class="top-nav-links">
          <router-link
            v-for="link in links"
            :key="link.to"
            :to="link.to"
            class="top-nav-link"
            :class="{ 'top-nav-link--active': route.path === link.to }"
          >
            <ion-icon :icon="link.icon" />
            <span>{{ t(link.label) }}</span>
          </router-link>
        </nav>
      </div>
    </ion-toolbar>
  </ion-header>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { IonHeader, IonToolbar, IonIcon } from '@ionic/vue';
import {
  addCircleOutline, listOutline, searchOutline, peopleOutline,
  documentTextOutline, personCircleOutline, hammerOutline, timeOutline,
} from 'ionicons/icons';
import { useAuthStore } from '@/stores/auth';

const route = useRoute();
const auth = useAuthStore();
const { t } = useI18n();

const particulierLinks = [
  { to: '/missions/post', label: 'nav.publish', icon: addCircleOutline },
  { to: '/artisans/browse', label: 'nav.artisans', icon: peopleOutline },
  { to: '/missions/mine', label: 'nav.myMissions', icon: listOutline },
  { to: '/profile/particulier', label: 'nav.profile', icon: personCircleOutline },
];

const artisanLinks = [
  { to: '/missions/browse', label: 'nav.missions', icon: searchOutline },
  { to: '/quotes/mine', label: 'nav.myQuotes', icon: documentTextOutline },
  { to: '/slots/mine', label: 'nav.slots', icon: timeOutline },
  { to: '/profile/artisan', label: 'nav.profile', icon: personCircleOutline },
];

const links = computed(() => (auth.isArtisan ? artisanLinks : particulierLinks));
const homePath = computed(() => (auth.isArtisan ? '/missions/browse' : '/missions/post'));
</script>

<style scoped>
.top-nav ion-toolbar {
  --padding-start: var(--app-space-md);
  --padding-end: var(--app-space-md);
}

.top-nav-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  max-width: 1100px;
  margin: 0 auto;
}

.brand {
  display: flex;
  align-items: center;
  gap: 8px;
  font-family: var(--font-display);
  font-weight: 700;
  font-size: 17px;
  color: var(--app-ink);
  text-decoration: none;
  flex-shrink: 0;
}

.brand ion-icon {
  color: var(--ion-color-primary);
  font-size: 20px;
}

.top-nav-links {
  display: flex;
  align-items: center;
  gap: var(--app-space-sm);
}

.top-nav-link {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 8px 12px;
  border-radius: var(--app-radius-sm);
  color: var(--app-ink-soft);
  text-decoration: none;
  font-size: 13.5px;
  font-weight: 600;
  transition: background-color 0.15s ease, color 0.15s ease;
}

.top-nav-link ion-icon {
  font-size: 17px;
}

.top-nav-link:hover {
  background: var(--app-brand-tint);
}

.top-nav-link--active {
  color: var(--ion-color-primary);
  background: var(--app-brand-tint);
}
</style>
