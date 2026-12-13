<template>
  <div class="map-wrap">
    <div ref="mapEl" class="map-el" />
    <p class="map-hint">{{ t('artisans.mapHint') }}</p>
  </div>
</template>

<script setup lang="ts">
import { onBeforeUnmount, onMounted, watch, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const { t } = useI18n();

const props = defineProps<{
  lat: number | null;
  lng: number | null;
}>();

const emit = defineEmits<{ 'update:position': [lat: number, lng: number] }>();

const DEFAULT_CENTER: [number, number] = [36.8065, 10.1815]; // Tunis
const mapEl = ref<HTMLDivElement>();
let map: L.Map | undefined;
let marker: L.Marker | undefined;

const pinIcon = L.divIcon({
  className: 'location-pin',
  html: `<svg width="34" height="34" viewBox="0 0 34 34" xmlns="http://www.w3.org/2000/svg">
    <path d="M17 2c-6.1 0-11 4.9-11 11 0 8.3 11 19 11 19s11-10.7 11-19c0-6.1-4.9-11-11-11z"
      fill="#2f5d82" stroke="#ffffff" stroke-width="1.5" />
    <circle cx="17" cy="13" r="4" fill="#ffffff" />
  </svg>`,
  iconSize: [34, 34],
  iconAnchor: [17, 32],
});

function setPosition(lat: number, lng: number) {
  marker?.setLatLng([lat, lng]);
  emit('update:position', lat, lng);
}

onMounted(() => {
  const center: [number, number] = props.lat != null && props.lng != null ? [props.lat, props.lng] : DEFAULT_CENTER;

  map = L.map(mapEl.value!, { zoomControl: false }).setView(center, props.lat != null ? 15 : 12);
  L.control.zoom({ position: 'bottomright' }).addTo(map);

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors',
    maxZoom: 19,
  }).addTo(map);

  marker = L.marker(center, { icon: pinIcon, draggable: true }).addTo(map);
  marker.on('dragend', () => {
    const pos = marker!.getLatLng();
    emit('update:position', pos.lat, pos.lng);
  });

  map.on('click', (e: L.LeafletMouseEvent) => {
    setPosition(e.latlng.lat, e.latlng.lng);
  });

  // Leaflet sizes its tile grid from the container's dimensions at the
  // moment it's created. If this component mounts before its parent page's
  // layout/transition has settled (e.g. while an async GPS lookup is still
  // in flight, as on the artisan-search screen), that initial reading can
  // be wrong and tiles outside it silently never load — setView() alone
  // doesn't fix this, only invalidateSize() does.
  requestAnimationFrame(() => map?.invalidateSize());
});

watch(() => [props.lat, props.lng], ([lat, lng]) => {
  if (lat == null || lng == null || !map || !marker) return;
  map.invalidateSize();
  marker.setLatLng([lat, lng]);
  map.setView([lat, lng], Math.max(map.getZoom(), 15));
});

onBeforeUnmount(() => {
  map?.remove();
});
</script>

<style scoped>
.map-wrap {
  margin: var(--app-space-sm) 0 var(--app-space-md);
}

.map-el {
  width: 100%;
  height: 220px;
  border-radius: var(--app-radius-md);
  overflow: hidden;
  border: 1px solid var(--app-line);
}

.map-hint {
  font-size: 12px;
  color: var(--app-ink-soft);
  text-align: center;
  margin: var(--app-space-xs) 0 0;
}
</style>

<style>
/* Unscoped: targets Leaflet's own DOM, which it builds outside this
   component's scoped-style reach. */
.leaflet-control-zoom a {
  color: var(--app-ink) !important;
}
</style>
