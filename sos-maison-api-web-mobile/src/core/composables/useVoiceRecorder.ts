import { onUnmounted, ref } from 'vue';

export const MAX_SECONDS = 60;

/**
 * Records one short voice message. `onRecorded` gets the file when the user
 * stops, or by itself at the time limit; never after cancel().
 */
export function useVoiceRecorder(onRecorded: (voice: File) => void) {
  const supported = !!navigator.mediaDevices?.getUserMedia && 'MediaRecorder' in window;
  const recording = ref(false);
  const seconds = ref(0);

  let recorder: MediaRecorder | null = null;
  let stream: MediaStream | null = null;
  let timer: ReturnType<typeof setInterval> | undefined;
  /** Bumped by cancel(), so a permission prompt answered too late starts nothing. */
  let attempt = 0;

  function release() {
    clearInterval(timer);
    stream?.getTracks().forEach((track) => track.stop());
    stream = null;
    recorder = null;
    recording.value = false;
  }

  /** Rejects when the microphone is refused or busy. */
  async function start() {
    if (recording.value) return;
    const current = ++attempt;
    const opened = await navigator.mediaDevices.getUserMedia({ audio: true });
    if (current !== attempt) {
      opened.getTracks().forEach((track) => track.stop());
      return;
    }

    stream = opened;
    recorder = new MediaRecorder(stream, { audioBitsPerSecond: 32_000 });
    const chunks: Blob[] = [];
    recorder.ondataavailable = (event) => chunks.push(event.data);
    recorder.onstop = () => {
      const type = chunks[0]?.type.split(';')[0] || 'audio/webm';
      const spokenSeconds = seconds.value;
      release();
      // Under a second is a mis-tap.
      if (current === attempt && spokenSeconds >= 1) {
        onRecorded(new File(chunks, `voice.${type.split('/')[1]}`, { type }));
      }
    };

    seconds.value = 0;
    recorder.start();
    recording.value = true;
    timer = setInterval(() => {
      seconds.value += 1;
      if (seconds.value >= MAX_SECONDS) stop();
    }, 1000);
  }

  function stop() {
    if (recorder?.state === 'recording') recorder.stop();
  }

  function cancel() {
    attempt += 1;
    stop();
  }

  onUnmounted(cancel);

  return { supported, recording, seconds, start, stop, cancel };
}
