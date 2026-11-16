import ApiService from '../services/ApiService';

export interface PortfolioItem {
  id: number;
  portfolio_project_id: number;
  image_path: string;
  image_url: string;
  created_at: string;
}

export interface PortfolioProject {
  id: number;
  artisan_profile_id: number;
  caption: string | null;
  items: PortfolioItem[];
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
  portfolio_projects?: PortfolioProject[];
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

export const addPortfolioProject = (photos: File[], caption?: string) => {
  const form = new FormData();
  photos.forEach((photo) => form.append('photos[]', photo));
  if (caption) form.append('caption', caption);
  return ApiService.post<PortfolioProject>('/profile/artisan/portfolio', form);
};

export const deletePortfolioProject = (id: number) => ApiService.delete(`/profile/artisan/portfolio/${id}`);
export const deletePortfolioItem = (id: number) => ApiService.delete(`/profile/artisan/portfolio/items/${id}`);

export interface NearbyArtisan extends ArtisanProfile {
  user: { id: number; name: string };
  distance_km: number;
}

export const browseArtisans = (params: { category_id: number; lat: number; lng: number; radius_km: number }) =>
  ApiService.get<NearbyArtisan[]>('/artisans', params);
