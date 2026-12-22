import { shallowReactive } from 'vue';
import { Capacitor } from '@capacitor/core';
import { LocalNotifications } from '@capacitor/local-notifications';
import BatteryOptimization from './BatteryOptimizationPlugin';
import IncomingCall from './IncomingCallPlugin';
import { CallSession, type CallInfo } from './CallService';
import * as messageApi from '@/core/apis/message.apis';
import { useAuthStore } from '@/stores/auth';

const sessions = new Map<string, CallSession>();

const callKey = (missionId: number, artisanId: number) => `${missionId}:${artisanId}`;

/** One entry per thread, replaced on every change so the UI can watch it. */
export const calls = shallowReactive<Record<string, CallInfo>>({});

let notificationsPermissionRequested = false;

/**
 * Must be called while the app is in the foreground (e.g. right after
 * login, or at boot on session restore) — Android silently refuses to even
 * show the POST_NOTIFICATIONS prompt for a backgrounded app, so asking for
 * it reactively (only when a call first rings) can permanently end up
 * denied with no dialog ever shown if that first ring happens to arrive
 * while the user is on another app.
 */
export async function ensureNotificationPermission() {
  if (!Capacitor.isNativePlatform() || notificationsPermissionRequested) return;
  notificationsPermissionRequested = true;
  try {
    const { display } = await LocalNotifications.checkPermissions();
    if (display !== 'granted') await LocalNotifications.requestPermissions();
  } catch {
    // Permission API unavailable (e.g. web) — notifications just won't show.
  }
}

let batteryExemptionRequested = false;

/**
 * Same call-site requirement as ensureNotificationPermission — must run
 * while the app is foregrounded, since it launches a system settings
 * screen. Without this, some OEM skins throttle the WebView's JS hard
 * enough while backgrounded that the incoming-call notification never
 * fires at all (confirmed: zero Capacitor bridge activity in logcat during
 * a failed attempt, while other apps still got background execution).
 */
export async function ensureBatteryOptimizationExemption() {
  if (!Capacitor.isNativePlatform() || batteryExemptionRequested) return;
  batteryExemptionRequested = true;
  try {
    const { ignoring } = await BatteryOptimization.isIgnoringBatteryOptimizations();
    if (!ignoring) await BatteryOptimization.requestIgnoreBatteryOptimizations();
  } catch {
    // Plugin unavailable (e.g. web) — background reliability just won't improve.
  }
}

async function showIncomingCallNotification({ missionId, artisanId, video }: CallInfo) {
  if (!Capacitor.isNativePlatform()) return;
  try {
    await IncomingCall.show({ missionId, artisanId, video });
  } catch {
    // Best-effort — the in-app overlay + ringtone are still the source of truth.
  }
}

async function clearIncomingCallNotification(missionId: number) {
  if (!Capacitor.isNativePlatform()) return;
  try {
    await IncomingCall.cancel({ missionId });
  } catch {
    // Nothing to clean up if it was never shown.
  }
}

interface CallSessionOptions {
  onError?: (message: string) => void;
  /** False while only this side may start the call. */
  canReceive?: boolean;
}

export function ensureCallSession(missionId: number, artisanId: number, options: CallSessionOptions = {}): CallSession {
  const key = callKey(missionId, artisanId);
  const existing = sessions.get(key);
  if (existing) {
    // Re-point error reporting at the caller that actually cares about it
    // right now (e.g. the mission page the user has open) — the session
    // itself may have been created earlier by a background sync with no
    // onError at all.
    if (options.onError) existing.setOnError(options.onError);
    if (options.canReceive !== undefined) existing.canReceive = options.canReceive;
    return existing;
  }

  const facing = useAuthStore().user?.id === artisanId ? 'user' : 'environment';
  const session = new CallSession(missionId, artisanId, facing, options.canReceive ?? true, {
    onChange: (info) => {
      if (info.state !== calls[key]?.state) {
        if (info.state === 'ringing') showIncomingCallNotification(info);
        else clearIncomingCallNotification(missionId);
      }
      calls[key] = info;
    },
    isBusy: () => Object.entries(calls).some(([k, c]) => k !== key && c.state !== 'idle'),
    onError: options.onError,
  });
  session.listen();
  sessions.set(key, session);
  return session;
}

export function getCallSession(missionId: number, artisanId: number): CallSession | undefined {
  return sessions.get(callKey(missionId, artisanId));
}

function removeCallSession(key: string) {
  const session = sessions.get(key);
  if (!session) return;
  // Close any live RTCPeerConnection/microphone track before dropping the
  // session — otherwise a call in progress at logout/role-switch time keeps
  // the mic streaming and the connection open with no UI left to end it.
  session.endCall(true);
  session.stopListening();
  sessions.delete(key);
  delete calls[key];
  clearIncomingCallNotification(session.missionId);
}

/** Drops a mission's sessions with artisans who no longer have a thread. */
export function keepCallSessions(missionId: number, artisanIds: number[]) {
  sessions.forEach((session, key) => {
    if (session.missionId === missionId && !artisanIds.includes(session.artisanId)) removeCallSession(key);
  });
}

export function clearAllCallSessions() {
  Array.from(sessions.keys()).forEach(removeCallSession);
}

export function activeCall(): CallInfo | null {
  return Object.values(calls).find((c) => c.state !== 'idle') ?? null;
}

/**
 * Registers a CallSession (so an incoming offer rings from anywhere in the
 * app, not just while the user has that mission's detail page open) for
 * every thread the current user can be called on. Safe to call
 * repeatedly — existing sessions are left untouched.
 */
export async function syncActiveCallSessions() {
  try {
    const { data } = await messageApi.callableThreads();
    (data.data ?? []).forEach((thread) => ensureCallSession(thread.mission_id, thread.artisan_id));
  } catch {
    // best-effort — a failed sync just means the global-ring feature is
    // unavailable until the next successful one, not a fatal error.
  }
}
