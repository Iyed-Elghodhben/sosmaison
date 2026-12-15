<template>
  <ion-footer class="tab-bar">
    <button
      v-for="tab in tabs"
      :key="tab.to"
      type="button"
      class="tab-button"
      :class="{ 'tab-button--active': route.path === tab.to }"
      @click="go(tab.to)"
    >
      <span class="tab-icon-wrap">
        <ion-icon :icon="tab.icon" />
      </span>
      <span class="tab-label">{{ t(tab.label) }}</span>
    </button>
  </ion-footer>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { IonFooter, IonIcon } from '@ionic/vue';
import { addCircleOutline, listOutline, searchOutline, peopleOutline, documentTextOutline, notificationsOutline, personCircleOutline } from 'ionicons/icons';
import { useAuthStore } from '@/stores/auth';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const { t } = useI18n();

const particulierTabs = [
  { to: '/missions/post', label: 'nav.publish', icon: addCircleOutline },
  { to: '/artisans/browse', label: 'nav.artisans', icon: peopleOutline },
  { to: '/missions/mine', label: 'nav.myMissions', icon: listOutline },
  { to: '/notifications', label: 'nav.notifications', icon: notificationsOutline },
  { to: '/profile/particulier', label: 'nav.profile', icon: personCircleOutline },
];

const artisanTabs = [
  { to: '/missions/browse', label: 'nav.missions', icon: searchOutline },
  { to: '/quotes/mine', label: 'nav.myQuotes', icon: documentTextOutline },
  { to: '/notifications', label: 'nav.notifications', icon: notificationsOutline },
  { to: '/profile/artisan', label: 'nav.profile', icon: personCircleOutline },
];

const tabs = computed(() => (auth.isArtisan ? artisanTabs : particulierTabs));

// router.replace (not push) so switching tabs swaps the current page in
// Ionic's stack instead of pushing another one on top of it every time —
// otherwise revisiting a tab reuses whatever stale, scrolled, half-filled
// page instance got left behind deeper in the stack from a previous visit,
// and the stack keeps growing the longer the app is used.
function go(to: string) {
  if (route.path === to) return;
  router.replace(to);
}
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
  gap: 3px;
  background: none;
  border: none;
  padding: 4px 2px;
  color: var(--app-ink-soft);
  font: inherit;
}

.tab-icon-wrap {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 26px;
  border-radius: 999px;
  transition: background-color 0.15s ease;
}

.tab-icon-wrap ion-icon {
  font-size: 21px;
}

.tab-label {
  font-size: 10.5px;
  font-weight: 600;
}

.tab-button--active {
  color: var(--ion-color-primary);
}

.tab-button--active .tab-icon-wrap {
  background: var(--app-brand-tint);
}

.tab-button--active .tab-label {
  font-weight: 700;
}
</style>
