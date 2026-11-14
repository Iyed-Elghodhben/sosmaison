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
  </ion-app>
</template>

<script setup lang="ts">
import { IonApp, IonRouterOutlet, IonToast } from '@ionic/vue';
import { useToastStore } from '@/stores/toastStore';

const toast = useToastStore();
</script>
