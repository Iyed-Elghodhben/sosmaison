import { defineStore } from 'pinia';
import i18n from '@/core/plugins/i18n';
import * as LocaleService from '@/core/services/LocaleService';
import type { Locale } from '@/core/services/LocaleService';

export const useLocaleStore = defineStore('locale', {
  state: () => ({
    locale: LocaleService.getLocale() as Locale,
  }),

  getters: {
    dir: (state) => (state.locale === 'ar' ? 'rtl' : 'ltr'),
  },

  actions: {
    async setLocale(locale: Locale) {
      this.locale = locale;
      i18n.global.locale.value = locale;
      await LocaleService.saveLocale(locale);
    },

    init() {
      i18n.global.locale.value = this.locale;
    },
  },
});
