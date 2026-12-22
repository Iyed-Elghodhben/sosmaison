<template>
  <ion-page>
    <ion-content class="ion-padding">
      <ion-refresher slot="fixed" @ionRefresh="refresh">
        <ion-refresher-content />
      </ion-refresher>
      <h1 class="page-title">{{ t('notifications.title') }}</h1>
      <ListSkeleton v-if="loading" />
      <template v-else>
        <div class="notif-list">
          <button
            v-for="n in notifications"
            :key="n.id"
            type="button"
            class="notif-card"
            :class="{ 'notif-card--unread': !n.read_at }"
            @click="open(n)"
          >
            <span class="notif-dot" v-if="!n.read_at" />
            <div class="notif-card-body">
              <h2>{{ n.title }}</h2>
              <p v-if="n.body">{{ n.body }}</p>
            </div>
          </button>
        </div>
        <EmptyState
          v-if="!notifications.length"
          :icon="notificationsOutline"
          :title="t('notifications.emptyTitle')"
          :subtitle="t('notifications.emptySubtitle')"
        />
      </template>
    </ion-content>
    <BottomTabBar />
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { IonPage, IonContent, IonRefresher, IonRefresherContent } from '@ionic/vue';
import { notificationsOutline } from 'ionicons/icons';
import * as notificationApi from '@/core/apis/notification.apis';
import type { AppNotification } from '@/core/apis/notification.apis';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import EmptyState from '@/components/EmptyState.vue';
import ListSkeleton from '@/components/ListSkeleton.vue';
import BottomTabBar from '@/components/BottomTabBar.vue';

const { t } = useI18n();
const router = useRouter();
const notifications = ref<AppNotification[]>([]);
const loading = ref(true);
const toast = useToastStore();

async function load() {
  try {
    const { data } = await notificationApi.listNotifications();
    notifications.value = data.data ?? [];
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    loading.value = false;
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

function open(n: AppNotification) {
  markRead(n);
  if (n.data?.mission_id) router.push(`/missions/${n.data.mission_id}`);
  else if (n.data?.slot_id) router.push(`/artisans/${n.data.artisan_id}`);
}

async function refresh(event: CustomEvent) {
  await load();
  (event.target as HTMLIonRefresherElement).complete();
}

onMounted(load);
</script>

<style scoped>
.notif-list {
  display: flex;
  flex-direction: column;
  gap: var(--app-space-sm);
}

.notif-card {
  display: flex;
  align-items: flex-start;
  gap: var(--app-space-sm);
  width: 100%;
  background: var(--app-surface);
  border: none;
  border-radius: var(--app-radius-md);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md);
  text-align: left;
  font: inherit;
  color: inherit;
}

.notif-card--unread {
  background: var(--status-open-bg);
}

.notif-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--ion-color-primary);
  margin-top: 6px;
  flex: none;
}

.notif-card-body h2 {
  font-family: var(--font-display);
  font-size: 14.5px;
  font-weight: 700;
  color: var(--app-ink);
  margin: 0 0 2px;
}

.notif-card-body p {
  font-size: 13px;
  color: var(--app-ink-soft);
  margin: 0;
}
</style>
