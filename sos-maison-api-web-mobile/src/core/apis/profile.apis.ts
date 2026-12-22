import ApiService from '../services/ApiService';
import type { User } from './auth.apis';
import type { ArtisanSlot } from './slot.apis';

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
  id_card_number: string | null;
  phone_verified_at: string | null;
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
  badges?: string[];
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
export const confirmArtisanPhone = () => ApiService.post<ArtisanProfile>('/profile/artisan/phone/confirm');

export const getParticulierProfile = () => ApiService.get<ParticulierProfile>('/profile/particulier');
export const updateParticulierProfile = (payload: Partial<ParticulierProfile>) => ApiService.put<ParticulierProfile>('/profile/particulier', payload);

export interface PublicArtisanResponse {
  user: User & { artisan_profile?: ArtisanProfile };
  completed_missions: any[];
  is_favorited: boolean;
  badges: string[];
  neighbour_count: number;
  slots: ArtisanSlot[];
}

/** `near` is where to count neighbours from; defaults to the viewer's last mission. */
export const getPublicArtisan = (id: number, near?: { lat: number; lng: number }) =>
  ApiService.get<PublicArtisanResponse>(`/artisans/${id}`, near);

export interface ArtisanStats {
  completed_count: number;
  total_earned: number;
  this_month_earned: number;
  rating_avg: number;
  rating_count: number;
  badges: string[];
}

export const getArtisanStats = () => ApiService.get<ArtisanStats>('/profile/artisan/stats');

export interface QuoteTemplate {
  id: number;
  artisan_profile_id: number;
  label: string;
  message: string;
}

export const listQuoteTemplates = () => ApiService.get<QuoteTemplate[]>('/profile/artisan/quote-templates');
export const createQuoteTemplate = (label: string, message: string) =>
  ApiService.post<QuoteTemplate>('/profile/artisan/quote-templates', { label, message });
export const deleteQuoteTemplate = (id: number) => ApiService.delete(`/profile/artisan/quote-templates/${id}`);

export const listFavorites = () => ApiService.get<User[]>('/favorites');
export const toggleFavorite = (artisanId: number) =>
  ApiService.post<{ favorited: boolean }>(`/favorites/${artisanId}/toggle`);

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
  neighbour_count: number;
}

export const browseArtisans = (params: { category_id: number; lat: number; lng: number; radius_km: number }) =>
  ApiService.get<NearbyArtisan[]>('/artisans', params);
