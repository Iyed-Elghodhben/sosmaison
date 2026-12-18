<template>
  <ion-app :dir="locale.dir" :lang="locale.locale">
    <ion-router-outlet />
    <GlobalCallOverlay />
    <ion-toast
      :is-open="toast.isOpen"
      :message="toast.message"
      :icon="toastIcon"
      :duration="toast.color === 'danger' ? 3500 : 2500"
      :class="`app-toast app-toast--${toast.color}`"
      position="top"
      :swipe-gesture="'vertical'"
      :buttons="[{ icon: closeOutline, role: 'cancel' }]"
      @didDismiss="toast.close()"
    />
  </ion-app>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { IonApp, IonRouterOutlet, IonToast } from '@ionic/vue';
import { checkmarkCircle, closeCircle, warningOutline, closeOutline } from 'ionicons/icons';
import { useToastStore } from '@/stores/toastStore';
import { useLocaleStore } from '@/stores/localeStore';
import GlobalCallOverlay from '@/components/GlobalCallOverlay.vue';

const toast = useToastStore();
const locale = useLocaleStore();

const toastIcon = computed(() => ({
  success: checkmarkCircle,
  danger: closeCircle,
  warning: warningOutline,
}[toast.color]));
</script>

<style>
/* Unscoped: ion-toast's content lives in a shadow root, so custom
   properties must be set on the host element's class, not pierced via
   Vue's scoped-style attribute selectors. */
ion-toast.app-toast {
  --border-radius: var(--app-radius-md);
  --box-shadow: var(--app-shadow-card);
  --background: var(--app-surface);
  --color: var(--app-ink);
  --button-color: var(--app-ink-soft);
  --start: var(--app-space-md);
  --end: var(--app-space-md);
  --border-style: solid;
  --border-width: 0 0 0 4px;
  font-size: 14px;
  font-weight: 500;
  padding-top: max(var(--app-space-sm), env(safe-area-inset-top));
}

ion-toast.app-toast::part(icon) {
  font-size: 21px;
  margin-inline-end: var(--app-space-sm);
}

ion-toast.app-toast::part(button) {
  font-size: 17px;
}

ion-toast.app-toast--success { --border-color: var(--status-completed-fg); }
ion-toast.app-toast--success::part(icon) { color: var(--status-completed-fg); }

ion-toast.app-toast--danger { --border-color: var(--status-cancelled-fg); }
ion-toast.app-toast--danger::part(icon) { color: var(--status-cancelled-fg); }

ion-toast.app-toast--warning { --border-color: var(--status-assigned-fg); }
ion-toast.app-toast--warning::part(icon) { color: var(--status-assigned-fg); }
</style>
