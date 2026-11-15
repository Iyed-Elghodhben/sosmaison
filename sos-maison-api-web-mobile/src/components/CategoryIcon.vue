<template>
  <span class="category-chip" :style="chipStyle">
    <ion-icon :icon="iconComponent" />
    <span v-if="showLabel && label" class="category-chip-label">{{ label }}</span>
  </span>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { IonIcon } from '@ionic/vue';
import { waterOutline, flashOutline, leafOutline, sparklesOutline, hammerOutline, constructOutline } from 'ionicons/icons';

const props = withDefaults(
  defineProps<{
    slug?: string | null;
    icon?: string | null;
    label?: string | null;
    showLabel?: boolean;
  }>(),
  { showLabel: false }
);

const ICONS: Record<string, string> = {
  water: waterOutline,
  flash: flashOutline,
  leaf: leafOutline,
  sparkles: sparklesOutline,
  hammer: hammerOutline,
};

const iconComponent = computed(() => (props.icon && ICONS[props.icon]) || constructOutline);

const chipStyle = computed(() => {
  const slug = props.slug ?? 'default';
  return {
    '--chip-bg': `var(--category-${slug}-bg, #eef1f0)`,
    '--chip-fg': `var(--category-${slug}-fg, var(--app-ink-soft))`,
  };
});
</script>

<style scoped>
.category-chip {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 7px 10px;
  border-radius: var(--app-radius-sm);
  background: var(--chip-bg);
  color: var(--chip-fg);
  font-size: 13px;
  font-weight: 600;
  line-height: 1;
}

.category-chip ion-icon {
  font-size: 16px;
}

.category-chip-label {
  white-space: nowrap;
}
</style>
