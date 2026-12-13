import { Preferences } from '@capacitor/preferences';
import { Capacitor } from '@capacitor/core';

const LOCALE_KEY = 'app_locale';
export const SUPPORTED_LOCALES = ['fr', 'en', 'ar'] as const;
export type Locale = (typeof SUPPORTED_LOCALES)[number];
const DEFAULT_LOCALE: Locale = 'fr';

const isNative = Capacitor.isNativePlatform();

// In-memory cache for synchronous access (ApiService needs the current
// locale on every request without awaiting storage) — seeded on module load.
let localeCache: Locale = DEFAULT_LOCALE;

const isSupported = (value: string | null): value is Locale =>
  !!value && (SUPPORTED_LOCALES as readonly string[]).includes(value);

const initLocaleCache = async () => {
  const value = isNative
    ? (await Preferences.get({ key: LOCALE_KEY })).value
    : window.localStorage.getItem(LOCALE_KEY);
  if (isSupported(value)) localeCache = value;
};

export const localeServiceReady = initLocaleCache();

export const getLocale = (): Locale => localeCache;

export const saveLocale = async (locale: Locale): Promise<void> => {
  localeCache = locale;
  if (isNative) {
    await Preferences.set({ key: LOCALE_KEY, value: locale });
  } else {
    window.localStorage.setItem(LOCALE_KEY, locale);
  }
};

export default {
  getLocale,
  saveLocale,
  localeServiceReady,
  SUPPORTED_LOCALES,
  DEFAULT_LOCALE,
};
