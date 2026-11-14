<template>
  <ion-page>
    <ion-header>
      <ion-toolbar><ion-title>Notifications</ion-title></ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <ion-refresher slot="fixed" @ionRefresh="refresh">
        <ion-refresher-content />
      </ion-refresher>
      <ion-list>
        <ion-item
          v-for="n in notifications"
          :key="n.id"
          button
          :color="n.read_at ? undefined : 'light'"
          @click="markRead(n)"
        >
          <ion-label>
            <h2>{{ n.title }}</h2>
            <p v-if="n.body">{{ n.body }}</p>
          </ion-label>
        </ion-item>
      </ion-list>
      <p v-if="!notifications.length" class="ion-text-center">Aucune notification.</p>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { IonPage, IonHeader, IonToolbar, IonTitle, IonContent, IonList, IonItem, IonLabel, IonRefresher, IonRefresherContent } from '@ionic/vue';
import * as notificationApi from '@/core/apis/notification.apis';
import type { AppNotification } from '@/core/apis/notification.apis';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';

const notifications = ref<AppNotification[]>([]);
const toast = useToastStore();

async function load() {
  try {
    const { data } = await notificationApi.listNotifications();
    notifications.value = data.data ?? [];
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function markRead(n: AppNotification) {
  if (n.read_at) return;
  try {
    await notificationApi.markNotificationRead(n.id);
    n.read_at = new Date().toISOString();
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function refresh(event: CustomEvent) {
  await load();
  (event.target as HTMLIonRefresherElement).complete();
}

onMounted(load);
</script>
