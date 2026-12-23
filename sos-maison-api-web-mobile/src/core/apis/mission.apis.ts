import ApiService from '../services/ApiService';
import type { ServiceCategory } from './serviceCategory.apis';
import type { User } from './auth.apis';
import type { Quote } from './quote.apis';

export type MissionStatus =
  | 'open' | 'assigned' | 'accepted' | 'in_progress'
  | 'pending_completion' | 'completed' | 'reviewed' | 'cancelled';

/** One private chat per artisan — only sent to the mission's particulier. */
export interface Conversation {
  artisan_id: number;
  name: string;
  unread_count: number;
}

/** Payload of the `.mission.updated` broadcast. */
export type MissionUpdate = Pick<Mission, 'id' | 'status' | 'final_amount_proposed' | 'en_route_at'>;

export interface Mission {
  id: number;
  particulier_id: number;
  service_category_id: number;
  description: string;
  photo_path: string | null;
  photo_url: string | null;
  pricing_type: 'hourly' | 'fixed';
  budget_hours: number | null;
  budget_amount: number | null;
  status: MissionStatus;
  is_urgent?: boolean;
  /** Set while the artisan is travelling to the job (live tracking on). */
  en_route_at?: string | null;
  assigned_artisan_id: number | null;
  invited_artisan_id: number | null;
  /** Only the invited artisan can answer for now. */
  is_reserved?: boolean;
  /** When it opens to everyone if they don't; null once they answered. */
  invite_expires_at?: string | null;
  address: string | null;
  lat: number;
  lng: number;
  started_at: string | null;
  ended_at: string | null;
  final_amount: number | null;
  final_amount_proposed: number | null;
  particulier_badges?: string[];
  conversations?: Conversation[];
  can_chat?: boolean;
  is_home_artisan?: boolean;
  slot?: { artisan_id: number; starts_at: string; ends_at: string; discount_percent: number } | null;
  service_category?: ServiceCategory;
  quotes?: Quote[];
  assigned_artisan?: User;
  invited_artisan?: User;
  particulier?: User;
}

export const createMission = (payload: {
  service_category_id: number;
  description: string;
  pricing_type: 'hourly' | 'fixed';
  budget_hours?: number;
  budget_amount?: number;
  address?: string;
  lat: number;
  lng: number;
  photo?: File | null;
  is_urgent?: boolean;
  invited_artisan_id?: number;
  artisan_slot_id?: number;
}) => {
  if (!payload.photo) {
    const { photo, ...jsonPayload } = payload;
    return ApiService.post<Mission>('/missions', jsonPayload);
  }

  const form = new FormData();
  Object.entries(payload).forEach(([key, value]) => {
    if (value !== undefined && value !== null) form.append(key, value as string | Blob);
  });
  return ApiService.post<Mission>('/missions', form);
};

export interface JobDescription {
  service_category_id: number | null;
  description: string | null;
}

export const jobDescriptionStatus = () => ApiService.get<{ available: boolean }>('/missions/describe');

/** Suggests a category and description from a photo and/or a voice message; nothing is saved. */
export const describeJob = ({ photo, voice, note }: { photo: File | null; voice: File | null; note: string }) => {
  const form = new FormData();
  if (photo) form.append('photo', photo);
  if (voice) form.append('voice', voice);
  if (note) form.append('note', note.slice(0, 1000));
  return ApiService.post<JobDescription>('/missions/describe', form);
};

export const myMissions = () => ApiService.get<Mission[]>('/missions/mine');
export const openMissions = () => ApiService.get<Mission[]>('/missions/open');
export const getMission = (id: number) => ApiService.get<Mission>(`/missions/${id}`);
export const cancelMission = (id: number) => ApiService.post<Mission>(`/missions/${id}/cancel`);
export const endMission = (id: number) => ApiService.post<Mission>(`/missions/${id}/end`);
export const confirmAmount = (id: number) => ApiService.post<Mission>(`/missions/${id}/confirm-amount`);

export interface PriceGuidance {
  available: boolean;
  count: number;
  min?: number;
  max?: number;
  avg?: number;
}

export const priceGuidance = (serviceCategoryId: number, pricingType: 'hourly' | 'fixed') =>
  ApiService.get<PriceGuidance>('/missions/price-guidance', { service_category_id: serviceCategoryId, pricing_type: pricingType });

export const expressInterest = (missionId: number) => ApiService.post<Mission>(`/missions/${missionId}/interest`);

export const declineInvite = (missionId: number) => ApiService.post<Mission>(`/missions/${missionId}/invite/decline`);
export const openToAll = (missionId: number) => ApiService.post<Mission>(`/missions/${missionId}/open-to-all`);

export const acceptAssignment = (missionId: number) => ApiService.post<Mission>(`/missions/${missionId}/assignment/accept`);
export const declineAssignment = (missionId: number) => ApiService.post<Mission>(`/missions/${missionId}/assignment/decline`);
export const goEnRoute = (missionId: number) => ApiService.post<Mission>(`/missions/${missionId}/en-route`);
export const arrived = (missionId: number) => ApiService.post<Mission>(`/missions/${missionId}/arrived`);
export const startTimer = (missionId: number) => ApiService.post<Mission>(`/missions/${missionId}/start`);
export const submitFinalAmount = (missionId: number, amount: number) =>
  ApiService.post<Mission>(`/missions/${missionId}/submit-amount`, { amount });
