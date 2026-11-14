import { defineStore } from 'pinia';

interface ToastState {
  message: string;
  color: 'success' | 'danger' | 'warning';
  isOpen: boolean;
}

export const useToastStore = defineStore('toast', {
  state: (): ToastState => ({
    message: '',
    color: 'success',
    isOpen: false,
  }),

  actions: {
    show(message: string, color: 'success' | 'danger' | 'warning' = 'success') {
      this.message = message;
      this.color = color;
      this.isOpen = true;
    },

    close() {
      this.isOpen = false;
    },
  },
});
