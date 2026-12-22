import ApiService from '../services/ApiService';

/** The one artisan a particulier keeps for a given trade ("my plumber"). */
export interface HomeArtisan {
  id: number;
  category: { id: number; slug: string; name: string; icon?: string };
  artisan: {
    id: number;
    name: string;
    rating_avg: number | null;
    rating_count: number;
    availability_status: 'available' | 'busy' | 'offline' | null;
  };
  last_location: { address: string | null; lat: number; lng: number } | null;
}

export const listHomeArtisans = () => ApiService.get<HomeArtisan[]>('/home-artisans');
export const keepHomeArtisan = (missionId: number) => ApiService.post<HomeArtisan>('/home-artisans', { mission_id: missionId });
export const removeHomeArtisan = (id: number) => ApiService.delete(`/home-artisans/${id}`);
