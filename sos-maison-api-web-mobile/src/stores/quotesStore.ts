import { defineStore } from 'pinia';
import * as quoteApi from '@/core/apis/quote.apis';
import type { Quote } from '@/core/apis/quote.apis';

interface QuotesState {
  myQuotes: Quote[];
}

export const useQuotesStore = defineStore('quotes', {
  state: (): QuotesState => ({
    myQuotes: [],
  }),

  actions: {
    async fetchMine() {
      const { data } = await quoteApi.myQuotes();
      this.myQuotes = data.data ?? [];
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
