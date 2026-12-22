import { defineStore } from 'pinia';
import * as quoteApi from '@/core/apis/quote.apis';
import type { Quote } from '@/core/apis/quote.apis';
import { ensureCallSession } from '@/core/services/CallManager';

interface QuotesState {
  myQuotes: Quote[];
}

const ACTIVE_STATUSES = ['assigned', 'accepted', 'in_progress', 'pending_completion'];

export const useQuotesStore = defineStore('quotes', {
  state: (): QuotesState => ({
    myQuotes: [],
  }),

  actions: {
    async fetchMine() {
      const { data } = await quoteApi.myQuotes();
      this.myQuotes = data.data ?? [];
      this.myQuotes
        .filter((q) => q.status === 'accepted' && q.mission && ACTIVE_STATUSES.includes(q.mission.status))
        .forEach((q) => ensureCallSession(q.mission!.id, q.artisan_id));
    },

    async submit(missionId: number, payload: Parameters<typeof quoteApi.submitQuote>[1]) {
      const { data } = await quoteApi.submitQuote(missionId, payload);
      return data.data!;
    },

    async withdraw(id: number) {
      await quoteApi.withdrawQuote(id);
      await this.fetchMine();
    },

    async accept(missionId: number, quoteId: number) {
      await quoteApi.acceptQuote(missionId, quoteId);
    },
  },
});
