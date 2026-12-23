<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-buttons slot="start"><ion-back-button default-href="/" /></ion-buttons>
        <ion-title>{{ t('missions.detail.titlePrefix', { id: missionId }) }}</ion-title>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding" v-if="mission">
      <div class="card mission-head">
        <div class="mission-head-top">
          <CategoryIcon :slug="mission.service_category?.slug" :icon="mission.service_category?.icon" />
          <MissionStatusBadge :status="mission.status" />
        </div>
        <h2>{{ categoryName(mission.service_category?.slug, mission.service_category?.name) }}</h2>
        <img v-if="mission.photo_url" :src="mission.photo_url" class="mission-photo" />
        <p class="mission-description">{{ mission.description }}</p>
        <p class="mission-pricing">{{ mission.pricing_type === 'hourly' ? t('common.hourlyRate') : t('common.fixedPrice') }}</p>
        <p v-if="mission.final_amount !== null" class="mission-amount">{{ t('missions.detail.finalAmount', { amount: mission.final_amount }) }}</p>
        <div v-if="isArtisan && mission.particulier_badges?.length" class="badge-row">
          <span v-for="b in mission.particulier_badges" :key="b" class="badge-chip">{{ t(`badges.${toCamel(b)}`) }}</span>
        </div>
      </div>

      <!-- The free slot (and discount) this mission came from, for both sides -->
      <div v-if="mission.slot && (mission.is_reserved || mission.assigned_artisan_id === mission.slot.artisan_id)" class="info-banner">
        <ion-icon :icon="calendarOutline" />
        <span>
          {{ slotTime(mission.slot) }}
          <template v-if="mission.slot.discount_percent"><br />{{ t('slots.promisedDiscount', { percent: mission.slot.discount_percent }) }}</template>
        </span>
      </div>

      <!-- Artisan: this mission was sent to them directly, not broadcast -->
      <div v-if="isArtisan && mission.invited_artisan_id === authId && mission.status === 'open'" class="invite-banner">
        <p>
          {{ t('missions.detail.invitedHint') }}
          <template v-if="mission.invite_expires_at">{{ t('missions.detail.invitedDeadline', { time: inviteDeadline }) }}</template>
        </p>
        <ion-button v-if="mission.is_reserved" size="small" fill="outline" @click="declineInvite">{{ t('missions.detail.declineInvite') }}</ion-button>
      </div>

      <!-- Particulier: reserved for the artisan they invited, for now -->
      <div v-if="isParticulier && mission.is_reserved && mission.status === 'open'" class="invite-banner">
        <p>
          {{ mission.invite_expires_at
            ? t('missions.detail.inviteWaiting', { name: mission.invited_artisan?.name, time: inviteDeadline })
            : t('missions.detail.inviteAnswered', { name: mission.invited_artisan?.name }) }}
        </p>
        <ion-button size="small" fill="outline" @click="openToAll">{{ t('missions.detail.openToAll') }}</ion-button>
      </div>

      <!-- Particulier: keep a good artisan for next time -->
      <div v-if="isParticulier && ['completed', 'reviewed'].includes(mission.status) && mission.is_home_artisan === false" class="invite-banner">
        <p>{{ t('home.keepHint') }}</p>
        <ion-button size="small" @click="keepArtisan">{{ t('home.keep', { name: mission.assigned_artisan?.name }) }}</ion-button>
      </div>

      <!-- Live timer, in progress -->
      <div v-if="mission.status === 'in_progress'" class="timer-card">
        <p class="timer-label">{{ t('missions.detail.timerLabel') }}</p>
        <p class="timer-value">{{ elapsed }}</p>
        <ion-button v-if="isParticulier" expand="block" color="light" @click="act(missions.end)">{{ t('missions.detail.endMission') }}</ion-button>
      </div>

      <!-- Particulier: pending quotes to pick from -->
      <div v-if="isParticulier && mission.status === 'open'" class="section">
        <h3 class="section-title">{{ t('missions.detail.quotesReceived') }}</h3>
        <div class="quote-list">
          <div v-for="q in pendingQuotes" :key="q.id" class="quote-item">
            <div class="quote-item-avatar"><ion-icon :icon="personCircleOutline" /></div>
            <div class="quote-item-body">
              <h4>{{ q.artisan?.name }}</h4>
              <p v-if="q.artisan?.artisan_profile?.rating_count" class="quote-item-rating">
                <ion-icon :icon="starOutline" /> {{ q.artisan.artisan_profile.rating_avg?.toFixed(1) }} ({{ q.artisan.artisan_profile.rating_count }})
              </p>
              <div v-if="q.badges?.length" class="badge-row">
                <span v-for="b in q.badges" :key="b" class="badge-chip">{{ t(`badges.${toCamel(b)}`) }}</span>
              </div>
              <NeighbourBadge :count="q.neighbour_count" />
              <p class="quote-item-amount">
                <template v-if="q.amount">{{ q.amount }} DT</template>
                <template v-else-if="q.proposed_hourly_rate">{{ q.proposed_hourly_rate }} DT/h</template>
              </p>
              <p v-if="quoteMeta(q)" class="quote-item-meta">{{ quoteMeta(q) }}</p>
              <p v-if="q.message" class="quote-item-message">{{ q.message }}</p>
            </div>
            <ion-button size="small" @click="accept(q.id)">{{ t('missions.detail.choose') }}</ion-button>
          </div>
        </div>
        <EmptyState v-if="!pendingQuotes.length && !mission.is_reserved" :icon="timeOutline" :title="t('missions.detail.waitingQuotesTitle')" :subtitle="t('missions.detail.waitingQuotesSubtitle')" />
        <ion-button expand="block" color="danger" fill="outline" class="ion-margin-top" @click="cancel">{{ t('missions.detail.cancelMission') }}</ion-button>
      </div>

      <!-- Artisan: lightweight "interested" signal before a full devis -->
      <div v-if="isArtisan && mission.status === 'open' && !mission.can_chat" class="interest-row">
        <ion-button expand="block" fill="outline" @click="expressInterest">
          <ion-icon slot="start" :icon="chatbubbleEllipsesOutline" />
          {{ t('missions.detail.expressInterest') }}
        </ion-button>
      </div>

      <!-- Artisan: submit a quote -->
      <div v-if="isArtisan && mission.status === 'open' && !myQuote" class="card section">
        <h3 class="section-title">{{ t('missions.detail.sendQuote') }}</h3>
        <ion-item v-if="mission.pricing_type === 'fixed'" lines="full">
          <ion-label position="stacked">{{ t('missions.detail.quoteAmount') }}</ion-label>
          <ion-input v-model.number="quoteForm.amount" type="number" />
        </ion-item>
        <ion-item v-else lines="full">
          <ion-label position="stacked">{{ t('missions.detail.quoteHourlyRate') }}</ion-label>
          <ion-input v-model.number="quoteForm.proposed_hourly_rate" type="number" />
        </ion-item>
        <div v-if="quoteTemplates.length" class="template-row">
          <button
            v-for="tpl in quoteTemplates"
            :key="tpl.id"
            type="button"
            class="template-chip"
            @click="quoteForm.message = tpl.message"
          >
            {{ tpl.label }}
          </button>
        </div>
        <ion-item lines="none">
          <ion-label position="stacked">{{ t('missions.detail.quoteMessage') }}</ion-label>
          <ion-textarea v-model="quoteForm.message" :placeholder="t('missions.detail.quoteMessagePlaceholder')" />
        </ion-item>
        <ion-button expand="block" class="ion-margin-top" @click="submitQuote">{{ t('missions.detail.sendQuote') }}</ion-button>
      </div>
      <div v-else-if="isArtisan && mission.status === 'open' && myQuote" class="info-banner">
        <ion-icon :icon="timeOutline" />
        {{ t('missions.detail.quoteSentWaiting') }}
      </div>

      <!-- Artisan: accept/decline assignment -->
      <div v-if="isArtisan && mission.status === 'assigned' && mission.assigned_artisan_id === authId" class="card section">
        <p class="section-hint">{{ t('missions.detail.chosenHint') }}</p>
        <ion-button expand="block" @click="act(missions.acceptAssignment)">{{ t('missions.detail.accept') }}</ion-button>
        <ion-button expand="block" color="danger" fill="outline" @click="act(missions.declineAssignment)">{{ t('missions.detail.decline') }}</ion-button>
      </div>

      <!-- Artisan: I'm on my way (before arriving) -->
      <div v-if="isArtisan && mission.status === 'accepted' && !enRoute">
        <ion-button expand="block" fill="outline" @click="act(missions.goEnRoute)">
          <ion-icon slot="start" :icon="navigateOutline" />
          {{ t('missions.detail.enRoute') }}
        </ion-button>
      </div>

      <!-- Live tracking while the artisan is on the way -->
      <div v-if="enRoute" class="card section">
        <p class="section-hint">{{ isParticulier ? t('missions.detail.artisanEnRoute') : t('missions.detail.enRoute') }}</p>
        <LiveLocationMap
          :self="liveSelf"
          :other="liveOther"
          :self-label="t('missions.detail.liveYou')"
          :other-label="t(isArtisan ? 'missions.detail.liveClient' : 'missions.detail.liveArtisan')"
        />
        <ion-button v-if="isArtisan" expand="block" @click="act(missions.arrived)">
          <ion-icon slot="start" :icon="checkmarkOutline" />
          {{ t('missions.detail.arrived') }}
        </ion-button>
      </div>

      <!-- Artisan: start timer (hourly, accepted) -->
      <div v-if="isArtisan && mission.status === 'accepted' && mission.pricing_type === 'hourly'">
        <ion-button expand="block" @click="act(missions.startTimer)">
          <ion-icon slot="start" :icon="playOutline" />
          {{ t('missions.detail.startTimer') }}
        </ion-button>
      </div>

      <!-- Particulier: end an accepted fixed mission -->
      <div v-if="isParticulier && mission.status === 'accepted' && mission.pricing_type === 'fixed'">
        <ion-button expand="block" @click="act(missions.end)">{{ t('missions.detail.endMission') }}</ion-button>
      </div>

      <!-- Artisan: submit final amount (fixed, pending_completion) -->
      <div v-if="isArtisan && mission.status === 'pending_completion' && mission.final_amount_proposed === null" class="card section">
        <ion-item lines="none">
          <ion-label position="stacked">{{ t('missions.detail.finalAmountLabel') }}</ion-label>
          <ion-input v-model.number="finalAmount" type="number" />
        </ion-item>
        <ion-button expand="block" class="ion-margin-top" @click="submitAmount">{{ t('missions.detail.sendAmount') }}</ion-button>
      </div>

      <!-- Particulier: confirm final amount (fixed, pending_completion) -->
      <div v-if="isParticulier && mission.status === 'pending_completion' && mission.final_amount_proposed !== null" class="info-banner info-banner--amount">
        {{ t('missions.detail.artisanProposes') }} <strong class="num">{{ mission.final_amount_proposed }} DT</strong>
        <ion-button expand="block" class="ion-margin-top" @click="act(missions.confirmAmount)">{{ t('missions.detail.confirmAmount') }}</ion-button>
      </div>

      <!-- Review CTA -->
      <ion-button
        v-if="mission.status === 'completed'"
        expand="block"
        color="primary"
        :router-link="`/missions/${missionId}/review`"
      >
        <ion-icon slot="start" :icon="starOutline" />
        {{ t('missions.detail.leaveReview') }}
      </ion-button>

      <!-- Messaging + voice call -->
      <div v-if="threadArtisanId" class="card chat-card">
        <div v-if="conversations.length > 1" class="thread-row">
          <button
            v-for="c in conversations"
            :key="c.artisan_id"
            type="button"
            class="thread-chip"
            :class="{ 'thread-chip--active': c.artisan_id === threadArtisanId }"
            @click="selectedArtisanId = c.artisan_id"
          >
            {{ c.name }}
            <span v-if="c.unread_count && c.artisan_id !== threadArtisanId" class="thread-unread">{{ c.unread_count }}</span>
          </button>
        </div>
        <div class="chat-card-header">
          <div class="chat-card-heading">
            <h3 class="section-title">{{ isParticulier && activeConversation ? activeConversation.name : t('missions.detail.messagesTitle') }}</h3>
            <p class="presence-line">
              <span class="presence-dot" :class="{ 'presence-dot--online': otherOnline }" />
              {{ otherTyping ? t('missions.detail.typing') : (otherOnline ? t('missions.detail.online') : t('missions.detail.offline')) }}
            </p>
          </div>
          <div v-if="canCall" class="call-actions">
            <button type="button" class="call-icon-btn" :aria-label="t('missions.detail.call')" @click="startCall(false)">
              <ion-icon :icon="callOutline" />
            </button>
            <button type="button" class="call-icon-btn" :aria-label="t('call.video')" @click="startCall(true)">
              <ion-icon :icon="videocamOutline" />
            </button>
          </div>
        </div>

        <!-- Video diagnosis, before anyone is hired: the client calls, the artisan can only ask -->
        <ion-button v-if="mission.status === 'open' && isParticulier && canCall" expand="block" fill="outline" size="small" class="video-cta" @click="startCall(true)">
          <ion-icon slot="start" :icon="videocamOutline" />
          {{ t('call.showProblem') }}
        </ion-button>
        <ion-button v-else-if="mission.status === 'open' && isArtisan" expand="block" fill="outline" size="small" class="video-cta" :disabled="videoAlreadyProposed" @click="proposeVideo">
          <ion-icon slot="start" :icon="videocamOutline" />
          {{ t('call.proposeVideo') }}
        </ion-button>

        <div class="chat" ref="chatScrollEl">
          <div v-if="!messagesLoaded" class="chat-skeleton">
            <ion-skeleton-text :animated="true" class="chat-bubble-skeleton chat-bubble-skeleton--theirs" style="width: 55%" />
            <ion-skeleton-text :animated="true" class="chat-bubble-skeleton chat-bubble-skeleton--mine" style="width: 40%" />
            <ion-skeleton-text :animated="true" class="chat-bubble-skeleton chat-bubble-skeleton--theirs" style="width: 65%" />
          </div>
          <div v-if="messagesLoaded && !messages.length" class="chat-empty">
            <ion-icon :icon="chatbubbleEllipsesOutline" />
            <p>{{ t('missions.detail.noMessages') }}</p>
          </div>
          <div
            v-for="m in messages"
            :key="m.id"
            class="chat-bubble"
            :class="m.sender_id === authId ? 'chat-bubble--mine' : 'chat-bubble--theirs'"
          >
            <span>{{ m.body }}</span>
            <ion-icon
              v-if="m.sender_id === authId"
              class="chat-bubble-status"
              :icon="m.read_at ? checkmarkDoneOutline : checkmarkOutline"
            />
          </div>
        </div>
        <div v-if="showEmojiPicker" class="emoji-panel">
          <button
            v-for="e in EMOJIS"
            :key="e"
            type="button"
            class="emoji-option"
            @click="insertEmoji(e)"
          >
            {{ e }}
          </button>
        </div>
        <div class="chat-input">
          <button type="button" class="emoji-toggle-btn" :aria-label="t('missions.detail.emoji')" @click="showEmojiPicker = !showEmojiPicker">
            <ion-icon :icon="happyOutline" />
          </button>
          <ion-input
            ref="messageInputEl"
            v-model="newMessage"
            :placeholder="t('missions.detail.messagePlaceholder')"
            @keyup.enter="sendMessage"
            @ionInput="handleTyping"
          />
          <ion-button fill="clear" @click="sendMessage">
            <ion-icon slot="icon-only" :icon="sendOutline" />
          </ion-button>
        </div>
      </div>
    </ion-content>
    <ion-content class="ion-padding" v-else>
      <div class="card mission-head">
        <div class="mission-head-top">
          <ion-skeleton-text :animated="true" class="mission-icon-skeleton" />
          <ion-skeleton-text :animated="true" class="mission-badge-skeleton" />
        </div>
        <ion-skeleton-text :animated="true" style="width: 50%; height: 20px; margin-top: 8px" />
        <ion-skeleton-text :animated="true" style="width: 90%; height: 14px; margin-top: 10px" />
        <ion-skeleton-text :animated="true" style="width: 35%; height: 12px; margin-top: 8px" />
      </div>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch, nextTick } from 'vue';
import { useRoute } from 'vue-router';
import { useI18n } from 'vue-i18n';
import {
  IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonBackButton, IonContent,
  IonItem, IonLabel, IonInput, IonTextarea, IonButton, IonIcon, IonSkeletonText,
} from '@ionic/vue';
import {
  personCircleOutline, timeOutline, playOutline, starOutline, sendOutline, callOutline,
  checkmarkOutline, checkmarkDoneOutline, happyOutline, chatbubbleEllipsesOutline, calendarOutline, videocamOutline, navigateOutline,
} from 'ionicons/icons';
import { useMissionsStore } from '@/stores/missionsStore';
import { useQuotesStore } from '@/stores/quotesStore';
import type { Quote } from '@/core/apis/quote.apis';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import * as messageApi from '@/core/apis/message.apis';
import type { Message } from '@/core/apis/message.apis';
import * as homeArtisanApi from '@/core/apis/homeArtisan.apis';
import * as profileApi from '@/core/apis/profile.apis';
import type { QuoteTemplate } from '@/core/apis/profile.apis';
import { getEcho, joinPresence } from '@/core/services/EchoService';
import { activeCall, ensureCallSession, getCallSession, keepCallSessions } from '@/core/services/CallManager';
import { playNotificationSound } from '@/core/helpers/notifySound';
import type { Mission, MissionUpdate } from '@/core/apis/mission.apis';
import { useCategoryName } from '@/core/composables/useCategoryName';
import { useSlotTime } from '@/core/composables/useSlotTime';
import CategoryIcon from '@/components/CategoryIcon.vue';
import MissionStatusBadge from '@/components/MissionStatusBadge.vue';
import NeighbourBadge from '@/components/NeighbourBadge.vue';
import LiveLocationMap from '@/components/LiveLocationMap.vue';
import { useLiveLocation } from '@/core/composables/useLiveLocation';
import EmptyState from '@/components/EmptyState.vue';

const { t, locale } = useI18n();
const { categoryName } = useCategoryName();
const { slotTime } = useSlotTime();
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

const enRoute = computed(() => !!mission.value?.en_route_at);
// Share/receive live position only while the artisan is on the way, and only
// for the two people on this mission.
const liveActive = computed(() => enRoute.value
  && (isParticulier.value || mission.value?.assigned_artisan_id === authId.value));
const { self: liveSelf, other: liveOther } = useLiveLocation(missionId, () => liveActive.value);

function toCamel(slug: string) {
  return slug.replace(/_([a-z])/g, (_, c) => c.toUpperCase());
}

const pendingQuotes = computed(() => (mission.value?.quotes ?? [])
  .filter((q) => q.status === 'pending')
  .slice()
  .sort((a, b) => (a.amount ?? a.proposed_hourly_rate ?? Infinity) - (b.amount ?? b.proposed_hourly_rate ?? Infinity)));
const myQuote = computed(() => (mission.value?.quotes ?? []).find((q) => q.artisan_id === authId.value));

const inviteDeadline = computed(() => (mission.value?.invite_expires_at
  ? new Date(mission.value.invite_expires_at).toLocaleTimeString(locale.value, { hour: '2-digit', minute: '2-digit' })
  : ''));

function quoteMeta(q: Quote): string {
  const parts: string[] = [];
  if (q.distance_km != null) parts.push(t('missions.detail.quoteDistance', { km: q.distance_km }));
  if (q.response_minutes != null) {
    parts.push(q.response_minutes < 60
      ? t('missions.detail.quoteResponseMinutes', { n: Math.round(q.response_minutes) })
      : t('missions.detail.quoteResponseHours', { h: Math.round(q.response_minutes / 60) }));
  }
  return parts.join(' · ');
}

const quoteForm = ref({ amount: undefined as number | undefined, proposed_hourly_rate: undefined as number | undefined, message: '' });
const quoteTemplates = ref<QuoteTemplate[]>([]);
const finalAmount = ref<number | undefined>();
const messages = ref<Message[]>([]);
const messagesLoaded = ref(false);
const newMessage = ref('');
const elapsed = ref('00:00:00');
const chatScrollEl = ref<HTMLElement | null>(null);
const messageInputEl = ref<InstanceType<typeof IonInput> | null>(null);
let timerHandle: number | undefined;
let missionChannelSubscribed = false;
const subscribedThreads = new Set<number>();

// Each artisan has their own private thread with the particulier. An artisan
// only ever has theirs; the particulier picks one (until an artisan is
// assigned, which leaves a single conversation).
const conversations = computed(() => (mission.value?.id === missionId ? mission.value.conversations ?? [] : []));
const selectedArtisanId = ref<number | null>(null);
const activeConversation = computed(() => conversations.value.find((c) => c.artisan_id === selectedArtisanId.value) ?? conversations.value[0]);
const threadArtisanId = computed(() => {
  if (mission.value?.id !== missionId) return null;
  if (isArtisan.value) return mission.value.can_chat ? authId.value ?? null : null;
  return activeConversation.value?.artisan_id ?? null;
});
const threadChannel = (artisanId: number) => `mission.${missionId}.artisan.${artisanId}`;

const onlineUserIds = ref<Set<number>>(new Set());
const otherParticipantId = computed(() => {
  if (!mission.value) return undefined;
  return mission.value.particulier_id === authId.value ? threadArtisanId.value ?? undefined : mission.value.particulier_id;
});
const otherOnline = computed(() => !!otherParticipantId.value && onlineUserIds.value.has(otherParticipantId.value));

const otherTyping = ref(false);
let typingClearHandle: number | undefined;
let lastTypingWhisperAt = 0;

const showEmojiPicker = ref(false);
// Single-codepoint only — compound/variation-selector sequences (🛠️, ❤️...)
// render as a blank "tofu" box on some Windows Chrome builds that don't
// fall back to a color-emoji font for them even with one in the CSS stack.
const EMOJIS = ['😀', '😂', '😍', '👍', '🙏', '😢', '😮', '😡', '🎉', '💯', '👌', '🔧', '🔨', '💧', '⚡', '🧹', '🌿', '🏠', '✅', '⏰'];

function insertEmoji(emoji: string) {
  newMessage.value += emoji;
  showEmojiPicker.value = false;
}

function handleTyping() {
  const now = Date.now();
  if (now - lastTypingWhisperAt < 1500) return;
  lastTypingWhisperAt = now;
  if (threadArtisanId.value) getEcho()?.private(threadChannel(threadArtisanId.value)).whisper('typing', {});
}

// Only used to toggle the "start call" button — ringing/calling/in-call
// feedback is owned entirely by GlobalCallOverlay.vue (mounted globally in
// App.vue, so it covers this page too) to avoid showing two competing
// call banners at once.
//
// Before an artisan is hired only the client can call: tapping "Intéressé"
// must not be enough to ring a stranger's phone.
const canCall = computed(() => !activeCall() && (isParticulier.value || !!mission.value?.assigned_artisan_id));

function scrollChatToBottom() {
  nextTick(() => {
    const el = chatScrollEl.value;
    if (el) el.scrollTop = el.scrollHeight;
  });
}

watch(messages, scrollChatToBottom, { deep: true });

async function load() {
  await missions.fetchOne(missionId);
  keepCallSessions(missionId, isArtisan.value
    ? (mission.value?.can_chat ? [authId.value!] : [])
    : conversations.value.map((c) => c.artisan_id));
  if (threadArtisanId.value) registerCalls(threadArtisanId.value);
  subscribeToMission();
}

function registerCalls(artisanId: number) {
  if (!getEcho()) return;
  ensureCallSession(missionId, artisanId, {
    onError: (msg) => toast.show(msg, 'danger'),
    canReceive: isArtisan.value || !!mission.value?.assigned_artisan_id,
  });
}

async function openThread(artisanId: number) {
  registerCalls(artisanId);
  messages.value = [];
  messagesLoaded.value = false;
  otherTyping.value = false;
  subscribeToThread(artisanId);
  joinThreadPresence(artisanId);
  try {
    const { data } = await messageApi.listMessages(missionId, artisanId);
    if (threadArtisanId.value !== artisanId) return;
    messages.value = data.data ?? [];
    messagesLoaded.value = true;
    scrollChatToBottom();
    markAsRead();
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function markAsRead() {
  const artisanId = threadArtisanId.value;
  if (!artisanId || !messages.value.some((m) => m.receiver_id === authId.value && !m.read_at)) return;
  try {
    await messageApi.markMessagesRead(missionId, artisanId);
    const conversation = conversations.value.find((c) => c.artisan_id === artisanId);
    if (conversation) conversation.unread_count = 0;
    if (threadArtisanId.value !== artisanId) return;
    const readAt = new Date().toISOString();
    messages.value = messages.value.map((m) => (m.receiver_id === authId.value && !m.read_at ? { ...m, read_at: readAt } : m));
  } catch {
    // Best-effort — a failed read receipt isn't worth surfacing to the user.
  }
}

function describeMissionUpdate(previous: Mission | null, updated: MissionUpdate): string {
  if (previous?.status === 'in_progress' && updated.status === 'completed') {
    return isArtisan.value ? t('missions.detail.updates.counterStoppedByParticulier') : t('missions.detail.updates.counterStopped');
  }
  if (previous?.status !== 'in_progress' && updated.status === 'in_progress') {
    return isParticulier.value ? t('missions.detail.updates.counterStartedByArtisan') : t('missions.detail.updates.counterStarted');
  }
  if (previous?.final_amount_proposed === null && updated.final_amount_proposed !== null) {
    return isParticulier.value ? t('missions.detail.updates.amountProposed') : t('missions.detail.updates.amountSent');
  }
  if (previous?.status === 'pending_completion' && updated.status === 'completed') {
    return isArtisan.value ? t('missions.detail.updates.amountConfirmedByArtisan') : t('missions.detail.updates.amountConfirmed');
  }
  if (previous?.status === 'accepted' && updated.status === 'pending_completion') {
    return isArtisan.value ? t('missions.detail.updates.finishedByParticulier') : t('missions.detail.updates.missionFinished');
  }
  if (previous?.status === 'assigned' && updated.status === 'accepted') {
    return t('missions.detail.updates.acceptedByArtisan');
  }
  if (previous?.status === 'assigned' && updated.status === 'open') {
    return t('missions.detail.updates.declinedByArtisan');
  }
  if (updated.status === 'cancelled') {
    return t('missions.detail.updates.cancelled');
  }
  if (!previous?.en_route_at && updated.en_route_at) {
    return t('missions.detail.updateEnRoute');
  }
  return t('missions.detail.updates.updated');
}

function onMissionUpdated(e: { mission: MissionUpdate }) {
  toast.show(describeMissionUpdate(mission.value, e.mission));
  playNotificationSound();
  load();
}

// The particulier follows the mission channel, an artisan their own thread
// channel (see MissionUpdated::broadcastOn()) — never both, or every update
// would be announced twice.
function subscribeToMission() {
  const echo = getEcho();
  if (missionChannelSubscribed || !echo || !isParticulier.value) return;
  missionChannelSubscribed = true;
  echo.private(`mission.${missionId}`).listen('.mission.updated', onMissionUpdated);
}

function subscribeToThread(artisanId: number) {
  const echo = getEcho();
  if (!echo || subscribedThreads.has(artisanId)) return;
  subscribedThreads.add(artisanId);
  const channel = echo.private(threadChannel(artisanId));
  channel.listen('.message.sent', (e: { message: Message }) => {
    if (threadArtisanId.value !== artisanId) {
      const conversation = conversations.value.find((c) => c.artisan_id === artisanId);
      if (conversation) conversation.unread_count += 1;
      return;
    }
    if (messages.value.some((m) => m.id === e.message.id)) return;
    messages.value.push(e.message);
    otherTyping.value = false;
    markAsRead();
  });
  channel.listen('.messages.read', (e: { reader_id: number; read_at: string }) => {
    if (threadArtisanId.value !== artisanId) return;
    messages.value = messages.value.map((m) => (m.sender_id === authId.value && !m.read_at ? { ...m, read_at: e.read_at } : m));
  });
  channel.listenForWhisper('typing', () => {
    if (threadArtisanId.value !== artisanId) return;
    otherTyping.value = true;
    window.clearTimeout(typingClearHandle);
    typingClearHandle = window.setTimeout(() => { otherTyping.value = false; }, 3000);
  });
  if (isArtisan.value) channel.listen('.mission.updated', onMissionUpdated);
}

function joinThreadPresence(artisanId: number) {
  onlineUserIds.value = new Set();
  if (!getEcho()) return;
  joinPresence(threadChannel(artisanId))
    .here((users: { id: number }[]) => { onlineUserIds.value = new Set(users.map((u) => u.id)); })
    .joining((user: { id: number }) => { onlineUserIds.value = new Set(onlineUserIds.value).add(user.id); })
    .leaving((user: { id: number }) => {
      const next = new Set(onlineUserIds.value);
      next.delete(user.id);
      onlineUserIds.value = next;
    });
}

function startCall(video: boolean) {
  if (threadArtisanId.value) getCallSession(missionId, threadArtisanId.value)?.startCall(video);
}

const videoAlreadyProposed = computed(() => messages.value.some((m) => m.sender_id === authId.value && m.body === t('call.videoProposal')));

async function proposeVideo() {
  newMessage.value = t('call.videoProposal');
  await sendMessage();
}

onMounted(() => {
  load();
  if (isArtisan.value) {
    profileApi.listQuoteTemplates().then(({ data }) => { quoteTemplates.value = data.data ?? []; }).catch(() => {});
  }
  // Belt-and-suspenders alongside @ionInput: ion-input's custom event can
  // lag behind the native one depending on how the keystroke was produced
  // (paste, IME composition...), and a missed typing whisper is invisible
  // to the user, so there's no harm binding both.
  nextTick(() => {
    const nativeInput = (messageInputEl.value as unknown as { $el?: HTMLElement })?.$el?.querySelector('input');
    nativeInput?.addEventListener('input', handleTyping);
  });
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

watch(threadArtisanId, (id, previous) => {
  if (previous) getEcho()?.leaveChannel(`presence-${threadChannel(previous)}`);
  if (id) openThread(id);
}, { immediate: true });

// Listen on every thread, not just the open one, to keep unread counts live.
watch(conversations, (list) => list.forEach((c) => subscribeToThread(c.artisan_id)), { immediate: true });

onUnmounted(() => {
  window.clearInterval(timerHandle);
  window.clearTimeout(typingClearHandle);
  const echo = getEcho();
  if (!echo) return;
  if (missionChannelSubscribed) echo.leave(`mission.${missionId}`);
  // Deliberately do NOT leave the private thread channels: calls are signaled
  // on them and owned globally (CallManager), so they keep ringing/ongoing
  // after navigating away. Only drop our own listeners, and the presence
  // channel — otherwise we'd still look "online".
  subscribedThreads.forEach((artisanId) => {
    const channel = echo.private(threadChannel(artisanId));
    ['.message.sent', '.messages.read', '.mission.updated'].forEach((event) => channel.stopListening(event));
    channel.stopListeningForWhisper('typing');
    echo.leaveChannel(`presence-${threadChannel(artisanId)}`);
  });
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

async function expressInterest() {
  try {
    await missions.expressInterest(missionId);
    toast.show(t('missions.detail.interestSent'));
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function declineInvite() {
  try {
    await missions.declineInvite(missionId);
    toast.show(t('missions.detail.inviteDeclined'));
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function openToAll() {
  try {
    await missions.openToAll(missionId);
    toast.show(t('missions.detail.openedToAll'));
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function keepArtisan() {
  try {
    await homeArtisanApi.keepHomeArtisan(missionId);
    toast.show(t('home.kept', { name: mission.value?.assigned_artisan?.name }));
    await load();
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function submitQuote() {
  try {
    await quotes.submit(missionId, quoteForm.value);
    await load();
    toast.show(t('missions.detail.quoteSent'));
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
  const artisanId = threadArtisanId.value;
  if (!artisanId || !newMessage.value.trim()) return;
  try {
    await messageApi.sendMessage(missionId, artisanId, newMessage.value);
    newMessage.value = '';
    const { data } = await messageApi.listMessages(missionId, artisanId);
    if (threadArtisanId.value === artisanId) messages.value = data.data ?? [];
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
  font-family: var(--font-display);
  font-size: 18px;
  font-weight: 700;
  margin: 0 0 4px;
  color: var(--app-ink);
}

.mission-icon-skeleton {
  width: 40px;
  height: 40px;
  border-radius: 10px;
}

.mission-badge-skeleton {
  width: 64px;
  height: 22px;
  border-radius: 999px;
}

.mission-photo {
  width: 100%;
  max-height: 180px;
  object-fit: cover;
  border-radius: var(--app-radius-md);
  margin-bottom: var(--app-space-sm);
}

.mission-description {
  font-size: 14px;
  color: var(--app-ink-soft);
  margin: 0 0 var(--app-space-sm);
  line-height: 1.5;
}

.template-row {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: var(--app-space-sm);
}

.template-chip {
  background: var(--app-brand-tint);
  color: var(--ion-color-primary);
  border: none;
  border-radius: 999px;
  padding: 6px 12px;
  font-size: 12px;
  font-weight: 600;
}

.mission-pricing {
  font-size: 12.5px;
  font-weight: 600;
  color: var(--app-ink-soft);
  margin: 0;
}

.mission-amount {
  font-family: var(--font-mono);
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
  font-family: var(--font-mono);
  font-size: 32px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
  margin: 0 0 var(--app-space-md);
}

.section {
  margin-bottom: var(--app-space-md);
}

.interest-row {
  margin-bottom: var(--app-space-md);
}

.badge-row {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin: 4px 0;
}

.badge-chip {
  display: inline-block;
  font-size: 10.5px;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 999px;
  background: var(--app-brand-tint);
  color: var(--ion-color-primary);
  white-space: nowrap;
  margin: 0;
}

.quote-item-rating {
  display: flex;
  align-items: center;
  gap: 3px;
  font-size: 12px;
  font-weight: 600;
  color: var(--app-ink-soft);
  margin: 1px 0;
}

.quote-item-rating ion-icon {
  font-size: 13px;
  color: var(--ion-color-warning, #f5a623);
}

.section-title {
  font-family: var(--font-display);
  font-size: 15px;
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

.chat-card {
  display: flex;
  flex-direction: column;
}

.thread-row {
  display: flex;
  gap: 6px;
  overflow-x: auto;
  margin-bottom: var(--app-space-md);
}

.thread-chip {
  display: flex;
  align-items: center;
  gap: 6px;
  flex: none;
  background: var(--app-brand-tint);
  color: var(--ion-color-primary);
  border: none;
  border-radius: 999px;
  padding: 8px 14px;
  font-size: 12.5px;
  font-weight: 600;
}

.thread-chip--active {
  background: var(--ion-color-primary);
  color: #ffffff;
}

.thread-unread {
  min-width: 18px;
  padding: 1px 5px;
  border-radius: 999px;
  background: var(--ion-color-danger);
  color: #ffffff;
  font-size: 11px;
  text-align: center;
}

.chat-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: var(--app-space-sm);
}

.chat-card-header .section-title {
  margin: 0;
}

.presence-line {
  display: flex;
  align-items: center;
  gap: 5px;
  margin: 2px 0 0;
  font-size: 11.5px;
  color: var(--app-ink-soft);
}

.presence-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--app-ink-soft);
  flex: none;
}

.presence-dot--online {
  background: var(--status-completed-fg);
}

.call-actions {
  display: flex;
  gap: 8px;
}

.video-cta {
  margin: 0 0 var(--app-space-md);
}

.call-icon-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  border: none;
  border-radius: 50%;
  background: var(--status-assigned-bg);
  color: var(--ion-color-primary);
  font-size: 18px;
  cursor: pointer;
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
  font-family: var(--font-display);
  font-size: 14.5px;
  font-weight: 700;
  margin: 0;
  color: var(--app-ink);
}

.quote-item-amount {
  font-family: var(--font-mono);
  font-size: 13.5px;
  font-weight: 700;
  color: var(--ion-color-primary);
  margin: 2px 0;
}

.quote-item-meta {
  font-size: 12.5px;
  color: var(--app-ink-soft);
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

.invite-banner {
  background: var(--app-brand-tint);
  border-radius: var(--app-radius-md);
  padding: var(--app-space-md);
  margin-bottom: var(--app-space-md);
}

.invite-banner p {
  margin: 0 0 var(--app-space-sm);
  font-size: 13.5px;
  line-height: 1.45;
  color: var(--app-ink);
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
  max-height: 320px;
  overflow-y: auto;
  padding-right: 2px;
}

.chat-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  margin: var(--app-space-md) 0;
  text-align: center;
}

.chat-empty ion-icon {
  font-size: 22px;
  color: var(--app-ink-soft);
}

.chat-empty p {
  margin: 0;
  font-size: 13px;
  color: var(--app-ink-soft);
}

.chat-bubble {
  display: flex;
  align-items: flex-end;
  gap: 5px;
  max-width: 78%;
  padding: 10px 14px;
  border-radius: var(--app-radius-md);
  font-size: 13.5px;
  line-height: 1.4;
  font-family: var(--font-sans);
}

.chat-bubble--mine {
  align-self: flex-end;
  background: var(--ion-color-primary);
  color: #ffffff;
  border-bottom-right-radius: 4px;
}

.chat-bubble--theirs {
  align-self: flex-start;
  background: var(--ion-background-color);
  color: var(--app-ink);
  border-bottom-left-radius: 4px;
}

.chat-bubble-status {
  flex: none;
  font-size: 14px;
  margin-bottom: 1px;
  color: rgba(255, 255, 255, 0.85);
}

.chat-skeleton {
  display: flex;
  flex-direction: column;
  gap: var(--app-space-sm);
}

.chat-bubble-skeleton {
  height: 34px;
  border-radius: var(--app-radius-md);
}

.chat-bubble-skeleton--mine {
  align-self: flex-end;
}

.chat-bubble-skeleton--theirs {
  align-self: flex-start;
}

.chat-input {
  display: flex;
  align-items: center;
  gap: 4px;
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: 2px 4px 2px 2px;
  position: relative;
}

.chat-input ion-input {
  --padding-start: 0;
}

.emoji-toggle-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  flex: none;
  width: 32px;
  height: 32px;
  border: none;
  border-radius: 50%;
  background: none;
  color: var(--app-ink-soft);
  font-size: 19px;
}

.emoji-panel {
  display: flex;
  align-items: center;
  gap: 2px;
  overflow-x: auto;
  background: var(--app-surface);
  border-radius: 999px;
  box-shadow: var(--app-shadow-card);
  padding: 6px;
  margin-bottom: var(--app-space-sm);
  scrollbar-width: none;
}

.emoji-panel::-webkit-scrollbar {
  display: none;
}

.emoji-option {
  display: flex;
  align-items: center;
  justify-content: center;
  flex: none;
  width: 40px;
  height: 40px;
  background: none;
  border: none;
  border-radius: 50%;
  font-family: "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji", sans-serif;
  font-size: 22px;
  line-height: 1;
  transition: transform 0.1s ease, background 0.1s ease;
}

.emoji-option:hover {
  background: var(--ion-background-color);
  transform: scale(1.15);
}

.emoji-option:active {
  transform: scale(0.95);
}
</style>
