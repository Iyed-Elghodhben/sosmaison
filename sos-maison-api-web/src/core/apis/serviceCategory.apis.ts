import ApiService from '../services/ApiService';

export interface ServiceCategory {
  id: number;
  slug: string;
  name: string;
  icon: string | null;
}

export const listServiceCategories = () => ApiService.get<ServiceCategory[]>('/service-categories');
