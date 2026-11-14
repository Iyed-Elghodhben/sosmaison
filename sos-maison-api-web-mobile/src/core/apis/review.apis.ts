import ApiService from '../services/ApiService';
import type { Mission } from './mission.apis';
import type { User } from './auth.apis';

export interface Review {
  id: number;
  mission_id: number;
  author_id: number;
  target_id: number;
  rating: number;
  comment: string | null;
  author?: User;
  target?: User;
}

export const submitReview = (missionId: number, payload: { rating: number; comment?: string }) =>
  ApiService.post<Review>(`/missions/${missionId}/reviews`, payload);

export const reviewsForMission = (missionId: number) => ApiService.get<Review[]>(`/missions/${missionId}/reviews`);
export const reviewsForUser = (userId: number) => ApiService.get<Review[]>(`/users/${userId}/reviews`);
export const pendingReviews = () => ApiService.get<Mission[]>('/reviews/pending');
