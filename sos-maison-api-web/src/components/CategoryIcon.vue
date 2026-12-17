<template>
  <span class="category-chip" :style="chipStyle">
    <ion-icon :icon="iconComponent" />
    <span v-if="showLabel && displayLabel" class="category-chip-label">{{ displayLabel }}</span>
  </span>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { IonIcon } from '@ionic/vue';
import {
  waterOutline, flashOutline, leafOutline, sparklesOutline, hammerOutline, constructOutline,
  carOutline, bicycleOutline, snowOutline, shieldOutline, colorPaletteOutline, businessOutline,
  restaurantOutline, buildOutline, schoolOutline, flameOutline, medkitOutline, desktopOutline,
  shirtOutline, cutOutline, wifiOutline, peopleOutline, cubeOutline, cameraOutline,
} from 'ionicons/icons';

const { t, te } = useI18n();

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
  car: carOutline,
  bicycle: bicycleOutline,
  snow: snowOutline,
  shield: shieldOutline,
  'color-palette': colorPaletteOutline,
  business: businessOutline,
  restaurant: restaurantOutline,
  build: buildOutline,
  school: schoolOutline,
  flame: flameOutline,
  medkit: medkitOutline,
  desktop: desktopOutline,
  shirt: shirtOutline,
  cut: cutOutline,
  wifi: wifiOutline,
  people: peopleOutline,
  cube: cubeOutline,
  camera: cameraOutline,
};

const iconComponent = computed(() => (props.icon && ICONS[props.icon]) || constructOutline);

// Category names are seeded in French on the backend; a slug-keyed
// translation takes priority so the label follows the app's language,
// falling back to whatever the API sent for any category we don't know.
const displayLabel = computed(() => {
  const key = `categories.${props.slug}`;
  return props.slug && te(key) ? t(key) : props.label;
});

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
