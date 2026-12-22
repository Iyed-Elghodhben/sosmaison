import { registerPlugin } from '@capacitor/core';
import type { PluginListenerHandle } from '@capacitor/core';

export interface IncomingCallActionPayload {
  missionId: number;
  artisanId: number;
  accept: boolean;
}

export interface IncomingCallPlugin {
  show(options: { missionId: number; artisanId: number; video: boolean }): Promise<void>;
  cancel(options: { missionId: number }): Promise<void>;
  addListener(
    eventName: 'incomingCallAction',
    listener: (payload: IncomingCallActionPayload) => void
  ): Promise<PluginListenerHandle>;
}

/**
 * Native-only (Android): shows a full-screen-intent notification that
 * launches IncomingCallActivity over the lock screen, like a native phone
 * call. On web this plugin simply doesn't exist — the in-app
 * GlobalCallOverlay already covers that case.
 */
const IncomingCall = registerPlugin<IncomingCallPlugin>('IncomingCall');

export default IncomingCall;
