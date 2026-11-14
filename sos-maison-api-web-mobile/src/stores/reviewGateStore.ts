import { defineStore } from 'pinia';
import * as reviewApi from '@/core/apis/review.apis';
import type { Mission } from '@/core/apis/mission.apis';

interface ReviewGateState {
  pendingReviews: Mission[];
}

export const useReviewGateStore = defineStore('reviewGate', {
  state: (): ReviewGateState => ({
    pendingReviews: [],
  }),

  getters: {
    hasPending: (state) => state.pendingReviews.length > 0,
  },

  actions: {
    async refresh() {
      const { data } = await reviewApi.pendingReviews();
      this.pendingReviews = data.data ?? [];
      return this.pendingReviews;
    },

    clear() {
      this.pendingReviews = [];
    },
  },
});
