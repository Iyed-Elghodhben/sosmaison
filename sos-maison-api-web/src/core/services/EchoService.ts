import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import JwtService from './JwtService';
import i18n from '@/core/plugins/i18n';

(window as unknown as { Pusher: typeof Pusher }).Pusher = Pusher;

let echoInstance: Echo<'reverb'> | null = null;

function apiBase(): string {
  return import.meta.env.VITE_APP_API_URL ?? 'http://127.0.0.1:8787/api/v1';
}

export function connectEcho(): Echo<'reverb'> {
  disconnectEcho();

  const port = Number(import.meta.env.VITE_REVERB_PORT ?? 8080);

  echoInstance = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST ?? '127.0.0.1',
    wsPort: port,
    wssPort: port,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'http') === 'https',
    enabledTransports: ['ws', 'wss'],
    authEndpoint: `${apiBase()}/broadcasting/auth`,
    auth: {
      headers: {
        Authorization: `Bearer ${JwtService.getToken() ?? ''}`,
      },
    },
  });

  return echoInstance;
}

export function disconnectEcho(): void {
  echoInstance?.disconnect();
  echoInstance = null;
}

export function getEcho(): Echo<'reverb'> | null {
  return echoInstance;
}

/**
 * Join a presence channel. Whispers (client events) only relay between presence
 * members on this backend (`accept_client_events_from => 'members'`), so live
 * location sharing and calls both join presence rather than a plain private
 * channel.
 */
export function joinPresence(channelName: string) {
  const echo = getEcho();
  if (! echo) throw new Error(i18n.global.t('common.realtimeUnavailable'));

  return echo.join(channelName);
}

export function getSocketId(): string | undefined {
  try {
    return echoInstance?.socketId();
  } catch {
    return undefined;
  }
}
