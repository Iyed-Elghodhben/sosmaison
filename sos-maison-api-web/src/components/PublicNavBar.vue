<template>
  <ion-header class="public-nav">
    <ion-toolbar>
      <div class="public-nav-inner">
        <router-link to="/" class="brand">
          <ion-icon :icon="hammerOutline" />
          <span>SOSMaison</span>
        </router-link>
        <div class="public-nav-actions">
          <router-link to="/login" class="public-nav-link">{{ t('landing.navLogin') }}</router-link>
          <router-link to="/register?role=artisan" class="public-nav-cta">{{ t('landing.navBecomeArtisan') }}</router-link>
        </div>
      </div>
    </ion-toolbar>
  </ion-header>
</template>

<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import { IonHeader, IonToolbar, IonIcon } from '@ionic/vue';
import { hammerOutline } from 'ionicons/icons';

const { t } = useI18n();
</script>

<style scoped>
.public-nav ion-toolbar {
  --padding-start: var(--app-space-md);
  --padding-end: var(--app-space-md);
}

.public-nav-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  max-width: 1100px;
  margin: 0 auto;
}

.brand {
  display: flex;
  align-items: center;
  gap: 8px;
  font-family: var(--font-display);
  font-weight: 700;
  font-size: 17px;
  color: var(--app-ink);
  text-decoration: none;
  flex-shrink: 0;
}

.brand ion-icon {
  color: var(--ion-color-primary);
  font-size: 20px;
}

.public-nav-actions {
  display: flex;
  align-items: center;
  gap: var(--app-space-md);
}

.public-nav-link {
  color: var(--app-ink-soft);
  text-decoration: none;
  font-size: 13.5px;
  font-weight: 600;
}

.public-nav-cta {
  background: var(--ion-color-primary);
  color: #ffffff;
  text-decoration: none;
  font-size: 13.5px;
  font-weight: 700;
  padding: 8px 16px;
  border-radius: var(--app-radius-sm);
  transition: background-color 0.15s ease;
}

.public-nav-cta:hover {
  background: var(--ion-color-primary-shade);
}
</style>
