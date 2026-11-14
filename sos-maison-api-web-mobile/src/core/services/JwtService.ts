import { Preferences } from '@capacitor/preferences';
import { Capacitor } from '@capacitor/core';

const ID_TOKEN_KEY = 'id_token';

const isNative = Capacitor.isNativePlatform();

// In-memory cache for synchronous access; seeded from storage on module load.
const tokenCache = new Map<string, string>();

const initTokenCache = async () => {
  if (isNative) {
    const { value } = await Preferences.get({ key: ID_TOKEN_KEY });
    if (value) tokenCache.set(ID_TOKEN_KEY, value);
  } else {
    const value = window.localStorage.getItem(ID_TOKEN_KEY);
    if (value) tokenCache.set(ID_TOKEN_KEY, value);
  }
};

export const jwtServiceReady = initTokenCache();

export const getToken = (): string | null => {
  if (!isNative && !tokenCache.has(ID_TOKEN_KEY)) {
    const value = window.localStorage.getItem(ID_TOKEN_KEY);
    if (value !== null) {
      tokenCache.set(ID_TOKEN_KEY, value);
      return value;
    }
  }
  return tokenCache.get(ID_TOKEN_KEY) ?? null;
};

export const saveToken = async (token: string): Promise<void> => {
  tokenCache.set(ID_TOKEN_KEY, token);

  if (isNative) {
    await Preferences.set({ key: ID_TOKEN_KEY, value: token });
  } else {
    window.localStorage.setItem(ID_TOKEN_KEY, token);
  }
};

export const destroyToken = async (): Promise<void> => {
  tokenCache.delete(ID_TOKEN_KEY);

  if (isNative) {
    await Preferences.remove({ key: ID_TOKEN_KEY });
  } else {
    window.localStorage.removeItem(ID_TOKEN_KEY);
  }
};

export default { getToken, saveToken, destroyToken, jwtServiceReady };
