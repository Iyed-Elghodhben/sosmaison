import ApiService from '../services/ApiService';

export interface User {
  id: number;
  name: string;
  email: string;
  role: 'artisan' | 'particulier';
  phone: string | null;
}

export const register = (payload: { name: string; email: string; password: string; role: string; phone?: string }) =>
  ApiService.post<{ user: User; token: string }>('/auth/register', payload);

export const login = (payload: { email: string; password: string }) =>
  ApiService.post<{ user: User; token: string }>('/auth/login', payload);

export const logout = () => ApiService.post('/auth/logout');

export const switchRole = () => ApiService.post<{ user: User; token: string }>('/auth/switch-role');

export const me = () => ApiService.get<User>('/auth/me');
