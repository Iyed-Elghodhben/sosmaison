import { defineStore } from 'pinia';
import * as reviewApi from '@/core/apis/review.apis';
import type { Mission } from '@/core/apis/mission.apis';

interface ReviewGateState {
  pendingReviews: Mission[];
  lastRefreshedAt: number | null;
}

export const useReviewGateStore = defineStore('reviewGate', {
  state: (): ReviewGateState => ({
    pendingReviews: [],
    lastRefreshedAt: null,
  }),

  getters: {
    hasPending: (state) => state.pendingReviews.length > 0,
  },

  actions: {
    /**
     * Pass `throttleMs` to skip the network call if the last refresh happened
     * more recently than that — used by the router guard, which otherwise
     * re-checks this on every single navigation. Callers that need a
     * guaranteed-fresh result (the pending-reviews screen itself, and the
     * check right after submitting a review) must omit it.
     */
    async refresh(options?: { throttleMs?: number }) {
      if (
        options?.throttleMs &&
        this.lastRefreshedAt !== null &&
        Date.now() - this.lastRefreshedAt < options.throttleMs
      ) {
        return this.pendingReviews;
      }
      const { data } = await reviewApi.pendingReviews();
      this.pendingReviews = data.data ?? [];
      this.lastRefreshedAt = Date.now();
      return this.pendingReviews;
    },

    clear() {
      this.pendingReviews = [];
      this.lastRefreshedAt = null;
    },
  },
});
