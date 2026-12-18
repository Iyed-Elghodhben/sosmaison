import { createI18n } from 'vue-i18n';
import fr from '@/translations/fr.json';
import en from '@/translations/en.json';
import ar from '@/translations/ar.json';
import { getLocale } from '@/core/services/LocaleService';

const i18n = createI18n({
  legacy: false,
  locale: getLocale(),
  fallbackLocale: 'fr',
  messages: { fr, en, ar },
});

export default i18n;
