<template>
  <div v-if="missionId !== null" class="global-call-overlay" :class="`global-call-overlay--${state}`">
    <ion-icon :icon="callOutline" />
    <span class="global-call-overlay__text">{{ statusText }}</span>
    <template v-if="state === 'calling'">
      <ion-button fill="clear" size="small" color="light" @click="hangup">Annuler</ion-button>
    </template>
    <template v-else-if="state === 'ringing'">
      <ion-button fill="clear" size="small" color="danger" @click="decline">Refuser</ion-button>
      <ion-button fill="clear" size="small" color="success" @click="accept">Accepter</ion-button>
    </template>
    <template v-else-if="state === 'in-call'">
      <ion-button fill="clear" size="small" color="light" @click="hangup">Raccrocher</ion-button>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed, watch } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { IonIcon, IonButton } from '@ionic/vue';
import { callOutline } from 'ionicons/icons';
import { callStates, getCallSession, activeMissionId } from '@/core/services/CallManager';
import { startIncomingRingtone, startOutgoingRingback, stopRingtone } from '@/core/helpers/notifySound';

const router = useRouter();
const route = useRoute();

const missionId = computed(() => activeMissionId());
const state = computed(() => (missionId.value !== null ? callStates[missionId.value] : 'idle'));

const statusText = computed(() => {
  switch (state.value) {
    case 'calling':
      return 'Appel en cours...';
    case 'ringing':
      return 'Appel entrant';
    case 'in-call':
      return 'En appel';
    default:
      return '';
  }
});

watch(state, (s) => {
  if (s === 'calling') startOutgoingRingback();
  else if (s === 'ringing') startIncomingRingtone();
  else stopRingtone();
});

function navigateToMissionIfElsewhere() {
  const id = missionId.value;
  if (id !== null && route.path !== `/missions/${id}`) {
    router.push(`/missions/${id}`);
  }
}

function accept() {
  const id = missionId.value;
  if (id === null) return;
  getCallSession(id)?.acceptCall();
  navigateToMissionIfElsewhere();
}

function decline() {
  const id = missionId.value;
  if (id === null) return;
  getCallSession(id)?.declineCall();
}

function hangup() {
  const id = missionId.value;
  if (id === null) return;
  getCallSession(id)?.endCall(true);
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
</style>
