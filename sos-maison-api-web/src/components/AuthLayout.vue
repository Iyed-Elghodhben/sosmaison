<template>
  <div class="auth-layout">
    <div class="auth-side">
      <div class="side-glow" />
      <div class="brand-mark"><ion-icon :icon="hammerOutline" /></div>
      <h2>SOSMaison</h2>
      <p class="side-tagline">{{ t('auth.tagline') }}</p>
      <ul class="side-points">
        <li v-for="point in points" :key="point">
          <ion-icon :icon="checkmarkCircleOutline" />
          <span>{{ point }}</span>
        </li>
      </ul>
    </div>
    <div class="auth-main">
      <slot />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { IonIcon } from '@ionic/vue';
import { hammerOutline, checkmarkCircleOutline } from 'ionicons/icons';

const { t } = useI18n();
const points = computed(() => [
  t('landing.trust1Title'),
  t('landing.trust3Title'),
  t('landing.trust4Title'),
]);
</script>

<style scoped>
.auth-layout {
  display: flex;
  min-height: 100%;
}

.auth-side {
  position: relative;
  flex: 0 0 38%;
  max-width: 440px;
  background: linear-gradient(155deg, var(--ion-color-primary), var(--ion-color-primary-shade));
  color: #ffffff;
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: var(--app-space-xl);
  overflow: hidden;
}

.side-glow {
  position: absolute;
  top: -60px;
  inset-inline-end: -60px;
  width: 260px;
  height: 260px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(255, 255, 255, 0.16), transparent 70%);
}

.brand-mark {
  position: relative;
  width: 56px;
  height: 56px;
  border-radius: var(--app-radius-lg);
  background: rgba(255, 255, 255, 0.16);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: var(--app-space-md);
}

.brand-mark ion-icon {
  font-size: 28px;
  color: #ffffff;
}

.auth-side h2 {
  position: relative;
  font-family: var(--font-display);
  font-size: 26px;
  font-weight: 700;
  margin: 0 0 8px;
}

.side-tagline {
  position: relative;
  font-size: 14px;
  opacity: 0.9;
  margin: 0 0 var(--app-space-lg);
  max-width: 30ch;
}

.side-points {
  position: relative;
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: var(--app-space-sm);
}

.side-points li {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13.5px;
  font-weight: 600;
}

.side-points ion-icon {
  font-size: 16px;
  flex-shrink: 0;
}

.auth-main {
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: var(--app-space-xl) var(--app-space-md);
}

@media (max-width: 860px) {
  .auth-side {
    display: none;
  }
}
</style>
