import { defineStore } from 'pinia';
import JwtService from '@/core/services/JwtService';
import { connectEcho, disconnectEcho } from '@/core/services/EchoService';
import { listenForUserAlerts, resetUserAlerts } from '@/core/services/UserAlerts';
import {
  syncActiveCallSessions,
  clearAllCallSessions,
  ensureNotificationPermission,
  ensureBatteryOptimizationExemption,
} from '@/core/services/CallManager';
import { useReviewGateStore } from '@/stores/reviewGateStore';
import * as authApi from '@/core/apis/auth.apis';
import type { User } from '@/core/apis/auth.apis';

interface AuthState {
  user: User | null;
  isAuthenticated: boolean;
}

export const useAuthStore = defineStore('auth', {
  state: (): AuthState => ({
    user: null,
    isAuthenticated: false,
  }),

  getters: {
    isArtisan: (state) => state.user?.role === 'artisan',
    isParticulier: (state) => state.user?.role === 'particulier',
  },

  actions: {
    async setAuth(user: User, token?: string) {
      clearAllCallSessions();
      useReviewGateStore().clear();
      this.user = user;
      this.isAuthenticated = true;
      if (token) await JwtService.saveToken(token);
      connectEcho();
      listenForUserAlerts();
      syncActiveCallSessions();
      ensureNotificationPermission();
      ensureBatteryOptimizationExemption();
    },

    async purgeAuth() {
      this.user = null;
      this.isAuthenticated = false;
      await JwtService.destroyToken();
      // Tear down call sessions (which hang up any live call over the
      // still-connected Echo channel) before disconnecting Echo — otherwise
      // the hangup whisper has no channel left to go out on and the other
      // participant never finds out the call ended.
      clearAllCallSessions();
      disconnectEcho();
      resetUserAlerts();
    },

    async login(email: string, password: string) {
      const { data } = await authApi.login({ email, password });
      await this.setAuth(data.data!.user, data.data!.token);
    },

    async register(payload: { name: string; email: string; password: string; role: string; phone?: string }) {
      const { data } = await authApi.register(payload);
      await this.setAuth(data.data!.user, data.data!.token);
    },

    async switchRole() {
      const { data } = await authApi.switchRole();
      await this.setAuth(data.data!.user, data.data!.token);
    },

    async logout() {
      try {
        await authApi.logout();
      } finally {
        await this.purgeAuth();
      }
    },

    async fetchMe() {
      const { data } = await authApi.me();
      this.user = data.data!;
      this.isAuthenticated = true;
    },
  },

  persist: true,
});
