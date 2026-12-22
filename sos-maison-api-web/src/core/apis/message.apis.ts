import ApiService from '../services/ApiService';
import type { User } from './auth.apis';

export interface Message {
  id: number;
  mission_id: number;
  sender_id: number;
  receiver_id: number;
  body: string;
  created_at: string;
  read_at?: string | null;
  sender?: User;
  receiver?: User;
}

// Each artisan has their own private thread on a mission; `artisanId` is whose.
export const listMessages = (missionId: number, artisanId: number) =>
  ApiService.get<Message[]>(`/missions/${missionId}/messages`, { artisan_id: artisanId });
export const sendMessage = (missionId: number, artisanId: number, body: string) =>
  ApiService.post<Message>(`/missions/${missionId}/messages`, { body, artisan_id: artisanId });
export const markMessagesRead = (missionId: number, artisanId: number) =>
  ApiService.post<null>(`/missions/${missionId}/messages/read`, { artisan_id: artisanId });

/** Threads this user can receive a call on right now. */
export const callableThreads = () => ApiService.get<{ mission_id: number; artisan_id: number }[]>('/chat/threads');
