<template>
  <div class="live-map-wrap">
    <div ref="mapEl" class="live-map-el" />
    <p v-if="!self && !other" class="live-map-hint">{{ t('missions.detail.live.waiting') }}</p>
  </div>
</template>

<script setup lang="ts">
import { onBeforeUnmount, onMounted, watch, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import type { LivePoint } from '@/core/composables/useLiveLocation';

const { t } = useI18n();

const props = defineProps<{
  self: LivePoint | null;
  other: LivePoint | null;
  selfLabel: string;
  otherLabel: string;
}>();

const DEFAULT_CENTER: [number, number] = [36.8065, 10.1815];
const mapEl = ref<HTMLDivElement>();
let map: L.Map | undefined;
let selfMarker: L.Marker | undefined;
let otherMarker: L.Marker | undefined;

function pin(color: string, label: string): L.DivIcon {
  return L.divIcon({
    className: 'live-pin',
    html: `<div class="live-pin-wrap"><svg width="30" height="30" viewBox="0 0 34 34" xmlns="http://www.w3.org/2000/svg">
      <path d="M17 2c-6.1 0-11 4.9-11 11 0 8.3 11 19 11 19s11-10.7 11-19c0-6.1-4.9-11-11-11z" fill="${color}" stroke="#fff" stroke-width="1.5"/>
      <circle cx="17" cy="13" r="4" fill="#fff"/></svg><span>${label}</span></div>`,
    iconSize: [30, 30],
    iconAnchor: [15, 28],
  });
}

function render() {
  if (!map) return;
  const points: [number, number][] = [];

  if (props.self) {
    const ll: [number, number] = [props.self.lat, props.self.lng];
    selfMarker ??= L.marker(ll, { icon: pin('#2f5d82', props.selfLabel) }).addTo(map);
    selfMarker.setLatLng(ll);
    points.push(ll);
  }
  if (props.other) {
    const ll: [number, number] = [props.other.lat, props.other.lng];
    otherMarker ??= L.marker(ll, { icon: pin('#c5221f', props.otherLabel) }).addTo(map);
    otherMarker.setLatLng(ll);
    points.push(ll);
  }

  if (points.length === 2) {
    map.fitBounds(L.latLngBounds(points).pad(0.4));
  } else if (points.length === 1) {
    map.setView(points[0], Math.max(map.getZoom(), 15));
  }
}

onMounted(() => {
  map = L.map(mapEl.value!, { zoomControl: false }).setView(DEFAULT_CENTER, 13);
  L.control.zoom({ position: 'bottomright' }).addTo(map);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors', maxZoom: 19,
  }).addTo(map);
  requestAnimationFrame(() => { map?.invalidateSize(); render(); });
});

watch(() => [props.self, props.other], render, { deep: true });

onBeforeUnmount(() => { map?.remove(); });
</script>

<style scoped>
.live-map-wrap { margin: var(--app-space-sm) 0; }

.live-map-el {
  width: 100%;
  height: 240px;
  border-radius: var(--app-radius-md);
  overflow: hidden;
  border: 1px solid var(--app-line, #d9dee4);
}

.live-map-hint {
  font-size: 12px;
  color: var(--app-ink-soft);
  text-align: center;
  margin: var(--app-space-xs) 0 0;
}
</style>

<style>
.live-pin-wrap { display: flex; flex-direction: column; align-items: center; }
.live-pin-wrap span {
  margin-top: 1px;
  font-size: 10px;
  font-weight: 700;
  color: var(--app-ink);
  background: rgba(255, 255, 255, 0.85);
  padding: 0 4px;
  border-radius: 6px;
  white-space: nowrap;
}
</style>
