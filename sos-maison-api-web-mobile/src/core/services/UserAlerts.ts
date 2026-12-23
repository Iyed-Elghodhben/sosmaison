import { getEcho } from './EchoService';
import { useAuthStore } from '@/stores/auth';
import { useMissionsStore } from '@/stores/missionsStore';
import { useToastStore } from '@/stores/toastStore';
import { playNotificationSound } from '@/core/helpers/notifySound';
import i18n from '@/core/plugins/i18n';

/** The Echo instance we've already attached to, so a reconnect re-binds once. */
let boundEcho: unknown = null;

/**
 * Listen on the logged-in user's own channel for live alerts — currently just
 * SOS (urgent missions). Safe to call repeatedly; only (re)binds when Echo is
 * freshly connected. This is the same channel FCM push will later target to
 * reach a closed app.
 */
export function listenForUserAlerts(): void {
  const echo = getEcho();
  const auth = useAuthStore();
  if (!echo || !auth.user || boundEcho === echo) return;
  boundEcho = echo;

  echo.private(`user.${auth.user.id}`).listen('.mission.sos', () => {
    playNotificationSound();
    useToastStore().show(i18n.global.t('missions.sos.incoming'), 'warning');
    // Bring the new urgent job into the artisan's list right away.
    if (auth.isArtisan) useMissionsStore().fetchOpen();
  });
}

export function resetUserAlerts(): void {
  boundEcho = null;
}
