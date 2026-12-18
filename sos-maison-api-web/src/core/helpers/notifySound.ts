let sharedContext: AudioContext | null = null;

/**
 * Short two-tone chime, synthesized via Web Audio instead of shipping an
 * audio asset. Used to get the other participant's attention when a
 * real-time mission update arrives while the app is in the foreground.
 */
export function playNotificationSound(): void {
  try {
    sharedContext ??= new AudioContext();
    const ctx = sharedContext;
    const now = ctx.currentTime;

    [880, 1320].forEach((freq, i) => {
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.frequency.value = freq;
      osc.type = 'sine';

      const start = now + i * 0.12;
      gain.gain.setValueAtTime(0, start);
      gain.gain.linearRampToValueAtTime(0.2, start + 0.02);
      gain.gain.exponentialRampToValueAtTime(0.001, start + 0.18);

      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start(start);
      osc.stop(start + 0.2);
    });
  } catch {
    // Web Audio unavailable or blocked (e.g. no user gesture yet) — silently skip.
  }
}

let ringContext: AudioContext | null = null;
let ringIntervalHandle: number | null = null;

function playRingTone(ctx: AudioContext, freq: number, start: number, duration: number, volume: number) {
  const osc = ctx.createOscillator();
  const gain = ctx.createGain();
  osc.frequency.value = freq;
  osc.type = 'sine';
  gain.gain.setValueAtTime(0, start);
  gain.gain.linearRampToValueAtTime(volume, start + 0.02);
  gain.gain.setValueAtTime(volume, Math.max(start + 0.02, start + duration - 0.05));
  gain.gain.linearRampToValueAtTime(0, start + duration);
  osc.connect(gain);
  gain.connect(ctx.destination);
  osc.start(start);
  osc.stop(start + duration);
}

/** Incoming-call ringtone (callee side) — classic double-ring burst, repeats every 2s. */
export function startIncomingRingtone(): void {
  stopRingtone();
  try {
    ringContext ??= new AudioContext();
    const ctx = ringContext;
    const cycle = () => {
      const now = ctx.currentTime;
      [0, 0.5].forEach((offset) => {
        playRingTone(ctx, 480, now + offset, 0.4, 0.18);
        playRingTone(ctx, 440, now + offset, 0.4, 0.18);
      });
    };
    cycle();
    ringIntervalHandle = window.setInterval(cycle, 2000);
  } catch {
    // Web Audio unavailable or blocked — silently skip.
  }
}

/** Outgoing-call ringback (caller side) — single slow pulse, repeats every 3s. */
export function startOutgoingRingback(): void {
  stopRingtone();
  try {
    ringContext ??= new AudioContext();
    const ctx = ringContext;
    const cycle = () => playRingTone(ctx, 425, ctx.currentTime, 1.0, 0.14);
    cycle();
    ringIntervalHandle = window.setInterval(cycle, 3000);
  } catch {
    // Web Audio unavailable or blocked — silently skip.
  }
}

export function stopRingtone(): void {
  if (ringIntervalHandle !== null) {
    clearInterval(ringIntervalHandle);
    ringIntervalHandle = null;
  }
}
