<template>
  <ion-app>
    <ion-router-outlet />
    <ion-toast
      :is-open="toast.isOpen"
      :message="toast.message"
      :color="toast.color"
      :duration="2500"
      @didDismiss="toast.close()"
    />
    <GlobalCallOverlay />
  </ion-app>
</template>

<script setup lang="ts">
import { IonApp, IonRouterOutlet, IonToast } from '@ionic/vue';
import { useToastStore } from '@/stores/toastStore';
import GlobalCallOverlay from '@/components/GlobalCallOverlay.vue';

const toast = useToastStore();
</script>
