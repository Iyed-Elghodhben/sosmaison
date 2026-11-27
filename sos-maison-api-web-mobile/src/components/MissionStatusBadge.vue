<template>
  <span class="status-badge" :style="badgeStyle">{{ label }}</span>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import type { MissionStatus } from '@/core/apis/mission.apis';

const props = defineProps<{ status: MissionStatus }>();

const LABELS: Record<MissionStatus, string> = {
  open: 'Ouverte',
  assigned: 'Devis accepté',
  accepted: 'Confirmée',
  in_progress: 'En cours',
  pending_completion: 'En attente',
  completed: 'Terminée',
  reviewed: 'Clôturée',
  cancelled: 'Annulée',
};

const label = computed(() => LABELS[props.status] ?? props.status);

const badgeStyle = computed(() => ({
  '--badge-bg': `var(--status-${props.status}-bg, #f1f2f4)`,
  '--badge-fg': `var(--status-${props.status}-fg, var(--app-ink-soft))`,
}));
</script>

<style scoped>
.status-badge {
  display: inline-flex;
  align-items: center;
  padding: 4px 10px;
  border-radius: 999px;
  background: var(--badge-bg);
  color: var(--badge-fg);
  font-family: var(--font-mono);
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 0.01em;
  white-space: nowrap;
}
</style>
