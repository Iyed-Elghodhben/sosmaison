import { defineStore } from 'pinia';
import * as missionApi from '@/core/apis/mission.apis';
import type { Mission } from '@/core/apis/mission.apis';
import { ensureCallSession } from '@/core/services/CallManager';

interface MissionsState {
  myMissions: Mission[];
  openMissions: Mission[];
  current: Mission | null;
}

const ACTIVE_STATUSES: Mission['status'][] = ['assigned', 'accepted', 'in_progress', 'pending_completion'];

function registerCallSessionIfActive(mission: Mission) {
  // `can_chat` is false for an artisan just viewing someone else's mission.
  if (mission.can_chat === false) return;
  if (mission.assigned_artisan_id && ACTIVE_STATUSES.includes(mission.status)) {
    ensureCallSession(mission.id, mission.assigned_artisan_id, { canReceive: true });
  }
}

export const useMissionsStore = defineStore('missions', {
  state: (): MissionsState => ({
    myMissions: [],
    openMissions: [],
    current: null,
  }),

  actions: {
    async fetchMine() {
      const { data } = await missionApi.myMissions();
      this.myMissions = data.data ?? [];
      this.myMissions.forEach(registerCallSessionIfActive);
    },

    async fetchOpen() {
      const { data } = await missionApi.openMissions();
      this.openMissions = data.data ?? [];
    },

    async fetchOne(id: number) {
      // Clear immediately, before the request resolves — otherwise the
      // previously viewed mission stays visible (and editable-looking)
      // while a different mission's detail page is loading, flashing the
      // wrong mission's content for a moment.
      if (this.current?.id !== id) this.current = null;
      const { data } = await missionApi.getMission(id);
      this.current = data.data ?? null;
      if (this.current) registerCallSessionIfActive(this.current);
      return this.current;
    },

    async create(payload: Parameters<typeof missionApi.createMission>[0]) {
      const { data } = await missionApi.createMission(payload);
      return data.data!;
    },

    async cancel(id: number) {
      await missionApi.cancelMission(id);
      await this.fetchOne(id);
    },

    async end(id: number) {
      await missionApi.endMission(id);
      await this.fetchOne(id);
    },

    async confirmAmount(id: number) {
      await missionApi.confirmAmount(id);
      await this.fetchOne(id);
    },

    async expressInterest(id: number) {
      await missionApi.expressInterest(id);
      await this.fetchOne(id);
    },

    async declineInvite(id: number) {
      await missionApi.declineInvite(id);
      await this.fetchOne(id);
    },

    async openToAll(id: number) {
      await missionApi.openToAll(id);
      await this.fetchOne(id);
    },

    async acceptAssignment(id: number) {
      await missionApi.acceptAssignment(id);
      await this.fetchOne(id);
    },

    async declineAssignment(id: number) {
      await missionApi.declineAssignment(id);
      await this.fetchOne(id);
    },

    async startTimer(id: number) {
      await missionApi.startTimer(id);
      await this.fetchOne(id);
    },

    async goEnRoute(id: number) {
      await missionApi.goEnRoute(id);
      await this.fetchOne(id);
    },

    async arrived(id: number) {
      await missionApi.arrived(id);
      await this.fetchOne(id);
    },

    async submitFinalAmount(id: number, amount: number) {
      await missionApi.submitFinalAmount(id, amount);
      await this.fetchOne(id);
    },
  },
});
