<template>
  <ion-page>
    <ion-header class="ion-no-border">
      <ion-toolbar />
    </ion-header>
    <ion-content class="ion-padding">
      <div class="brand">
        <div class="brand-mark"><ion-icon :icon="hammerOutline" /></div>
        <h1>SOSMaison</h1>
        <p>Trouvez un artisan de confiance, près de chez vous.</p>
      </div>

      <form class="card" @submit.prevent="submit">
        <ion-item lines="full">
          <ion-label position="stacked">Email</ion-label>
          <ion-input v-model="email" type="email" required placeholder="vous@exemple.com" />
        </ion-item>
        <ion-item lines="none">
          <ion-label position="stacked">Mot de passe</ion-label>
          <ion-input v-model="password" type="password" required />
        </ion-item>
        <ion-button expand="block" class="ion-margin-top" type="submit" :disabled="loading">
          Se connecter
        </ion-button>
      </form>
      <ion-button expand="block" fill="clear" router-link="/register">
        Créer un compte
      </ion-button>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { IonPage, IonHeader, IonToolbar, IonContent, IonItem, IonLabel, IonInput, IonButton, IonIcon } from '@ionic/vue';
import { hammerOutline } from 'ionicons/icons';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';

const email = ref('');
const password = ref('');
const loading = ref(false);
const auth = useAuthStore();
const toast = useToastStore();
const router = useRouter();

async function submit() {
  loading.value = true;
  try {
    await auth.login(email.value, password.value);
    router.push(auth.isArtisan ? '/missions/browse' : '/missions/post');
  } catch (e) {
    toast.show(errorMessage(e, 'Identifiants invalides.'), 'danger');
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
.brand {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  padding: var(--app-space-sm) 0 var(--app-space-xl);
}

.brand-mark {
  width: 64px;
  height: 64px;
  border-radius: var(--app-radius-lg);
  background: var(--ion-color-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: var(--app-space-md);
  box-shadow: var(--app-shadow-card);
}

.brand-mark ion-icon {
  font-size: 32px;
  color: #ffffff;
}

.brand h1 {
  font-size: 22px;
  font-weight: 700;
  margin: 0 0 4px;
  color: var(--app-ink);
}

.brand p {
  font-size: 13.5px;
  color: var(--app-ink-soft);
  margin: 0;
}

.card {
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md) var(--app-space-md) var(--app-space-lg);
}
</style>
