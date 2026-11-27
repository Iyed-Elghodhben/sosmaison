<template>
  <ion-page>
    <ion-content class="ion-padding">
      <h1 class="page-title">Mon profil</h1>

      <div v-if="profile" class="profile-card">
        <div class="profile-card-top">
          <div class="profile-avatar"><ion-icon :icon="personCircleOutline" /></div>
          <div class="profile-card-body">
            <h2>{{ profile.company_name || auth.user?.name }}</h2>
            <div class="profile-rating">
              <ion-icon :icon="star" />
              <span>{{ profile.rating_avg || 0 }}</span>
              <span class="profile-rating-count">({{ profile.rating_count }} avis)</span>
            </div>
          </div>
          <span class="availability-chip" :class="`availability-chip--${profile.availability_status}`">
            {{ AVAILABILITY_LABELS[profile.availability_status] }}
          </span>
        </div>
        <router-link to="/profile/artisan/categories" class="quick-action-pill">
          <ion-icon :icon="pricetagOutline" />
          Mes domaines d'activité
        </router-link>
      </div>

      <div class="profile-actions">
        <ion-button expand="block" fill="outline" :disabled="switching" @click="switchRole">
          <ion-icon slot="start" :icon="swapHorizontalOutline" />
          Passer en mode particulier
        </ion-button>
        <button type="button" class="logout-link" @click="logout">
          <ion-icon :icon="logOutOutline" />
          Se déconnecter
        </button>
      </div>

      <form v-if="profile" class="card" @submit.prevent="save">
        <h3 class="section-title">Informations</h3>
        <ion-item lines="full">
          <ion-label position="stacked">Nom de l'entreprise</ion-label>
          <ion-input v-model="profile.company_name" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">Téléphone</ion-label>
          <ion-input v-model="profile.phone" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">Adresse</ion-label>
          <ion-input v-model="profile.address" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">Site web</ion-label>
          <ion-input v-model="profile.website" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">Page Facebook</ion-label>
          <ion-input v-model="profile.fb_page" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">Taux horaire (DT/h)</ion-label>
          <ion-input v-model.number="profile.hourly_rate" type="number" />
        </ion-item>
        <ion-item lines="full">
          <ion-label>Préférence</ion-label>
          <ion-select v-model="profile.pricing_preference" interface="action-sheet">
            <ion-select-option value="hourly">Horaire</ion-select-option>
            <ion-select-option value="fixed">Forfait</ion-select-option>
            <ion-select-option value="both">Les deux</ion-select-option>
          </ion-select>
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">Rayon d'intervention (km)</ion-label>
          <ion-input v-model.number="profile.intervention_radius_km" type="number" />
        </ion-item>
        <ion-item lines="none">
          <ion-label>Disponibilité</ion-label>
          <ion-select v-model="profile.availability_status" interface="action-sheet">
            <ion-select-option value="available">Disponible</ion-select-option>
            <ion-select-option value="busy">Occupé</ion-select-option>
            <ion-select-option value="offline">Hors ligne</ion-select-option>
          </ion-select>
        </ion-item>

        <ion-button expand="block" fill="outline" class="ion-margin-top" @click="useMyLocation">
          <ion-icon slot="start" :icon="locationOutline" />
          {{ profile.lat ? 'Position mise à jour' : 'Utiliser ma position actuelle' }}
        </ion-button>

        <ion-button expand="block" type="submit" class="ion-margin-top" :disabled="loading">Enregistrer</ion-button>
      </form>

      <div class="card">
        <h3 class="portfolio-title">Mon portfolio</h3>
        <p class="hint">Partagez les photos d'un chantier (avant/après, étapes...) pour rassurer les particuliers.</p>

        <div v-for="project in profile?.portfolio_projects" :key="project.id" class="portfolio-project">
          <div class="portfolio-project-head">
            <p v-if="project.caption" class="portfolio-project-caption">{{ project.caption }}</p>
            <button type="button" class="portfolio-project-remove" @click="removeProject(project.id)">
              <ion-icon :icon="trashOutline" />
            </button>
          </div>
          <div class="portfolio-grid">
            <div v-for="item in project.items" :key="item.id" class="portfolio-tile">
              <img :src="item.image_url" alt="Réalisation" />
              <button type="button" class="portfolio-remove" @click="removeItem(project.id, item.id)">
                <ion-icon :icon="closeCircle" />
              </button>
            </div>
          </div>
        </div>

        <ion-item lines="full">
          <ion-label position="stacked">Légende du chantier (optionnel)</ion-label>
          <ion-input v-model="newCaption" placeholder="Ex : Rénovation salle de bain" />
        </ion-item>
        <input ref="fileInput" type="file" accept="image/*" multiple class="hidden-file-input" @change="onFilesSelected" />
        <ion-button expand="block" fill="outline" class="ion-margin-top" :disabled="uploadingProject" @click="fileInput?.click()">
          <ion-icon slot="start" :icon="cameraOutline" />
          Ajouter des photos
        </ion-button>
      </div>
    </ion-content>
    <BottomTabBar />
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import {
  IonPage, IonContent,
  IonItem, IonLabel, IonInput, IonButton, IonSelect, IonSelectOption, IonIcon,
} from '@ionic/vue';
import { logOutOutline, personCircleOutline, star, locationOutline, pricetagOutline, cameraOutline, closeCircle, trashOutline, swapHorizontalOutline } from 'ionicons/icons';
import { Geolocation } from '@capacitor/geolocation';
import * as profileApi from '@/core/apis/profile.apis';
import type { ArtisanProfile } from '@/core/apis/profile.apis';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import { useRouter } from 'vue-router';
import BottomTabBar from '@/components/BottomTabBar.vue';

const AVAILABILITY_LABELS: Record<string, string> = {
  available: 'Disponible',
  busy: 'Occupé',
  offline: 'Hors ligne',
};

const profile = ref<ArtisanProfile | null>(null);
const loading = ref(false);
const switching = ref(false);
const uploadingProject = ref(false);
const newCaption = ref('');
const fileInput = ref<HTMLInputElement>();
const auth = useAuthStore();
const toast = useToastStore();
const router = useRouter();

onMounted(async () => {
  const { data } = await profileApi.getArtisanProfile();
  profile.value = data.data!;
});

async function useMyLocation() {
  try {
    const position = await Geolocation.getCurrentPosition();
    profile.value!.lat = position.coords.latitude;
    profile.value!.lng = position.coords.longitude;
  } catch (e: any) {
    toast.show(e?.message || 'Impossible de récupérer la position.', 'danger');
  }
}

async function save() {
  loading.value = true;
  try {
    const { data } = await profileApi.updateArtisanProfile(profile.value!);
    profile.value = data.data!;
    toast.show('Profil mis à jour.');
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    loading.value = false;
  }
}

async function onFilesSelected(event: Event) {
  const input = event.target as HTMLInputElement;
  const files = input.files ? Array.from(input.files) : [];
  if (!files.length) return;

  uploadingProject.value = true;
  try {
    const { data } = await profileApi.addPortfolioProject(files, newCaption.value || undefined);
    profile.value!.portfolio_projects = [data.data!, ...(profile.value!.portfolio_projects ?? [])];
    newCaption.value = '';
    toast.show(files.length > 1 ? 'Photos ajoutées.' : 'Photo ajoutée.');
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    uploadingProject.value = false;
    input.value = '';
  }
}

async function removeProject(projectId: number) {
  try {
    await profileApi.deletePortfolioProject(projectId);
    profile.value!.portfolio_projects = profile.value!.portfolio_projects?.filter((p) => p.id !== projectId) ?? [];
    toast.show('Projet supprimé.');
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function removeItem(projectId: number, itemId: number) {
  try {
    await profileApi.deletePortfolioItem(itemId);
    const project = profile.value!.portfolio_projects?.find((p) => p.id === projectId);
    if (project) project.items = project.items.filter((i) => i.id !== itemId);
    toast.show('Photo supprimée.');
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function switchRole() {
  switching.value = true;
  try {
    await auth.switchRole();
    toast.show('Vous êtes maintenant en mode particulier.');
    router.replace('/missions/post');
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    switching.value = false;
  }
}

async function logout() {
  await auth.logout();
  router.push('/login');
}
</script>

<style scoped>
.profile-card {
  background: var(--app-brand-tint);
  border-radius: var(--app-radius-lg);
  padding: var(--app-space-md);
  margin-bottom: var(--app-space-sm);
}

.profile-card-top {
  display: flex;
  align-items: center;
  gap: var(--app-space-md);
  margin-bottom: var(--app-space-sm);
}

.profile-avatar {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: var(--app-surface);
  display: flex;
  align-items: center;
  justify-content: center;
  flex: none;
}

.profile-avatar ion-icon {
  font-size: 34px;
  color: var(--ion-color-primary);
}

.profile-card-body {
  flex: 1;
  min-width: 0;
}

.profile-card-body h2 {
  font-family: var(--font-display);
  font-size: 18px;
  font-weight: 700;
  margin: 0 0 2px;
  color: var(--app-ink);
}

.profile-rating {
  display: flex;
  align-items: center;
  gap: 4px;
  font-family: var(--font-mono);
  font-size: 12.5px;
  font-weight: 600;
  color: var(--app-ink);
}

.profile-rating ion-icon {
  color: var(--ion-color-secondary);
  font-size: 15px;
}

.profile-rating-count {
  color: var(--app-ink-soft);
  font-weight: 400;
}

.availability-chip {
  font-family: var(--font-mono);
  font-size: 11px;
  font-weight: 600;
  padding: 4px 10px;
  border-radius: 999px;
  white-space: nowrap;
}

.availability-chip--available { background: var(--status-completed-bg); color: var(--status-completed-fg); }
.availability-chip--busy { background: var(--status-assigned-bg); color: var(--status-assigned-fg); }
.availability-chip--offline { background: var(--status-reviewed-bg); color: var(--status-reviewed-fg); }

.quick-action-pill {
  display: flex;
  align-items: center;
  gap: var(--app-space-sm);
  width: 100%;
  background: var(--app-surface);
  color: var(--ion-color-primary);
  border: 1px solid var(--app-line);
  border-radius: 999px;
  padding: 11px var(--app-space-md);
  font: inherit;
  font-size: 13.5px;
  font-weight: 700;
  text-decoration: none;
}

.quick-action-pill ion-icon {
  font-size: 18px;
  flex: none;
}

.profile-actions {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: var(--app-space-sm);
  margin-bottom: var(--app-space-lg);
}

.logout-link {
  display: flex;
  align-items: center;
  gap: 6px;
  background: none;
  border: none;
  padding: var(--app-space-xs);
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  color: var(--app-ink-soft);
}

.logout-link ion-icon {
  font-size: 16px;
}

.card {
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md) var(--app-space-md) var(--app-space-lg);
  margin-bottom: var(--app-space-md);
}

.section-title {
  font-family: var(--font-display);
  font-size: 15px;
  font-weight: 700;
  color: var(--app-ink);
  margin: 0 0 var(--app-space-md);
}

.portfolio-title {
  font-family: var(--font-display);
  font-size: 16px;
  font-weight: 700;
  color: var(--app-ink);
  margin: 0 0 4px;
}

.hint {
  font-size: 13px;
  color: var(--app-ink-soft);
  margin: 0 0 var(--app-space-md);
}

.portfolio-project {
  margin-bottom: var(--app-space-md);
  padding-bottom: var(--app-space-md);
  border-bottom: 1px solid var(--app-line);
}

.portfolio-project-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--app-space-sm);
  margin-bottom: var(--app-space-sm);
}

.portfolio-project-caption {
  font-size: 13.5px;
  font-weight: 600;
  color: var(--app-ink);
  margin: 0;
}

.portfolio-project-remove {
  background: none;
  border: none;
  padding: 4px;
  color: var(--app-ink-soft);
  flex: none;
}

.portfolio-project-remove ion-icon {
  font-size: 17px;
}

.portfolio-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: var(--app-space-sm);
}

.portfolio-tile {
  position: relative;
}

.portfolio-tile img {
  width: 100%;
  aspect-ratio: 1;
  object-fit: cover;
  border-radius: var(--app-radius-sm);
  background: var(--app-line);
}

.portfolio-remove {
  position: absolute;
  top: 4px;
  right: 4px;
  background: rgba(28, 43, 58, 0.55);
  border: none;
  border-radius: 50%;
  width: 22px;
  height: 22px;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0;
}

.portfolio-remove ion-icon {
  color: #ffffff;
  font-size: 16px;
}

.hidden-file-input {
  display: none;
}
</style>
