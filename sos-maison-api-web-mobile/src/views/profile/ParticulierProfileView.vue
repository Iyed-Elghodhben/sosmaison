<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-title>Mon profil</ion-title>
        <ion-buttons slot="end">
          <ion-button @click="logout">Déconnexion</ion-button>
        </ion-buttons>
      </ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <form @submit.prevent="save" v-if="profile">
        <ion-item>
          <ion-label position="stacked">Nom de l'entreprise (optionnel)</ion-label>
          <ion-input v-model="profile.company_name" />
        </ion-item>
        <ion-item>
          <ion-label position="stacked">Téléphone</ion-label>
          <ion-input v-model="profile.phone" />
        </ion-item>
        <ion-item>
          <ion-label position="stacked">Adresse</ion-label>
          <ion-input v-model="profile.address" />
        </ion-item>
        <ion-button expand="block" class="ion-margin-top" type="submit" :disabled="loading">
          Enregistrer
        </ion-button>
      </form>

      <ion-button expand="block" fill="outline" router-link="/missions/post">
        Publier une mission
      </ion-button>
      <ion-button expand="block" fill="clear" router-link="/missions/mine">
        Mes missions
      </ion-button>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonContent, IonItem, IonLabel, IonInput, IonButton } from '@ionic/vue';
import * as profileApi from '@/core/apis/profile.apis';
import type { ParticulierProfile } from '@/core/apis/profile.apis';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';

const profile = ref<ParticulierProfile | null>(null);
const loading = ref(false);
const auth = useAuthStore();
const toast = useToastStore();
const router = useRouter();

onMounted(async () => {
  const { data } = await profileApi.getParticulierProfile();
  profile.value = data.data!;
});

async function save() {
  loading.value = true;
  try {
    const { data } = await profileApi.updateParticulierProfile(profile.value!);
    profile.value = data.data!;
    toast.show('Profil mis à jour.');
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    loading.value = false;
  }
}

async function logout() {
  await auth.logout();
  router.push('/login');
}
</script>
