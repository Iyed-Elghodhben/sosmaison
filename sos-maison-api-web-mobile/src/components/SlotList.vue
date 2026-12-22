<template>
  <div class="slot-list">
    <div v-for="s in slots" :key="s.id" class="slot-card">
      <CategoryIcon :slug="s.category.slug" :icon="s.category.icon" />
      <div class="slot-body">
        <strong class="slot-time">{{ slotTime(s) }}</strong>
        <span class="slot-meta">
          <template v-if="!removable">{{ s.artisan.name }} · </template>{{ categoryName(s.category.slug, s.category.name) }}
        </span>
        <span v-if="!removable && (s.artisan.rating_count || s.distance_km !== null)" class="slot-meta">
          <template v-if="s.artisan.rating_count"><ion-icon :icon="star" /> {{ s.artisan.rating_avg }}</template>
          <template v-if="s.artisan.rating_count && s.distance_km !== null"> · </template>
          <template v-if="s.distance_km !== null">{{ t('missions.detail.quoteDistance', { km: s.distance_km }) }}</template>
        </span>
      </div>
      <div class="slot-side">
        <span v-if="s.discount_percent" class="slot-discount">-{{ s.discount_percent }}%</span>
        <ion-button v-if="removable" size="small" fill="clear" color="danger" @click="$emit('remove', s)">{{ t('home.remove') }}</ion-button>
        <ion-button v-else size="small" @click="contact(s)">{{ t('home.contact') }}</ion-button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { IonButton, IonIcon } from '@ionic/vue';
import { star } from 'ionicons/icons';
import type { ArtisanSlot, SlotLocation } from '@/core/apis/slot.apis';
import { useCategoryName } from '@/core/composables/useCategoryName';
import { useSlotTime } from '@/core/composables/useSlotTime';
import CategoryIcon from '@/components/CategoryIcon.vue';

// `removable` is the artisan's own list; otherwise a client can contact them.
const props = defineProps<{ slots: ArtisanSlot[]; location?: SlotLocation | null; removable?: boolean }>();
defineEmits<{ remove: [slot: ArtisanSlot] }>();

const { t } = useI18n();
const { categoryName } = useCategoryName();
const { slotTime } = useSlotTime();
const router = useRouter();

function contact(s: ArtisanSlot) {
  const query: Record<string, string> = {
    category_id: String(s.category.id),
    artisan_id: String(s.artisan.id),
    artisan_name: s.artisan.name,
    slot_id: String(s.id),
    slot_label: slotTime(s) + (s.discount_percent ? ` · -${s.discount_percent}%` : ''),
  };
  if (props.location) {
    query.lat = String(props.location.lat);
    query.lng = String(props.location.lng);
    if (props.location.address) query.address = props.location.address;
  }
  router.push({ path: '/missions/post', query });
}
</script>

<style scoped>
.slot-list {
  display: flex;
  flex-direction: column;
  gap: var(--app-space-sm);
}

.slot-card {
  display: flex;
  align-items: center;
  gap: var(--app-space-md);
  background: var(--app-surface);
  border-radius: var(--app-radius-md);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-sm) var(--app-space-md);
}

.slot-body {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 1px;
}

.slot-time {
  font-size: 14px;
  color: var(--app-ink);
}

.slot-meta {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 12.5px;
  color: var(--app-ink-soft);
}

.slot-meta ion-icon {
  color: var(--ion-color-secondary);
}

.slot-side {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 2px;
  flex: none;
}

.slot-discount {
  padding: 2px 8px;
  border-radius: 999px;
  background: var(--status-completed-bg);
  color: var(--status-completed-fg);
  font-family: var(--font-mono);
  font-size: 12px;
  font-weight: 700;
}
</style>
