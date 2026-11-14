import ApiService from '../services/ApiService';

export interface AppNotification {
  id: number;
  type: string;
  title: string;
  body: string | null;
  data: Record<string, any> | null;
  read_at: string | null;
}

export const listNotifications = () => ApiService.get<AppNotification[]>('/notifications');
export const markNotificationRead = (id: number) => ApiService.post(`/notifications/${id}/read`);
