import ApiService from '../services/ApiService';

/** A free moment an artisan offers to nearby clients. */
export interface ArtisanSlot {
  id: number;
  category: { id: number; slug: string; name: string; icon?: string };
  artisan: { id: number; name: string; rating_avg: number | null; rating_count: number };
  starts_at: string;
  ends_at: string;
  discount_percent: number;
  distance_km: number | null;
}

export interface SlotLocation {
  lat: number;
  lng: number;
  address: string | null;
}

export interface NearbySlots {
  /** Where we looked: the given place, else the last mission. Null if neither. */
  location: SlotLocation | null;
  slots: ArtisanSlot[];
}

export const nearbySlots = (near?: { lat: number; lng: number }) => ApiService.get<NearbySlots>('/slots/nearby', near);
export const mySlots = () => ApiService.get<ArtisanSlot[]>('/slots/mine');
export const createSlot = (payload: { service_category_id: number; starts_at: string; ends_at: string; discount_percent: number }) =>
  ApiService.post<ArtisanSlot>('/slots', payload);
export const removeSlot = (id: number) => ApiService.delete(`/slots/${id}`);
