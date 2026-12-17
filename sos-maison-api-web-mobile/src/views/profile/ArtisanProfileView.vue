<template>
  <ion-page>
    <ion-content class="ion-padding">
      <h1 class="page-title">{{ t('profile.title') }}</h1>

      <div v-if="!profile" class="profile-card">
        <div class="profile-card-top">
          <ion-skeleton-text :animated="true" class="profile-avatar profile-avatar-skeleton" />
          <div class="profile-card-body">
            <ion-skeleton-text :animated="true" style="width: 60%; height: 18px" />
            <ion-skeleton-text :animated="true" style="width: 40%; height: 13px; margin-top: 6px" />
          </div>
          <ion-skeleton-text :animated="true" class="availability-chip-skeleton" />
        </div>
        <ion-skeleton-text :animated="true" class="quick-action-pill-skeleton" />
      </div>
      <div v-else class="profile-card">
        <div class="profile-card-top">
          <div class="profile-avatar"><ion-icon :icon="personCircleOutline" /></div>
          <div class="profile-card-body">
            <h2>{{ profile.company_name || auth.user?.name }}</h2>
            <div class="profile-rating">
              <ion-icon :icon="star" />
              <span>{{ profile.rating_avg || 0 }}</span>
              <span class="profile-rating-count">{{ t('artisans.reviewCount', { count: profile.rating_count }) }}</span>
            </div>
          </div>
          <span class="availability-chip" :class="`availability-chip--${profile.availability_status}`">
            {{ t(`availability.${profile.availability_status}`) }}
          </span>
        </div>
        <router-link to="/profile/artisan/categories" class="quick-action-pill">
          <ion-icon :icon="pricetagOutline" />
          {{ t('profile.myCategories') }}
        </router-link>
      </div>

      <div v-if="!stats" class="card stats-card">
        <h3 class="section-title">{{ t('profile.myStats') }}</h3>
        <div class="stats-grid">
          <div v-for="i in 3" :key="i" class="stat-tile">
            <ion-skeleton-text :animated="true" style="width: 60%; height: 16px" />
            <ion-skeleton-text :animated="true" style="width: 80%; height: 10px; margin-top: 4px" />
          </div>
        </div>
      </div>
      <div v-else class="card stats-card">
        <h3 class="section-title">{{ t('profile.myStats') }}</h3>
        <div v-if="stats.badges.length" class="badge-row">
          <span v-for="b in stats.badges" :key="b" class="badge-chip">{{ t(`badges.${toCamel(b)}`) }}</span>
        </div>
        <div class="stats-grid">
          <div class="stat-tile">
            <span class="stat-value">{{ stats.completed_count }}</span>
            <span class="stat-label">{{ t('profile.statsCompleted') }}</span>
          </div>
          <div class="stat-tile">
            <span class="stat-value">{{ stats.total_earned }} DT</span>
            <span class="stat-label">{{ t('profile.totalEarned') }}</span>
          </div>
          <div class="stat-tile">
            <span class="stat-value">{{ stats.this_month_earned }} DT</span>
            <span class="stat-label">{{ t('profile.thisMonthEarned') }}</span>
          </div>
        </div>
      </div>

      <div class="profile-actions">
        <LanguageSwitcher />
        <ion-button expand="block" fill="outline" :disabled="switching" @click="switchRole">
          <ion-icon slot="start" :icon="swapHorizontalOutline" />
          {{ t('profile.switchToParticulier') }}
        </ion-button>
        <button type="button" class="logout-link" @click="logout">
          <ion-icon :icon="logOutOutline" />
          {{ t('common.logout') }}
        </button>
      </div>

      <div v-if="!profile" class="card">
        <h3 class="section-title">{{ t('profile.info') }}</h3>
        <div v-for="i in 7" :key="i" class="field-skeleton-row">
          <ion-skeleton-text :animated="true" style="width: 35%; height: 11px" />
          <ion-skeleton-text :animated="true" style="width: 100%; height: 18px; margin-top: 6px" />
        </div>
      </div>
      <form v-else class="card" @submit.prevent="save">
        <h3 class="section-title">{{ t('profile.info') }}</h3>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.companyName') }}</ion-label>
          <ion-input v-model="profile.company_name" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.phone') }}</ion-label>
          <ion-input v-model="profile.phone" />
        </ion-item>
        <div class="phone-confirm-row">
          <span v-if="profile.phone_verified_at" class="phone-confirmed-chip">
            <ion-icon :icon="checkmarkCircle" />
            {{ t('profile.phoneConfirmed') }}
          </span>
          <ion-button v-else-if="profile.phone" fill="outline" size="small" :disabled="confirmingPhone" @click="confirmPhone">
            {{ t('profile.confirmPhone') }}
          </ion-button>
        </div>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.idCardNumber') }}</ion-label>
          <ion-input v-model="profile.id_card_number" />
        </ion-item>
        <p class="hint">{{ t('profile.idCardNumberHint') }}</p>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.address') }}</ion-label>
          <ion-input v-model="profile.address" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.website') }}</ion-label>
          <ion-input v-model="profile.website" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.facebookPage') }}</ion-label>
          <ion-input v-model="profile.fb_page" />
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.hourlyRateField') }}</ion-label>
          <ion-input v-model.number="profile.hourly_rate" type="number" />
        </ion-item>
        <ion-item lines="full">
          <ion-label>{{ t('profile.preference') }}</ion-label>
          <ion-select v-model="profile.pricing_preference" interface="action-sheet">
            <ion-select-option value="hourly">{{ t('profile.preferenceHourly') }}</ion-select-option>
            <ion-select-option value="fixed">{{ t('profile.preferenceFixed') }}</ion-select-option>
            <ion-select-option value="both">{{ t('profile.preferenceBoth') }}</ion-select-option>
          </ion-select>
        </ion-item>
        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.interventionRadius') }}</ion-label>
          <ion-input v-model.number="profile.intervention_radius_km" type="number" />
        </ion-item>
        <ion-item lines="none">
          <ion-label>{{ t('profile.availability') }}</ion-label>
          <ion-select v-model="profile.availability_status" interface="action-sheet">
            <ion-select-option value="available">{{ t('availability.available') }}</ion-select-option>
            <ion-select-option value="busy">{{ t('availability.busy') }}</ion-select-option>
            <ion-select-option value="offline">{{ t('availability.offline') }}</ion-select-option>
          </ion-select>
        </ion-item>

        <ion-button expand="block" fill="outline" class="ion-margin-top" @click="useMyLocation">
          <ion-icon slot="start" :icon="locationOutline" />
          {{ profile.lat ? t('common.updatePosition') : t('common.useMyLocation') }}
        </ion-button>

        <ion-button expand="block" type="submit" class="ion-margin-top" :disabled="loading">{{ t('common.save') }}</ion-button>
      </form>

      <div class="card">
        <h3 class="portfolio-title">{{ t('profile.myPortfolio') }}</h3>
        <p class="hint">{{ t('profile.portfolioHint') }}</p>

        <div v-if="!profile" class="portfolio-grid">
          <ion-skeleton-text v-for="i in 3" :key="i" :animated="true" class="portfolio-tile-skeleton" />
        </div>

        <div v-for="project in profile?.portfolio_projects" :key="project.id" class="portfolio-project">
          <div class="portfolio-project-head">
            <p v-if="project.caption" class="portfolio-project-caption">{{ project.caption }}</p>
            <button type="button" class="portfolio-project-remove" @click="removeProject(project.id)">
              <ion-icon :icon="trashOutline" />
            </button>
          </div>
          <div class="portfolio-grid">
            <div v-for="item in project.items" :key="item.id" class="portfolio-tile">
              <img :src="item.image_url" :alt="t('artisans.achievementAlt')" />
              <button type="button" class="portfolio-remove" @click="removeItem(project.id, item.id)">
                <ion-icon :icon="closeCircle" />
              </button>
            </div>
          </div>
        </div>

        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.projectCaption') }}</ion-label>
          <ion-input v-model="newCaption" :placeholder="t('profile.projectCaptionPlaceholder')" />
        </ion-item>
        <input ref="fileInput" type="file" accept="image/*" multiple class="hidden-file-input" @change="onFilesSelected" />
        <ion-button expand="block" fill="outline" class="ion-margin-top" :disabled="uploadingProject" @click="fileInput?.click()">
          <ion-icon slot="start" :icon="cameraOutline" />
          {{ t('profile.addPhotos') }}
        </ion-button>
      </div>

      <div class="card">
        <h3 class="portfolio-title">{{ t('profile.quoteTemplates') }}</h3>
        <p class="hint">{{ t('profile.quoteTemplatesHint') }}</p>

        <div v-if="!stats" class="template-row-skeleton-wrap">
          <div v-for="i in 2" :key="i" class="template-row">
            <div class="template-row-body">
              <ion-skeleton-text :animated="true" style="width: 40%; height: 13px" />
              <ion-skeleton-text :animated="true" style="width: 90%; height: 11px; margin-top: 4px" />
            </div>
          </div>
        </div>

        <div v-for="tpl in quoteTemplates" :key="tpl.id" class="template-row">
          <div class="template-row-body">
            <strong>{{ tpl.label }}</strong>
            <p>{{ tpl.message }}</p>
          </div>
          <button type="button" class="portfolio-project-remove" @click="removeTemplate(tpl.id)">
            <ion-icon :icon="trashOutline" />
          </button>
        </div>

        <ion-item lines="full">
          <ion-label position="stacked">{{ t('profile.templateLabel') }}</ion-label>
          <ion-input v-model="newTemplateLabel" :placeholder="t('profile.templateLabelPlaceholder')" />
        </ion-item>
        <ion-item lines="none">
          <ion-label position="stacked">{{ t('profile.templateMessage') }}</ion-label>
          <ion-textarea v-model="newTemplateMessage" />
        </ion-item>
        <ion-button expand="block" fill="outline" class="ion-margin-top" :disabled="!newTemplateLabel || !newTemplateMessage" @click="addTemplate">
          {{ t('profile.addTemplate') }}
        </ion-button>
      </div>
    </ion-content>
    <BottomTabBar />
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import {
  IonPage, IonContent,
  IonItem, IonLabel, IonInput, IonTextarea, IonButton, IonSelect, IonSelectOption, IonIcon, IonSkeletonText,
} from '@ionic/vue';
import { logOutOutline, personCircleOutline, star, locationOutline, pricetagOutline, cameraOutline, closeCircle, trashOutline, swapHorizontalOutline, checkmarkCircle } from 'ionicons/icons';
import { Geolocation } from '@capacitor/geolocation';
import * as profileApi from '@/core/apis/profile.apis';
import type { ArtisanProfile, ArtisanStats, QuoteTemplate } from '@/core/apis/profile.apis';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';
import { useRouter } from 'vue-router';
import BottomTabBar from '@/components/BottomTabBar.vue';
import LanguageSwitcher from '@/components/LanguageSwitcher.vue';

const { t } = useI18n();

const profile = ref<ArtisanProfile | null>(null);
const stats = ref<ArtisanStats | null>(null);
const quoteTemplates = ref<QuoteTemplate[]>([]);
const newTemplateLabel = ref('');
const newTemplateMessage = ref('');
const loading = ref(false);
const switching = ref(false);
const confirmingPhone = ref(false);
const uploadingProject = ref(false);
const newCaption = ref('');
const fileInput = ref<HTMLInputElement>();
const auth = useAuthStore();
const toast = useToastStore();
const router = useRouter();

onMounted(async () => {
  const { data } = await profileApi.getArtisanProfile();
  profile.value = data.data!;

  const [statsRes, templatesRes] = await Promise.all([
    profileApi.getArtisanStats(),
    profileApi.listQuoteTemplates(),
  ]);
  stats.value = statsRes.data.data!;
  quoteTemplates.value = templatesRes.data.data ?? [];
});

function toCamel(slug: string) {
  return slug.replace(/_([a-z])/g, (_, c) => c.toUpperCase());
}

async function addTemplate() {
  try {
    const { data } = await profileApi.createQuoteTemplate(newTemplateLabel.value, newTemplateMessage.value);
    quoteTemplates.value = [data.data!, ...quoteTemplates.value];
    newTemplateLabel.value = '';
    newTemplateMessage.value = '';
    toast.show(t('profile.templateAdded'));
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function removeTemplate(id: number) {
  try {
    await profileApi.deleteQuoteTemplate(id);
    quoteTemplates.value = quoteTemplates.value.filter((tpl) => tpl.id !== id);
    toast.show(t('profile.templateDeleted'));
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function useMyLocation() {
  try {
    const position = await Geolocation.getCurrentPosition();
    profile.value!.lat = position.coords.latitude;
    profile.value!.lng = position.coords.longitude;
  } catch (e: any) {
    toast.show(e?.message || t('common.locationError'), 'danger');
  }
}

async function save() {
  loading.value = true;
  try {
    const { data } = await profileApi.updateArtisanProfile(profile.value!);
    profile.value = data.data!;
    toast.show(t('profile.updated'));
    // id_card_number affects the "id_declared" badge, which lives on the
    // stats response, not the profile one — refetch so it shows up without
    // needing a full page remount.
    const statsRes = await profileApi.getArtisanStats();
    stats.value = statsRes.data.data!;
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    loading.value = false;
  }
}

async function confirmPhone() {
  confirmingPhone.value = true;
  try {
    const { data } = await profileApi.confirmArtisanPhone();
    // Merge in just the field that changed — replacing the whole profile
    // object would silently discard any other field the artisan was
    // mid-editing (e.g. an ID card number not yet saved).
    profile.value!.phone_verified_at = data.data!.phone_verified_at;
    toast.show(t('profile.phoneConfirmedToast'));
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    confirmingPhone.value = false;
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
    toast.show(files.length > 1 ? t('profile.photosAdded') : t('profile.photoAdded'));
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
    toast.show(t('profile.projectDeleted'));
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function removeItem(projectId: number, itemId: number) {
  try {
    await profileApi.deletePortfolioItem(itemId);
    const project = profile.value!.portfolio_projects?.find((p) => p.id === projectId);
    if (project) project.items = project.items.filter((i) => i.id !== itemId);
    toast.show(t('profile.photoDeleted'));
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  }
}

async function switchRole() {
  switching.value = true;
  try {
    await auth.switchRole();
    toast.show(t('profile.switchedToParticulier'));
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

.stats-card {
  margin-bottom: var(--app-space-sm);
}

.badge-row {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: var(--app-space-sm);
}

.badge-chip {
  font-size: 11px;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 999px;
  background: var(--app-brand-tint);
  color: var(--ion-color-primary);
  white-space: nowrap;
}

.phone-confirm-row {
  margin: -4px 0 var(--app-space-sm);
}

.phone-confirmed-chip {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  font-weight: 600;
  color: var(--status-completed-fg);
}

.phone-confirmed-chip ion-icon {
  font-size: 15px;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: var(--app-space-sm);
}

.stat-tile {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  background: var(--ion-background-color);
  border-radius: var(--app-radius-md);
  padding: var(--app-space-sm);
}

.stat-value {
  font-family: var(--font-mono);
  font-size: 16px;
  font-weight: 700;
  color: var(--ion-color-primary);
}

.stat-label {
  font-size: 10.5px;
  color: var(--app-ink-soft);
  margin-top: 2px;
}

.template-row {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: var(--app-space-sm);
  padding: var(--app-space-sm) 0;
  border-bottom: 1px solid var(--app-line);
}

.template-row-body strong {
  font-size: 13.5px;
  font-weight: 700;
  color: var(--app-ink);
}

.template-row-body p {
  font-size: 12.5px;
  color: var(--app-ink-soft);
  margin: 2px 0 0;
}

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

.profile-actions > :deep(.language-switcher) {
  width: 100%;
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

.profile-avatar-skeleton {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  flex: none;
  margin: 0;
}

.availability-chip-skeleton {
  width: 56px;
  height: 22px;
  border-radius: 999px;
  flex: none;
}

.quick-action-pill-skeleton {
  width: 100%;
  height: 40px;
  border-radius: 999px;
  margin-top: var(--app-space-sm);
}

.field-skeleton-row {
  margin-bottom: var(--app-space-md);
}

.portfolio-tile-skeleton {
  width: 100%;
  aspect-ratio: 1;
  border-radius: var(--app-radius-sm);
}

.template-row-skeleton-wrap {
  margin-bottom: var(--app-space-sm);
}
</style>
