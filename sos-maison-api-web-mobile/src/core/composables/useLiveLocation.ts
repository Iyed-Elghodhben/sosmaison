import { ref, watch, onUnmounted } from 'vue';
import { Geolocation } from '@capacitor/geolocation';
import { getEcho, joinPresence } from '@/core/services/EchoService';

export interface LivePoint {
  lat: number;
  lng: number;
}

/**
 * While `active()` is true, shares this device's GPS position with the other
 * mission participant and receives theirs — so client and artisan can watch
 * each other move while the artisan is on the way. Nothing is stored; it's
 * live whispers, like call signaling.
 *
 * Uses the mission's *presence* channel, not just the private one: Reverb is
 * configured with `accept_client_events_from => 'members'`, so whispers only
 * relay between presence-channel members (same reason calls join presence).
 */
export function useLiveLocation(missionId: number, active: () => boolean) {
  const self = ref<LivePoint | null>(null);
  const other = ref<LivePoint | null>(null);

  const channelName = `mission.${missionId}`;
  let watchId: string | null = null;
  let channel: ReturnType<typeof joinPresence> | null = null;

  async function start() {
    if (channel || !getEcho()) return;

    channel = joinPresence(channelName);
    channel.listenForWhisper('location', (point: LivePoint) => { other.value = point; });

    try {
      watchId = await Geolocation.watchPosition({ enableHighAccuracy: true }, (position) => {
        if (!position) return;
        self.value = { lat: position.coords.latitude, lng: position.coords.longitude };
        channel?.whisper('location', self.value);
      });
    } catch {
      // No location permission or GPS — we can still show the other person moving.
    }
  }

  async function stop() {
    if (watchId) {
      try { await Geolocation.clearWatch({ id: watchId }); } catch { /* already gone */ }
      watchId = null;
    }
    // Leave only the presence channel; the particulier keeps the private one
    // for mission updates.
    if (channel) {
      getEcho()?.leaveChannel(`presence-${channelName}`);
      channel = null;
    }
    self.value = null;
    other.value = null;
  }

  watch(active, (on) => { if (on) start(); else stop(); }, { immediate: true });
  onUnmounted(stop);

  return { self, other };
}
