<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-buttons slot="start"><ion-back-button default-href="/" /></ion-buttons>
        <ion-title>Mission #{{ missionId }}</ion-title>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding" v-if="mission">
      <h2>{{ mission.service_category?.name }}</h2>
      <p>{{ mission.description }}</p>
      <p>
        {{ mission.pricing_type === 'hourly' ? 'Taux horaire' : 'Forfait' }} —
        Statut: <strong>{{ mission.status }}</strong>
      </p>
      <p v-if="mission.final_amount !== null">Montant final: {{ mission.final_amount }} DT</p>

      <!-- Particulier: pending quotes to pick from -->
      <div v-if="isParticulier && mission.status === 'open'">
        <h3>Devis reçus</h3>
        <ion-list>
          <ion-item v-for="q in pendingQuotes" :key="q.id">
            <ion-label>
              <h3>{{ q.artisan?.name }}</h3>
              <p v-if="q.amount">{{ q.amount }} DT</p>
              <p v-else-if="q.proposed_hourly_rate">{{ q.proposed_hourly_rate }} DT/h</p>
              <p>{{ q.message }}</p>
            </ion-label>
            <ion-button slot="end" @click="accept(q.id)">Choisir</ion-button>
          </ion-item>
        </ion-list>
        <p v-if="!pendingQuotes.length" class="ion-text-center">En attente de devis des artisans...</p>
        <ion-button expand="block" color="danger" fill="outline" @click="cancel">Annuler la mission</ion-button>
      </div>

      <!-- Artisan: submit a quote -->
      <div v-if="isArtisan && mission.status === 'open' && !myQuote">
        <h3>Envoyer un devis</h3>
        <ion-item v-if="mission.pricing_type === 'fixed'">
          <ion-label position="stacked">Montant (DT)</ion-label>
          <ion-input v-model.number="quoteForm.amount" type="number" />
        </ion-item>
        <ion-item v-else>
          <ion-label position="stacked">Taux horaire proposé (DT/h)</ion-label>
          <ion-input v-model.number="quoteForm.proposed_hourly_rate" type="number" />
        </ion-item>
        <ion-item>
          <ion-label position="stacked">Message</ion-label>
          <ion-textarea v-model="quoteForm.message" />
        </ion-item>
        <ion-button expand="block" @click="submitQuote">Envoyer le devis</ion-button>
      </div>
      <p v-else-if="isArtisan && mission.status === 'open' && myQuote">
        Devis envoyé, en attente de réponse du particulier.
      </p>

      <!-- Artisan: accept/decline assignment -->
      <div v-if="isArtisan && mission.status === 'assigned' && mission.assigned_artisan_id === authId">
        <p>Vous avez été choisi pour cette mission.</p>
        <ion-button expand="block" @click="act(missions.acceptAssignment)">Accepter</ion-button>
        <ion-button expand="block" color="danger" fill="outline" @click="act(missions.declineAssignment)">Refuser</ion-button>
      </div>

      <!-- Artisan: start timer (hourly, accepted) -->
      <div v-if="isArtisan && mission.status === 'accepted' && mission.pricing_type === 'hourly'">
        <ion-button expand="block" @click="act(missions.startTimer)">Démarrer le compteur</ion-button>
      </div>

      <!-- Live timer, in progress -->
      <div v-if="mission.status === 'in_progress'" class="ion-text-center">
        <h2>{{ elapsed }}</h2>
        <ion-button v-if="isParticulier" expand="block" @click="act(missions.end)">Terminer la mission</ion-button>
      </div>

      <!-- Particulier: end an accepted fixed mission -->
      <div v-if="isParticulier && mission.status === 'accepted' && mission.pricing_type === 'fixed'">
        <ion-button expand="block" @click="act(missions.end)">Terminer la mission</ion-button>
      </div>

      <!-- Artisan: submit final amount (fixed, pending_completion) -->
      <div v-if="isArtisan && mission.status === 'pending_completion' && mission.final_amount_proposed === null">
        <ion-item>
          <ion-label position="stacked">Montant final (DT)</ion-label>
          <ion-input v-model.number="finalAmount" type="number" />
        </ion-item>
        <ion-button expand="block" @click="submitAmount">Envoyer le montant</ion-button>
      </div>

      <!-- Particulier: confirm final amount (fixed, pending_completion) -->
      <div v-if="isParticulier && mission.status === 'pending_completion' && mission.final_amount_proposed !== null">
        <p>L'artisan propose: <strong>{{ mission.final_amount_proposed }} DT</strong></p>
        <ion-button expand="block" @click="act(missions.confirmAmount)">Confirmer le montant</ion-button>
      </div>

      <!-- Review CTA -->
      <ion-button
        v-if="mission.status === 'completed'"
        expand="block"
        color="success"
        :router-link="`/missions/${missionId}/review`"
      >
        Laisser un avis
      </ion-button>

      <!-- Messaging -->
      <div v-if="mission.assigned_artisan_id" class="ion-margin-top">
        <h3>Messages</h3>
        <ion-list>
          <ion-item v-for="m in messages" :key="m.id">
            <ion-label>
              <p><strong>{{ m.sender?.name }}:</strong> {{ m.body }}</p>
            </ion-label>
          </ion-item>
        </ion-list>
        <ion-item>
          <ion-input v-model="newMessage" placeholder="Votre message" />
          <ion-button slot="end" @click="sendMessage">Envoyer</ion-button>
        </ion-item>
      </div>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { useRoute } from 'vue-router';
import {
  IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonBackButton, IonContent,
  IonList, IonItem, IonLabel, IonInput, IonTextarea, IonButton,
} from '@ionic/vue';
import { useMissionsStore } from '@/stores/missionsStore';
import { useQuotesStore } from '@/stores/quotesStore';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import * as messageApi from '@/core/apis/message.apis';
import type { Message } from '@/core/apis/message.apis';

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

async function load() {
  await missions.fetchOne(missionId);
  if (mission.value?.assigned_artisan_id) {
    const { data } = await messageApi.listMessages(missionId);
    messages.value = data.data ?? [];
  }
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

onUnmounted(() => window.clearInterval(timerHandle));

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
