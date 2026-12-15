<template>
  <ion-page>
    <ion-content class="ion-padding">
      <h1 class="page-title">{{ t('profile.title') }}</h1>

      <div class="profile-card">
        <div class="profile-avatar"><ion-icon :icon="personCircleOutline" /></div>
        <div class="profile-card-body">
          <h2>{{ auth.user?.name }}</h2>
          <p>{{ auth.user?.email }}</p>
        </div>
      </div>

      <div class="profile-actions">
        <LanguageSwitcher />
        <ion-button expand="block" fill="outline" :disabled="switching" @click="switchRole">
          <ion-icon slot="start" :icon="swapHorizontalOutline" />
          {{ t('profile.switchToArtisan') }}
        </ion-button>
        <button type="button" class="logout-link" @click="logout">
          <ion-icon :icon="logOutOutline" />
          {{ t('common.logout') }}
        </button>
      </div>

      <div v-if="!profile" class="card">
        <h3 class="section-title">{{ t('profile.contactInfo') }}</h3>
        <div v-for="i in 3" :key="i" class="field-skeleton-row">
          <ion-skeleton-text :animated="true" style="width: 35%; height: 11px" />
          <ion-skeleton-text :animated="true" style="width: 100%; height: 18px; margin-top: 6px" />
        </div>
      </div>
      <form v-else class="card" @submit.prevent="save">
        <h3 class="section-title">{{ t('profile.contactInfo') }}</h3>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.companyNameOptional') }}</ion-label>
          <ion-input v-model="profile.company_name" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.phone') }}</ion-label>
          <ion-input v-model="profile.phone" />
        </ion-item>
        <ion-item lines="none">
          <ion-label position="stacked">{{ t('profile.address') }}</ion-label>
          <ion-input v-model="profile.address" />
        </ion-item>
        <ion-button expand="block" class="ion-margin-top" type="submit" :disabled="loading">
          {{ t('common.save') }}
        </ion-button>
      </form>
    </ion-content>
    <BottomTabBar />
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import {
  IonPage, IonContent, IonItem, IonLabel, IonInput, IonButton, IonIcon, IonSkeletonText,
} from '@ionic/vue';
import { logOutOutline, personCircleOutline, swapHorizontalOutline } from 'ionicons/icons';
import * as profileApi from '@/core/apis/profile.apis';
import type { ParticulierProfile } from '@/core/apis/profile.apis';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import BottomTabBar from '@/components/BottomTabBar.vue';
import LanguageSwitcher from '@/components/LanguageSwitcher.vue';

const { t } = useI18n();
const profile = ref<ParticulierProfile | null>(null);
const loading = ref(false);
const switching = ref(false);
const auth = useAuthStore();
const toast = useToastStore();
const router = useRouter();

onMounted(async () => {
  const { data } = await profileApi.getParticulierProfile();
  profile.value = data.data!;
});

async function save() {
  loading.value = true;
  try {
    const { data } = await profileApi.updateParticulierProfile(profile.value!);
    profile.value = data.data!;
    toast.show(t('profile.updated'));
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    loading.value = false;
  }
}

async function switchRole() {
  switching.value = true;
  try {
    await auth.switchRole();
    toast.show(t('profile.switchedToArtisan'));
    router.replace('/missions/browse');
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    switching.value = false;
  }
}

async function logout() {
  await auth.logout();
  router.push('/login');
}
</script>

<style scoped>
.profile-card {
  display: flex;
  align-items: center;
  gap: var(--app-space-md);
  background: var(--app-brand-tint);
  border-radius: var(--app-radius-lg);
  padding: var(--app-space-md);
  margin-bottom: var(--app-space-sm);
}

.profile-avatar {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: var(--app-surface);
  display: flex;
  align-items: center;
  justify-content: center;
  flex: none;
}

.profile-avatar ion-icon {
  font-size: 34px;
  color: var(--ion-color-primary);
}

.profile-card-body h2 {
  font-family: var(--font-display);
  font-size: 18px;
  font-weight: 700;
  margin: 0 0 2px;
  color: var(--app-ink);
}

.profile-card-body p {
  font-size: 13px;
  color: var(--app-ink-soft);
  margin: 0;
}

.profile-actions {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: var(--app-space-sm);
  margin-bottom: var(--app-space-lg);
}

.profile-actions > :deep(.language-switcher) {
  width: 100%;
}

.logout-link {
  display: flex;
  align-items: center;
  gap: 6px;
  background: none;
  border: none;
  padding: var(--app-space-xs);
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  color: var(--app-ink-soft);
}

.logout-link ion-icon {
  font-size: 16px;
}

.card {
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md) var(--app-space-md) var(--app-space-lg);
}

.section-title {
  font-family: var(--font-display);
  font-size: 15px;
  font-weight: 700;
  color: var(--app-ink);
  margin: 0 0 var(--app-space-sm);
}

.field-skeleton-row {
  margin-bottom: var(--app-space-md);
}
</style>
