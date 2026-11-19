import { reactive } from 'vue';
import { Capacitor } from '@capacitor/core';
import { LocalNotifications } from '@capacitor/local-notifications';
import BatteryOptimization from './BatteryOptimizationPlugin';
import IncomingCall from './IncomingCallPlugin';
import { CallSession, type CallState } from './CallService';
import * as missionApi from '@/core/apis/mission.apis';
import * as quoteApi from '@/core/apis/quote.apis';

const sessions = new Map<number, CallSession>();

/** missionId -> CallState, reactive so components/overlays can watch it. */
export const callStates = reactive<Record<number, CallState>>({});

const ACTIVE_STATUSES = ['assigned', 'accepted', 'in_progress', 'pending_completion'];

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

async function showIncomingCallNotification(missionId: number) {
  if (!Capacitor.isNativePlatform()) return;
  try {
    await IncomingCall.show({ missionId });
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

export function ensureCallSession(missionId: number, onError?: (message: string) => void): CallSession {
  const existing = sessions.get(missionId);
  if (existing) {
    // Re-point error reporting at the caller that actually cares about it
    // right now (e.g. the mission page the user has open) — the session
    // itself may have been created earlier by a background sync with no
    // onError at all.
    if (onError) existing.setOnError(onError);
    return existing;
  }

  const session = new CallSession(missionId, {
    onStateChange: (s) => {
      callStates[missionId] = s;
      if (s === 'ringing') showIncomingCallNotification(missionId);
      else clearIncomingCallNotification(missionId);
    },
    onError,
  });
  session.listen();
  sessions.set(missionId, session);
  callStates[missionId] = 'idle';
  return session;
}

export function getCallSession(missionId: number): CallSession | undefined {
  return sessions.get(missionId);
}

export function removeCallSession(missionId: number) {
  const session = sessions.get(missionId);
  if (!session) return;
  // Close any live RTCPeerConnection/microphone track before dropping the
  // session — otherwise a call in progress at logout/role-switch time keeps
  // the mic streaming and the connection open with no UI left to end it.
  session.endCall(true);
  session.stopListening();
  sessions.delete(missionId);
  delete callStates[missionId];
  clearIncomingCallNotification(missionId);
}

export function clearAllCallSessions() {
  Array.from(sessions.keys()).forEach(removeCallSession);
}

export function ringingMissionId(): number | null {
  const entry = Object.entries(callStates).find(([, s]) => s === 'ringing');
  return entry ? Number(entry[0]) : null;
}

export function activeMissionId(): number | null {
  const entry = Object.entries(callStates).find(([, s]) => s !== 'idle');
  return entry ? Number(entry[0]) : null;
}

/**
 * Registers a CallSession (so an incoming offer rings from anywhere in the
 * app, not just while the user has that mission's detail page open) for
 * every mission the current user is actively part of. Safe to call
 * repeatedly — existing sessions are left untouched.
 */
export async function syncActiveCallSessions(role: 'artisan' | 'particulier', onError?: (message: string) => void) {
  try {
    if (role === 'particulier') {
      const { data } = await missionApi.myMissions();
      (data.data ?? [])
        .filter((m) => m.assigned_artisan_id && ACTIVE_STATUSES.includes(m.status))
        .forEach((m) => ensureCallSession(m.id, onError));
    } else {
      const { data } = await quoteApi.myQuotes();
      (data.data ?? [])
        .filter((q) => q.status === 'accepted' && q.mission && ACTIVE_STATUSES.includes(q.mission.status))
        .forEach((q) => ensureCallSession(q.mission!.id, onError));
    }
  } catch {
    // best-effort — a failed sync just means the global-ring feature is
    // unavailable until the next successful one, not a fatal error.
  }
}
