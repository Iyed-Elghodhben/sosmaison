import { createI18n } from 'vue-i18n';
import fr from '@/translations/fr.json';

// Web client is French-only for now (no locale switcher/RTL) — see
// active-tasks.md Milestone 1 scope. Mirrors mobile's translation keys so
// every ported view's t('...') call works without template changes.
const i18n = createI18n({
  legacy: false,
  locale: 'fr',
  fallbackLocale: 'fr',
  messages: { fr },
});

export default i18n;
