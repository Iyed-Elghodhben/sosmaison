<template>
  <ion-page>
    <ion-header>
      <ion-toolbar><ion-title>Créer un compte</ion-title></ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <form @submit.prevent="submit">
        <ion-segment v-model="role">
          <ion-segment-button value="particulier">
            <ion-label>Particulier</ion-label>
          </ion-segment-button>
          <ion-segment-button value="artisan">
            <ion-label>Artisan</ion-label>
          </ion-segment-button>
        </ion-segment>

        <ion-item>
          <ion-label position="stacked">Nom</ion-label>
          <ion-input v-model="name" required />
        </ion-item>
        <ion-item>
          <ion-label position="stacked">Téléphone</ion-label>
          <ion-input v-model="phone" />
        </ion-item>
        <ion-item>
          <ion-label position="stacked">Email</ion-label>
          <ion-input v-model="email" type="email" required />
        </ion-item>
        <ion-item>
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
  IonPage, IonHeader, IonToolbar, IonTitle, IonContent,
  IonItem, IonLabel, IonInput, IonButton, IonSegment, IonSegmentButton,
} from '@ionic/vue';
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
