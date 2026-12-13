<template>
  <span class="status-badge" :style="badgeStyle">{{ label }}</span>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import type { MissionStatus } from '@/core/apis/mission.apis';

const props = defineProps<{ status: MissionStatus }>();
const { t } = useI18n();

const label = computed(() => t(`status.${props.status}`));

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
