import { defineStore } from 'pinia';
import JwtService from '@/core/services/JwtService';
import { connectEcho, disconnectEcho } from '@/core/services/EchoService';
import { clearAllCallSessions, syncActiveCallSessions } from '@/core/services/CallManager';
import { listenForUserAlerts, resetUserAlerts } from '@/core/services/UserAlerts';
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
      useReviewGateStore().clear();
      this.user = user;
      this.isAuthenticated = true;
      if (token) await JwtService.saveToken(token);
      connectEcho();
      clearAllCallSessions();
      syncActiveCallSessions();
      listenForUserAlerts();
    },

    async purgeAuth() {
      this.user = null;
      this.isAuthenticated = false;
      await JwtService.destroyToken();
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

    // Rehydrates the store from the stored JWT on boot — this web client
    // has no pinia-plugin-persistedstate, so a page refresh always starts
    // with an empty store even though the token is still in localStorage.
    async fetchMe() {
      const { data } = await authApi.me();
      this.user = data.data!;
      this.isAuthenticated = true;
    },
  },
});
