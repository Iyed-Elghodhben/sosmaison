<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-buttons slot="start"><ion-back-button default-href="/login" /></ion-buttons>
        <ion-title>Créer un compte</ion-title>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <ion-segment v-model="role" class="role-segment">
        <ion-segment-button value="particulier">
          <ion-icon :icon="personOutline" />
          <ion-label>Particulier</ion-label>
        </ion-segment-button>
        <ion-segment-button value="artisan">
          <ion-icon :icon="hammerOutline" />
          <ion-label>Artisan</ion-label>
        </ion-segment-button>
      </ion-segment>

      <form class="card" @submit.prevent="submit">
        <ion-item lines="full">
          <ion-label position="stacked">Nom</ion-label>
          <ion-input v-model="name" required />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">Téléphone</ion-label>
          <ion-input v-model="phone" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">Email</ion-label>
          <ion-input v-model="email" type="email" required />
        </ion-item>
        <ion-item lines="none">
          <ion-label position="stacked">Mot de passe</ion-label>
          <ion-input v-model="password" type="password" required />
        </ion-item>

        <ion-button expand="block" class="ion-margin-top" type="submit" :disabled="loading">
          Créer mon compte
        </ion-button>
      </form>
      <ion-button expand="block" fill="clear" router-link="/login">
        J'ai déjà un compte
      </ion-button>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import {
  IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonBackButton, IonContent,
  IonItem, IonLabel, IonInput, IonButton, IonSegment, IonSegmentButton, IonIcon,
} from '@ionic/vue';
import { personOutline, hammerOutline } from 'ionicons/icons';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';

const role = ref<'particulier' | 'artisan'>('particulier');
const name = ref('');
const phone = ref('');
const email = ref('');
const password = ref('');
const loading = ref(false);
const auth = useAuthStore();
const toast = useToastStore();
const router = useRouter();

async function submit() {
  loading.value = true;
  try {
    await auth.register({ name: name.value, email: email.value, password: password.value, role: role.value, phone: phone.value });
    router.push(auth.isArtisan ? '/missions/browse' : '/missions/post');
  } catch (e) {
    toast.show(errorMessage(e, "Impossible de créer le compte."), 'danger');
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
.role-segment {
  margin-bottom: var(--app-space-md);
}

.card {
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md) var(--app-space-md) var(--app-space-lg);
}
</style>
