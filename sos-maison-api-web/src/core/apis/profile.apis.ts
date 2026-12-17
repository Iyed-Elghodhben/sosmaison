import ApiService from '../services/ApiService';

export interface ArtisanProfile {
  id: number;
  user_id: number;
  company_name: string | null;
  phone: string | null;
  address: string | null;
  email: string | null;
  website: string | null;
  fb_page: string | null;
  hourly_rate: number | null;
  pricing_preference: 'hourly' | 'fixed' | 'both';
  intervention_radius_km: number;
  lat: number | null;
  lng: number | null;
  availability_status: 'available' | 'busy' | 'offline';
  rating_avg: number;
  rating_count: number;
  categories?: { id: number; name: string; slug: string }[];
}

export interface ParticulierProfile {
  id: number;
  user_id: number;
  company_name: string | null;
  phone: string | null;
  address: string | null;
}

export const getArtisanProfile = () => ApiService.get<ArtisanProfile>('/profile/artisan');
export const updateArtisanProfile = (payload: Partial<ArtisanProfile>) => ApiService.put<ArtisanProfile>('/profile/artisan', payload);
export const getArtisanCategories = () => ApiService.get<ArtisanProfile['categories']>('/profile/artisan/categories');
export const setArtisanCategories = (categoryIds: number[]) => ApiService.put<ArtisanProfile>('/profile/artisan/categories', { category_ids: categoryIds });

export const getParticulierProfile = () => ApiService.get<ParticulierProfile>('/profile/particulier');
export const updateParticulierProfile = (payload: Partial<ParticulierProfile>) => ApiService.put<ParticulierProfile>('/profile/particulier', payload);

export interface PublicArtisanResponse {
  user: { id: number; name: string; artisan_profile?: ArtisanProfile };
  completed_missions: any[];
}

export const getPublicArtisan = (id: number) => ApiService.get<PublicArtisanResponse>(`/artisans/${id}`);

export interface NearbyArtisan extends ArtisanProfile {
  user: { id: number; name: string };
  distance_km: number;
}

export const browseArtisans = (params: { category_id: number; lat: number; lng: number; radius_km: number }) =>
  ApiService.get<NearbyArtisan[]>('/artisans', params);
