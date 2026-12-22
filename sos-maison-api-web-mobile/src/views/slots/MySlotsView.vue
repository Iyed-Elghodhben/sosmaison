<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-buttons slot="start"><ion-back-button default-href="/missions/browse" /></ion-buttons>
        <ion-title>{{ t('slots.mineTitle') }}</ion-title>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <p class="hint">{{ t('slots.mineHint') }}</p>

      <form class="card" @submit.prevent="publish">
        <ion-item lines="full">
          <ion-label>{{ t('missions.post.category') }}</ion-label>
          <ion-select v-model="form.categoryId" interface="action-sheet" :cancel-text="t('common.cancel')">
            <ion-select-option v-for="c in categories" :key="c.id" :value="c.id">{{ categoryName(c.slug, c.name) }}</ion-select-option>
          </ion-select>
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('slots.day') }}</ion-label>
          <ion-input v-model="form.date" type="date" :min="isoDate(new Date())" required />
        </ion-item>
        <div class="time-row">
          <ion-item lines="full">
            <ion-label position="stacked">{{ t('slots.from') }}</ion-label>
            <ion-input v-model="form.from" type="time" required />
          </ion-item>
          <ion-item lines="full">
            <ion-label position="stacked">{{ t('slots.to') }}</ion-label>
            <ion-input v-model="form.to" type="time" required />
          </ion-item>
        </div>
        <ion-item lines="none">
          <ion-label>{{ t('slots.discount') }}</ion-label>
          <ion-select v-model="form.discount" interface="action-sheet" :cancel-text="t('common.cancel')">
            <ion-select-option v-for="d in DISCOUNTS" :key="d" :value="d">{{ d ? `-${d}%` : t('slots.noDiscount') }}</ion-select-option>
          </ion-select>
        </ion-item>
        <p v-if="!validTimes" class="error">{{ t('slots.invalidTimes') }}</p>
        <ion-button expand="block" type="submit" class="ion-margin-top" :disabled="loading || !form.categoryId || !validTimes">
          {{ t('slots.publish') }}
        </ion-button>
      </form>

      <h2 v-if="slots.length" class="section-title">{{ t('slots.online') }}</h2>
      <SlotList :slots="slots" removable @remove="remove" />
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import {
  IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonBackButton, IonContent,
  IonItem, IonLabel, IonInput, IonSelect, IonSelectOption, IonButton,
} from '@ionic/vue';
import * as slotApi from '@/core/apis/slot.apis';
import type { ArtisanSlot } from '@/core/apis/slot.apis';
import * as profileApi from '@/core/apis/profile.apis';
import type { ArtisanProfile } from '@/core/apis/profile.apis';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import { useCategoryName } from '@/core/composables/useCategoryName';
import SlotList from '@/components/SlotList.vue';

const DISCOUNTS = [0, 5, 10, 15, 20, 25, 30, 40, 50];

const { t } = useI18n();
const { categoryName } = useCategoryName();
const toast = useToastStore();
const categories = ref<NonNullable<ArtisanProfile['categories']>>([]);
const slots = ref<ArtisanSlot[]>([]);
const loading = ref(false);

const pad = (n: number) => String(n).padStart(2, '0');
const isoDate = (d: Date) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;

// The next three hours, or tomorrow morning once the day is over.
function defaultTimes() {
  const now = new Date();
  const start = now.getHours() + 1;
  if (start > 20) {
    now.setDate(now.getDate() + 1);
    return { date: isoDate(now), from: '09:00', to: '12:00' };
  }
  return { date: isoDate(now), from: `${pad(start)}:00`, to: `${pad(start + 3)}:00` };
}

const form = ref({ categoryId: null as number | null, discount: 10, ...defaultTimes() });

const startsAt = computed(() => new Date(`${form.value.date}T${form.value.from}`));
const endsAt = computed(() => new Date(`${form.value.date}T${form.value.to}`));
const validTimes = computed(() => endsAt.value > startsAt.value && endsAt.value > new Date());

onMounted(async () => {
  try {
    const [{ data: cats }, { data: mine }] = await Promise.all([profileApi.getArtisanCategories(), slotApi.mySlots()]);
    categories.value = cats.data ?? [];
    form.value.categoryId = categories.value[0]?.id ?? null;
    slots.value = mine.data ?? [];
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
});

async function publish() {
  loading.value = true;
  try {
    await slotApi.createSlot({
      service_category_id: form.value.categoryId!,
      starts_at: startsAt.value.toISOString(),
      ends_at: endsAt.value.toISOString(),
      discount_percent: form.value.discount,
    });
    toast.show(t('slots.published'));
    const { data } = await slotApi.mySlots();
    slots.value = data.data ?? [];
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    loading.value = false;
  }
}

async function remove(slot: ArtisanSlot) {
  try {
    await slotApi.removeSlot(slot.id);
    slots.value = slots.value.filter((s) => s.id !== slot.id);
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}
</script>

<style scoped>
.hint {
  font-size: 13.5px;
  color: var(--app-ink-soft);
  margin: 0 0 var(--app-space-md);
}

.card {
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md);
  margin-bottom: var(--app-space-lg);
}

.time-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
}

.error {
  margin: var(--app-space-sm) var(--app-space-md) 0;
  font-size: 13px;
  color: var(--ion-color-danger);
}

.section-title {
  font-family: var(--font-display);
  font-size: 15px;
  font-weight: 700;
  color: var(--app-ink);
  margin: 0 0 var(--app-space-sm);
}
</style>
