<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-buttons slot="start"><ion-back-button default-href="/" /></ion-buttons>
        <ion-title>Mission #{{ missionId }}</ion-title>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding" v-if="mission">
      <div class="card mission-head">
        <div class="mission-head-top">
          <CategoryIcon :slug="mission.service_category?.slug" :icon="mission.service_category?.icon" />
          <MissionStatusBadge :status="mission.status" />
        </div>
        <h2>{{ mission.service_category?.name }}</h2>
        <p class="mission-description">{{ mission.description }}</p>
        <p class="mission-pricing">{{ mission.pricing_type === 'hourly' ? 'Taux horaire' : 'Forfait' }}</p>
        <p v-if="mission.final_amount !== null" class="mission-amount">Montant final : {{ mission.final_amount }} DT</p>
      </div>

      <!-- Live timer, in progress -->
      <div v-if="mission.status === 'in_progress'" class="timer-card">
        <p class="timer-label">Compteur en cours</p>
        <p class="timer-value">{{ elapsed }}</p>
        <ion-button v-if="isParticulier" expand="block" color="light" @click="act(missions.end)">Terminer la mission</ion-button>
      </div>

      <!-- Particulier: pending quotes to pick from -->
      <div v-if="isParticulier && mission.status === 'open'" class="section">
        <h3 class="section-title">Devis reçus</h3>
        <div class="quote-list">
          <div v-for="q in pendingQuotes" :key="q.id" class="quote-item">
            <div class="quote-item-avatar"><ion-icon :icon="personCircleOutline" /></div>
            <div class="quote-item-body">
              <h4>{{ q.artisan?.name }}</h4>
              <p class="quote-item-amount">
                <template v-if="q.amount">{{ q.amount }} DT</template>
                <template v-else-if="q.proposed_hourly_rate">{{ q.proposed_hourly_rate }} DT/h</template>
              </p>
              <p v-if="q.message" class="quote-item-message">{{ q.message }}</p>
            </div>
            <ion-button size="small" @click="accept(q.id)">Choisir</ion-button>
          </div>
        </div>
        <EmptyState v-if="!pendingQuotes.length" :icon="timeOutline" title="En attente de devis" subtitle="Les artisans de votre zone verront la mission sous peu." />
        <ion-button expand="block" color="danger" fill="outline" class="ion-margin-top" @click="cancel">Annuler la mission</ion-button>
      </div>

      <!-- Artisan: submit a quote -->
      <div v-if="isArtisan && mission.status === 'open' && !myQuote" class="card section">
        <h3 class="section-title">Envoyer un devis</h3>
        <ion-item v-if="mission.pricing_type === 'fixed'" lines="full">
          <ion-label position="stacked">Montant (DT)</ion-label>
          <ion-input v-model.number="quoteForm.amount" type="number" />
        </ion-item>
        <ion-item v-else lines="full">
          <ion-label position="stacked">Taux horaire proposé (DT/h)</ion-label>
          <ion-input v-model.number="quoteForm.proposed_hourly_rate" type="number" />
        </ion-item>
        <ion-item lines="none">
          <ion-label position="stacked">Message</ion-label>
          <ion-textarea v-model="quoteForm.message" placeholder="Disponibilités, expérience..." />
        </ion-item>
        <ion-button expand="block" class="ion-margin-top" @click="submitQuote">Envoyer le devis</ion-button>
      </div>
      <div v-else-if="isArtisan && mission.status === 'open' && myQuote" class="info-banner">
        <ion-icon :icon="timeOutline" />
        Devis envoyé, en attente de réponse du particulier.
      </div>

      <!-- Artisan: accept/decline assignment -->
      <div v-if="isArtisan && mission.status === 'assigned' && mission.assigned_artisan_id === authId" class="card section">
        <p class="section-hint">Vous avez été choisi pour cette mission.</p>
        <ion-button expand="block" @click="act(missions.acceptAssignment)">Accepter</ion-button>
        <ion-button expand="block" color="danger" fill="outline" @click="act(missions.declineAssignment)">Refuser</ion-button>
      </div>

      <!-- Artisan: start timer (hourly, accepted) -->
      <div v-if="isArtisan && mission.status === 'accepted' && mission.pricing_type === 'hourly'">
        <ion-button expand="block" @click="act(missions.startTimer)">
          <ion-icon slot="start" :icon="playOutline" />
          Démarrer le compteur
        </ion-button>
      </div>

      <!-- Particulier: end an accepted fixed mission -->
      <div v-if="isParticulier && mission.status === 'accepted' && mission.pricing_type === 'fixed'">
        <ion-button expand="block" @click="act(missions.end)">Terminer la mission</ion-button>
      </div>

      <!-- Artisan: submit final amount (fixed, pending_completion) -->
      <div v-if="isArtisan && mission.status === 'pending_completion' && mission.final_amount_proposed === null" class="card section">
        <ion-item lines="none">
          <ion-label position="stacked">Montant final (DT)</ion-label>
          <ion-input v-model.number="finalAmount" type="number" />
        </ion-item>
        <ion-button expand="block" class="ion-margin-top" @click="submitAmount">Envoyer le montant</ion-button>
      </div>

      <!-- Particulier: confirm final amount (fixed, pending_completion) -->
      <div v-if="isParticulier && mission.status === 'pending_completion' && mission.final_amount_proposed !== null" class="info-banner info-banner--amount">
        L'artisan propose <strong>{{ mission.final_amount_proposed }} DT</strong>
        <ion-button expand="block" class="ion-margin-top" @click="act(missions.confirmAmount)">Confirmer le montant</ion-button>
      </div>

      <!-- Review CTA -->
      <ion-button
        v-if="mission.status === 'completed'"
        expand="block"
        color="primary"
        :router-link="`/missions/${missionId}/review`"
      >
        <ion-icon slot="start" :icon="starOutline" />
        Laisser un avis
      </ion-button>

      <!-- Voice call -->
      <div v-if="mission.assigned_artisan_id" class="call-banner" :class="`call-banner--${callState}`">
        <template v-if="callState === 'idle'">
          <ion-button fill="clear" @click="startCall">
            <ion-icon slot="start" :icon="callOutline" />
            Appeler
          </ion-button>
        </template>
        <template v-else-if="callState === 'calling'">
          <ion-icon :icon="callOutline" />
          <span>Appel en cours...</span>
          <ion-button fill="clear" color="danger" @click="hangup">Annuler</ion-button>
        </template>
        <template v-else-if="callState === 'ringing'">
          <ion-icon :icon="callOutline" />
          <span>Appel entrant</span>
          <ion-button fill="clear" color="danger" @click="declineCall">Refuser</ion-button>
          <ion-button fill="clear" color="success" @click="acceptCall">Accepter</ion-button>
        </template>
        <template v-else-if="callState === 'in-call'">
          <ion-icon :icon="callOutline" />
          <span>En appel</span>
          <ion-button fill="clear" color="danger" @click="hangup">Raccrocher</ion-button>
        </template>
      </div>

      <!-- Messaging -->
      <div v-if="mission.assigned_artisan_id" class="section">
        <h3 class="section-title">Messages</h3>
        <div class="chat">
          <div
            v-for="m in messages"
            :key="m.id"
            class="chat-bubble"
            :class="m.sender_id === authId ? 'chat-bubble--mine' : 'chat-bubble--theirs'"
          >
            {{ m.body }}
          </div>
        </div>
        <div class="chat-input">
          <ion-input v-model="newMessage" placeholder="Votre message" @keyup.enter="sendMessage" />
          <ion-button fill="clear" @click="sendMessage">
            <ion-icon slot="icon-only" :icon="sendOutline" />
          </ion-button>
        </div>
      </div>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { useRoute } from 'vue-router';
import {
  IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonBackButton, IonContent,
  IonItem, IonLabel, IonInput, IonTextarea, IonButton, IonIcon,
} from '@ionic/vue';
import { personCircleOutline, timeOutline, playOutline, starOutline, sendOutline, callOutline } from 'ionicons/icons';
import { useMissionsStore } from '@/stores/missionsStore';
import { useQuotesStore } from '@/stores/quotesStore';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import * as messageApi from '@/core/apis/message.apis';
import type { Message } from '@/core/apis/message.apis';
import { getEcho } from '@/core/services/EchoService';
import { CallSession, type CallState } from '@/core/services/CallService';
import CategoryIcon from '@/components/CategoryIcon.vue';
import MissionStatusBadge from '@/components/MissionStatusBadge.vue';
import EmptyState from '@/components/EmptyState.vue';

const route = useRoute();
const missionId = Number(route.params.id);
const missions = useMissionsStore();
const quotes = useQuotesStore();
const auth = useAuthStore();
const toast = useToastStore();

const mission = computed(() => missions.current);
const isArtisan = computed(() => auth.isArtisan);
const isParticulier = computed(() => auth.isParticulier);
const authId = computed(() => auth.user?.id);

const pendingQuotes = computed(() => (mission.value?.quotes ?? []).filter((q) => q.status === 'pending'));
const myQuote = computed(() => (mission.value?.quotes ?? []).find((q) => q.artisan_id === authId.value));

const quoteForm = ref({ amount: undefined as number | undefined, proposed_hourly_rate: undefined as number | undefined, message: '' });
const finalAmount = ref<number | undefined>();
const messages = ref<Message[]>([]);
const newMessage = ref('');
const elapsed = ref('00:00:00');
let timerHandle: number | undefined;
let channelSubscribed = false;

const callState = ref<CallState>('idle');
const callSession = new CallSession(missionId, {
  onStateChange: (s) => (callState.value = s),
  onError: (msg) => toast.show(msg, 'danger'),
});

async function load() {
  await missions.fetchOne(missionId);
  if (mission.value?.assigned_artisan_id) {
    const { data } = await messageApi.listMessages(missionId);
    messages.value = data.data ?? [];
    subscribeToChannel();
  }
}

function subscribeToChannel() {
  if (channelSubscribed) return;
  const echo = getEcho();
  if (!echo) return;
  channelSubscribed = true;
  echo.private(`mission.${missionId}`).listen('.message.sent', (e: { message: Message }) => {
    if (messages.value.some((m) => m.id === e.message.id)) return;
    messages.value.push(e.message);
  });
  callSession.listen();
}

function startCall() {
  callSession.startCall();
}

function acceptCall() {
  callSession.acceptCall();
}

function declineCall() {
  callSession.declineCall();
}

function hangup() {
  callSession.endCall(true);
}

onMounted(() => {
  load();
  timerHandle = window.setInterval(() => {
    if (mission.value?.status === 'in_progress' && mission.value.started_at) {
      const seconds = Math.floor((Date.now() - new Date(mission.value.started_at).getTime()) / 1000);
      const h = String(Math.floor(seconds / 3600)).padStart(2, '0');
      const m = String(Math.floor((seconds % 3600) / 60)).padStart(2, '0');
      const s = String(seconds % 60).padStart(2, '0');
      elapsed.value = `${h}:${m}:${s}`;
    }
  }, 1000);
});

watch(() => mission.value?.assigned_artisan_id, (id) => {
  if (id) subscribeToChannel();
});

onUnmounted(() => {
  window.clearInterval(timerHandle);
  if (callState.value !== 'idle') callSession.endCall(true);
  if (channelSubscribed) {
    callSession.stopListening();
    getEcho()?.leave(`mission.${missionId}`);
  }
});

async function accept(quoteId: number) {
  try {
    await quotes.accept(missionId, quoteId);
    await load();
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function cancel() {
  try {
    await missions.cancel(missionId);
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function submitQuote() {
  try {
    await quotes.submit(missionId, quoteForm.value);
    await load();
    toast.show('Devis envoyé.');
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function submitAmount() {
  try {
    await missions.submitFinalAmount(missionId, finalAmount.value!);
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function act(fn: (id: number) => Promise<void>) {
  try {
    await fn(missionId);
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function sendMessage() {
  if (!newMessage.value.trim()) return;
  try {
    await messageApi.sendMessage(missionId, newMessage.value);
    newMessage.value = '';
    const { data } = await messageApi.listMessages(missionId);
    messages.value = data.data ?? [];
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}
</script>

<style scoped>
.card {
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md);
  margin-bottom: var(--app-space-md);
}

.mission-head-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: var(--app-space-sm);
}

.mission-head h2 {
  font-size: 17px;
  font-weight: 700;
  margin: 0 0 4px;
  color: var(--app-ink);
}

.mission-description {
  font-size: 14px;
  color: var(--app-ink-soft);
  margin: 0 0 var(--app-space-sm);
  line-height: 1.5;
}

.mission-pricing {
  font-size: 12.5px;
  font-weight: 600;
  color: var(--app-ink-soft);
  margin: 0;
}

.mission-amount {
  font-size: 14px;
  font-weight: 700;
  color: var(--ion-color-primary);
  margin: var(--app-space-xs) 0 0;
}

.timer-card {
  background: var(--ion-color-primary);
  border-radius: var(--app-radius-lg);
  padding: var(--app-space-lg) var(--app-space-md);
  text-align: center;
  margin-bottom: var(--app-space-md);
}

.timer-label {
  color: rgba(255, 255, 255, 0.85);
  font-size: 12.5px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  margin: 0 0 4px;
}

.timer-value {
  color: #ffffff;
  font-size: 34px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  margin: 0 0 var(--app-space-md);
}

.section {
  margin-bottom: var(--app-space-md);
}

.section-title {
  font-size: 14px;
  font-weight: 700;
  color: var(--app-ink);
  margin: 0 0 var(--app-space-sm);
}

.section-hint {
  font-size: 14px;
  color: var(--app-ink-soft);
  margin: 0 0 var(--app-space-md);
}

.quote-list {
  display: flex;
  flex-direction: column;
  gap: var(--app-space-sm);
  margin-bottom: var(--app-space-sm);
}

.call-banner {
  display: flex;
  align-items: center;
  gap: var(--app-space-sm);
  background: var(--app-surface);
  border-radius: var(--app-radius-md);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-sm) var(--app-space-md);
  margin-bottom: var(--app-space-md);
  font-size: 13.5px;
  font-weight: 600;
  color: var(--app-ink);
}

.call-banner--calling,
.call-banner--ringing,
.call-banner--in-call {
  background: var(--status-assigned-bg);
  color: var(--status-assigned-fg);
}

.call-banner span {
  flex: 1;
}

.quote-item {
  display: flex;
  align-items: center;
  gap: var(--app-space-sm);
  background: var(--app-surface);
  border-radius: var(--app-radius-md);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md);
}

.quote-item-avatar ion-icon {
  font-size: 36px;
  color: var(--app-ink-soft);
}

.quote-item-body {
  flex: 1;
  min-width: 0;
}

.quote-item-body h4 {
  font-size: 14px;
  font-weight: 600;
  margin: 0;
  color: var(--app-ink);
}

.quote-item-amount {
  font-size: 13.5px;
  font-weight: 700;
  color: var(--ion-color-primary);
  margin: 2px 0;
}

.quote-item-message {
  font-size: 12.5px;
  color: var(--app-ink-soft);
  margin: 0;
}

.info-banner {
  display: flex;
  align-items: center;
  gap: var(--app-space-sm);
  background: var(--status-assigned-bg);
  color: var(--status-assigned-fg);
  border-radius: var(--app-radius-md);
  padding: var(--app-space-md);
  font-size: 13.5px;
  font-weight: 600;
  margin-bottom: var(--app-space-md);
}

.info-banner--amount {
  display: block;
  color: var(--app-ink);
  background: var(--app-surface);
  box-shadow: var(--app-shadow-card);
}

.chat {
  display: flex;
  flex-direction: column;
  gap: var(--app-space-sm);
  margin-bottom: var(--app-space-sm);
}

.chat-bubble {
  max-width: 78%;
  padding: 10px 14px;
  border-radius: var(--app-radius-md);
  font-size: 13.5px;
  line-height: 1.4;
}

.chat-bubble--mine {
  align-self: flex-end;
  background: var(--ion-color-primary);
  color: #ffffff;
  border-bottom-right-radius: 4px;
}

.chat-bubble--theirs {
  align-self: flex-start;
  background: var(--app-surface);
  color: var(--app-ink);
  box-shadow: var(--app-shadow-card);
  border-bottom-left-radius: 4px;
}

.chat-input {
  display: flex;
  align-items: center;
  gap: 4px;
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: 2px 4px 2px var(--app-space-md);
}

.chat-input ion-input {
  --padding-start: 0;
}
</style>
