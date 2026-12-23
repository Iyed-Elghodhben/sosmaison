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

      <div class="card">
        <h3 class="section-title">{{ t('savedAddresses.title') }}</h3>
        <p class="section-hint">{{ t('savedAddresses.manageHint') }}</p>
        <ul v-if="addresses.length" class="addr-list">
          <li v-for="addr in addresses" :key="addr.id" class="addr-row">
            <ion-icon :icon="bookmarkOutline" class="addr-icon" />
            <div class="addr-text">
              <span class="addr-label">{{ addr.label }}</span>
              <span v-if="addr.address" class="addr-detail">{{ addr.address }}</span>
            </div>
            <button type="button" class="addr-delete" :aria-label="t('common.delete')" @click="removeAddress(addr)">
              <ion-icon :icon="trashOutline" />
            </button>
          </li>
        </ul>
        <p v-else class="addr-empty">{{ t('savedAddresses.empty') }}</p>
      </div>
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
import { logOutOutline, personCircleOutline, swapHorizontalOutline, bookmarkOutline, trashOutline } from 'ionicons/icons';
import * as profileApi from '@/core/apis/profile.apis';
import type { ParticulierProfile } from '@/core/apis/profile.apis';
import * as savedAddressApi from '@/core/apis/savedAddress.apis';
import type { SavedAddress } from '@/core/apis/savedAddress.apis';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import BottomTabBar from '@/components/BottomTabBar.vue';
import LanguageSwitcher from '@/components/LanguageSwitcher.vue';

const { t } = useI18n();
const profile = ref<ParticulierProfile | null>(null);
const addresses = ref<SavedAddress[]>([]);
const loading = ref(false);
const switching = ref(false);
const auth = useAuthStore();
const toast = useToastStore();
const router = useRouter();

onMounted(async () => {
  const { data } = await profileApi.getParticulierProfile();
  profile.value = data.data!;
  loadAddresses();
});

async function loadAddresses() {
  try {
    const { data } = await savedAddressApi.listSavedAddresses();
    addresses.value = data.data ?? [];
  } catch {
    // Optional section — the profile still works without it.
  }
}

async function removeAddress(addr: SavedAddress) {
  try {
    await savedAddressApi.deleteSavedAddress(addr.id);
    addresses.value = addresses.value.filter((a) => a.id !== addr.id);
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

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

.card + .card {
  margin-top: var(--app-space-md);
}

.section-hint {
  margin: -4px 0 var(--app-space-sm);
  font-size: 12.5px;
  color: var(--app-ink-soft);
}

.addr-list {
  list-style: none;
  margin: 0;
  padding: 0;
}

.addr-row {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 0;
  border-top: 1px solid var(--app-border, #eceff2);
}

.addr-row:first-child {
  border-top: none;
}

.addr-icon {
  font-size: 18px;
  color: var(--ion-color-primary);
  flex: none;
}

.addr-text {
  display: flex;
  flex-direction: column;
  min-width: 0;
  flex: 1;
}

.addr-label {
  font-size: 14px;
  font-weight: 600;
  color: var(--app-ink);
}

.addr-detail {
  font-size: 12.5px;
  color: var(--app-ink-soft);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.addr-delete {
  flex: none;
  background: none;
  padding: 6px;
  color: var(--ion-color-danger, #c5221f);
}

.addr-delete ion-icon {
  font-size: 18px;
}

.addr-empty {
  margin: 0;
  font-size: 13px;
  color: var(--app-ink-soft);
}
</style>
