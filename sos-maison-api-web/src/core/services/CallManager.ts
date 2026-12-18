import { reactive } from 'vue';
import { CallSession, type CallState } from './CallService';
import * as missionApi from '@/core/apis/mission.apis';
import * as quoteApi from '@/core/apis/quote.apis';

const sessions = new Map<number, CallSession>();

/** missionId -> CallState, reactive so components/overlays can watch it. */
export const callStates = reactive<Record<number, CallState>>({});

const ACTIVE_STATUSES = ['assigned', 'accepted', 'in_progress', 'pending_completion'];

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
