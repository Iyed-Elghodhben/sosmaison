import ApiService from '../services/ApiService';

export interface PortfolioItem {
  id: number;
  artisan_profile_id: number;
  image_path: string;
  image_url: string;
  caption: string | null;
  created_at: string;
}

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
  portfolio_items?: PortfolioItem[];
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

export const getPublicArtisan = (id: number) => ApiService.get(`/artisans/${id}`);

export const addPortfolioItem = (photo: File, caption?: string) => {
  const form = new FormData();
  form.append('photo', photo);
  if (caption) form.append('caption', caption);
  return ApiService.post<PortfolioItem>('/profile/artisan/portfolio', form);
};

export const deletePortfolioItem = (id: number) => ApiService.delete(`/profile/artisan/portfolio/${id}`);

export interface NearbyArtisan extends ArtisanProfile {
  user: { id: number; name: string };
  distance_km: number;
}

export const browseArtisans = (params: { category_id: number; lat: number; lng: number; radius_km: number }) =>
  ApiService.get<NearbyArtisan[]>('/artisans', params);
