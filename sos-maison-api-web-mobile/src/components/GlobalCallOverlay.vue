<template>
  <!-- Video call, connected: full screen -->
  <div v-if="call && call.video && call.state === 'in-call'" class="video-call">
    <video v-show="call.remoteCameraOn" class="video-call__remote" autoplay playsinline muted :srcObject.prop="call.remoteStream" />
    <p v-if="!call.remoteCameraOn" class="video-call__placeholder">
      <ion-icon :icon="videocamOffOutline" />
      {{ t('call.remoteCameraOff') }}
    </p>
    <video v-show="call.cameraOn" class="video-call__local" autoplay playsinline muted :srcObject.prop="call.localStream" />
    <div class="video-call__controls">
      <button type="button" :class="{ off: !call.micOn }" :aria-label="t('call.toggleMic')" @click="session()?.toggleMic()">
        <ion-icon :icon="call.micOn ? micOutline : micOffOutline" />
      </button>
      <button type="button" :class="{ off: !call.cameraOn }" :aria-label="t('call.toggleCamera')" @click="session()?.toggleCamera()">
        <ion-icon :icon="call.cameraOn ? videocamOutline : videocamOffOutline" />
      </button>
      <button v-if="call.cameraOn" type="button" :aria-label="t('call.flipCamera')" @click="session()?.flipCamera()">
        <ion-icon :icon="cameraReverseOutline" />
      </button>
      <button type="button" class="hangup" :aria-label="t('call.hangup')" @click="hangup">
        <ion-icon :icon="callOutline" />
      </button>
    </div>
  </div>

  <div v-else-if="call" class="global-call-overlay" :class="`global-call-overlay--${call.state}`">
    <ion-icon :icon="call.video ? videocamOutline : callOutline" />
    <span class="global-call-overlay__text">{{ statusText }}</span>
    <template v-if="call.state === 'calling'">
      <ion-button fill="clear" size="small" color="light" @click="hangup">{{ t('call.cancel') }}</ion-button>
    </template>
    <template v-else-if="call.state === 'ringing'">
      <ion-button fill="clear" size="small" color="danger" @click="decline">{{ t('call.decline') }}</ion-button>
      <ion-button fill="clear" size="small" color="success" @click="accept">{{ t('call.accept') }}</ion-button>
    </template>
    <template v-else-if="call.state === 'in-call'">
      <ion-button fill="clear" size="small" color="light" @click="hangup">{{ t('call.hangup') }}</ion-button>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed, watch } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { IonIcon, IonButton } from '@ionic/vue';
import {
  callOutline, videocamOutline, videocamOffOutline, micOutline, micOffOutline, cameraReverseOutline,
} from 'ionicons/icons';
import { activeCall, getCallSession } from '@/core/services/CallManager';
import { startIncomingRingtone, startOutgoingRingback, stopRingtone } from '@/core/helpers/notifySound';

const router = useRouter();
const route = useRoute();
const { t } = useI18n();

const call = computed(() => activeCall());

const statusText = computed(() => {
  switch (call.value?.state) {
    case 'calling':
      return t('call.calling');
    case 'ringing':
      return t(call.value.video ? 'call.ringingVideo' : 'call.ringing');
    case 'in-call':
      return t('call.inCall');
    default:
      return '';
  }
});

watch(() => call.value?.state, (s) => {
  if (s === 'calling') startOutgoingRingback();
  else if (s === 'ringing') startIncomingRingtone();
  else stopRingtone();
});

// The phone going to sleep would cut the camera mid-call.
let wakeLock: { release: () => Promise<void> } | null = null;
watch(() => call.value?.video && call.value.state === 'in-call', async (on) => {
  try {
    if (on) wakeLock = await (navigator as any).wakeLock?.request('screen') ?? null;
    else {
      await wakeLock?.release();
      wakeLock = null;
    }
  } catch {
    // Not supported everywhere — the call itself still works.
  }
});

function session() {
  return call.value ? getCallSession(call.value.missionId, call.value.artisanId) : undefined;
}

function accept() {
  const id = call.value?.missionId;
  session()?.acceptCall();
  if (id && route.path !== `/missions/${id}`) router.push(`/missions/${id}`);
}

function decline() {
  session()?.declineCall();
}

function hangup() {
  session()?.endCall(true);
}
</script>

<style scoped>
.global-call-overlay {
  position: fixed;
  top: calc(env(safe-area-inset-top, 0px) + 8px);
  left: 12px;
  right: 12px;
  z-index: 9999;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  border-radius: var(--app-radius-md);
  background: var(--ion-color-primary-shade);
  color: #fff;
  box-shadow: 0 6px 20px rgba(28, 43, 58, 0.3);
}

.global-call-overlay__text {
  flex: 1;
  font-weight: 600;
  font-size: 0.95rem;
}

.global-call-overlay--ringing {
  background: var(--app-brass);
}

.video-call {
  position: fixed;
  inset: 0;
  z-index: 9999;
  background: #10181f;
}

.video-call__remote {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.video-call__placeholder {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 10px;
  margin: 0;
  color: rgba(255, 255, 255, 0.75);
  font-size: 14px;
}

.video-call__placeholder ion-icon {
  font-size: 40px;
}

.video-call__local {
  position: absolute;
  top: calc(env(safe-area-inset-top, 0px) + 16px);
  inset-inline-end: 16px;
  width: 104px;
  height: 140px;
  object-fit: cover;
  border-radius: var(--app-radius-md);
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.45);
  background: #000;
}

.video-call__controls {
  position: absolute;
  left: 0;
  right: 0;
  bottom: calc(env(safe-area-inset-bottom, 0px) + 28px);
  display: flex;
  justify-content: center;
  gap: 16px;
}

.video-call__controls button {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 56px;
  height: 56px;
  border: none;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.2);
  color: #fff;
  font-size: 24px;
}

.video-call__controls button.off {
  background: #fff;
  color: #10181f;
}

.video-call__controls button.hangup {
  background: var(--ion-color-danger);
  color: #fff;
}

.video-call__controls button.hangup ion-icon {
  transform: rotate(135deg);
}
</style>
