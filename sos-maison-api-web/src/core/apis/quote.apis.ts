import ApiService from '../services/ApiService';
import type { Mission } from './mission.apis';
import type { User } from './auth.apis';

export interface Quote {
  id: number;
  mission_id: number;
  artisan_id: number;
  amount: number | null;
  proposed_hourly_rate: number | null;
  message: string | null;
  status: 'pending' | 'accepted' | 'rejected' | 'withdrawn';
  distance_km?: number | null;
  response_minutes?: number | null;
  badges?: string[];
  neighbour_count?: number;
  artisan?: User & { artisan_profile?: { rating_avg: number | null; rating_count: number } };
  mission?: Mission;
}

export const submitQuote = (missionId: number, payload: { amount?: number; proposed_hourly_rate?: number; message?: string }) =>
  ApiService.post<Quote>(`/missions/${missionId}/quotes`, payload);

export const myQuotes = () => ApiService.get<Quote[]>('/quotes/mine');
export const withdrawQuote = (id: number) => ApiService.post<Quote>(`/quotes/${id}/withdraw`);
export const acceptQuote = (missionId: number, quoteId: number) =>
  ApiService.post<Mission>(`/missions/${missionId}/quotes/${quoteId}/accept`);
