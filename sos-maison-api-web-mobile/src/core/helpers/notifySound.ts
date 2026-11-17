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
