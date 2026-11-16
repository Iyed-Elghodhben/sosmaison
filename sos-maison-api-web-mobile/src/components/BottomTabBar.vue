<template>
  <ion-footer class="tab-bar">
    <button
      v-for="tab in tabs"
      :key="tab.to"
      type="button"
      class="tab-button"
      :class="{ 'tab-button--active': route.path === tab.to }"
      @click="router.push(tab.to)"
    >
      <ion-icon :icon="tab.icon" />
      <span>{{ tab.label }}</span>
    </button>
  </ion-footer>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { IonFooter, IonIcon } from '@ionic/vue';
import { addCircleOutline, listOutline, searchOutline, peopleOutline, documentTextOutline, notificationsOutline, personCircleOutline } from 'ionicons/icons';
import { useAuthStore } from '@/stores/auth';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();

const particulierTabs = [
  { to: '/missions/post', label: 'Publier', icon: addCircleOutline },
  { to: '/artisans/browse', label: 'Artisans', icon: peopleOutline },
  { to: '/missions/mine', label: 'Mes missions', icon: listOutline },
  { to: '/notifications', label: 'Notifications', icon: notificationsOutline },
  { to: '/profile/particulier', label: 'Profil', icon: personCircleOutline },
];

const artisanTabs = [
  { to: '/missions/browse', label: 'Missions', icon: searchOutline },
  { to: '/quotes/mine', label: 'Mes devis', icon: documentTextOutline },
  { to: '/notifications', label: 'Notifications', icon: notificationsOutline },
  { to: '/profile/artisan', label: 'Profil', icon: personCircleOutline },
];

const tabs = computed(() => (auth.isArtisan ? artisanTabs : particulierTabs));
</script>

<style scoped>
.tab-bar {
  display: flex;
  border-top: 1px solid var(--app-line);
  background: var(--app-surface);
  padding: 6px 4px calc(6px + var(--ion-safe-area-bottom, 0px));
}

.tab-button {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 2px;
  background: none;
  border: none;
  padding: 6px 2px;
  color: var(--app-ink-soft);
  font: inherit;
}

.tab-button ion-icon {
  font-size: 22px;
}

.tab-button span {
  font-size: 10.5px;
  font-weight: 600;
}

.tab-button--active {
  color: var(--ion-color-primary);
}
</style>
