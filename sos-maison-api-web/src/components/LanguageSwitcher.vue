<template>
  <div class="language-switcher">
    <span class="language-switcher-label">{{ t('profile.language') }}</span>
    <div class="language-switcher-options">
      <button
        v-for="l in locales"
        :key="l.code"
        type="button"
        class="language-option"
        :class="{ 'language-option--active': locale.locale === l.code }"
        @click="locale.setLocale(l.code)"
      >
        {{ l.label }}
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import { useLocaleStore } from '@/stores/localeStore';

const { t } = useI18n();
const locale = useLocaleStore();

const locales = [
  { code: 'fr' as const, label: 'FR' },
  { code: 'en' as const, label: 'EN' },
  { code: 'ar' as const, label: 'AR' },
];
</script>

<style scoped>
.language-switcher {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: var(--app-surface);
  border-radius: 999px;
  padding: 6px;
  padding-inline-start: var(--app-space-md);
  box-shadow: var(--app-shadow-card);
  margin-bottom: var(--app-space-sm);
}

.language-switcher-label {
  font-size: 13px;
  font-weight: 600;
  color: var(--app-ink-soft);
}

.language-switcher-options {
  display: flex;
  gap: 2px;
  background: var(--ion-background-color);
  border-radius: 999px;
  padding: 3px;
}

.language-option {
  font-family: var(--font-mono);
  font-size: 12px;
  font-weight: 700;
  background: none;
  border: none;
  padding: 6px 12px;
  border-radius: 999px;
  color: var(--app-ink-soft);
}

.language-option--active {
  background: var(--ion-color-primary);
  color: #ffffff;
}
</style>
